/**
 * Plainly Accessible scanner.
 *
 * Loads the chosen page in a same-origin frame, runs axe-core inside it,
 * and lists the problems in plain English. Nothing leaves the site.
 */
( function () {
	'use strict';

	var config = window.plainlyA11y;
	if ( ! config ) {
		return;
	}

	var strings = config.strings;
	var IMPACT_ORDER = [ 'critical', 'serious', 'moderate', 'minor' ];
	var WCAG_TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

	var form = document.getElementById( 'plainly-a11y-form' );
	var select = document.getElementById( 'plainly-a11y-target' );
	var runButton = document.getElementById( 'plainly-a11y-run' );
	var status = document.getElementById( 'plainly-a11y-status' );
	var results = document.getElementById( 'plainly-a11y-results' );
	var heading = document.getElementById( 'plainly-a11y-results-heading' );
	var summary = document.getElementById( 'plainly-a11y-summary' );
	var list = document.getElementById( 'plainly-a11y-list' );
	var review = document.getElementById( 'plainly-a11y-review' );
	var frameWrap = document.getElementById( 'plainly-a11y-frame-wrap' );

	if ( ! form ) {
		return;
	}

	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		return template.replace( /%(\d)\$s/g, function ( match, n ) {
			return String( args[ Number( n ) - 1 ] );
		} ).replace( '%s', String( args[ 0 ] ) );
	}

	function count( n, one, many ) {
		return format( n === 1 ? one : many, n );
	}

	function el( tag, attrs, text ) {
		var node = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				node.setAttribute( key, attrs[ key ] );
			} );
		}
		if ( text !== undefined ) {
			node.textContent = text;
		}
		return node;
	}

	function setStatus( message ) {
		status.textContent = message;
	}

	function setBusy( busy ) {
		runButton.disabled = busy;
		select.disabled = busy;
		if ( busy ) {
			runButton.setAttribute( 'aria-busy', 'true' );
		} else {
			runButton.removeAttribute( 'aria-busy' );
		}
	}

	function scanUrl( url ) {
		var parsed = new URL( url, window.location.href );
		parsed.searchParams.set( config.scanFlag, '1' );
		return parsed.toString();
	}

	function guideUrl( rule ) {
		if ( config.guideBase && ( config.guides || [] ).indexOf( rule.id ) !== -1 ) {
			return config.guideBase.replace( /\/?$/, '/' ) + encodeURIComponent( rule.id ) +
				'/?utm_source=plugin&utm_medium=results&utm_campaign=free';
		}
		return rule.helpUrl;
	}

	function plain( rule ) {
		var known = config.rules[ rule.id ];
		return {
			title: known ? known.title : rule.help,
			who: known ? known.who : rule.description,
			fix: known ? known.fix : ''
		};
	}

	/*
	 * Who can fix a problem: the page's own content, the Site Editor,
	 * the theme, or another plugin. Decided from where the element sits
	 * on the page and which plugin, if any, its markup points to.
	 */
	var CONTENT_AREAS = '.entry-content, .wp-block-post-content, .post-content, .page-content';
	var MIN_SLUG_LENGTH = 4;

	function pluginFor( element ) {
		var plugins = config.plugins || [];
		var markup = element.outerHTML.slice( 0, 2000 ).toLowerCase();
		var names = [];
		for ( var node = element; node && node.nodeType === 1; node = node.parentElement ) {
			names.push( ( node.id + ' ' + ( typeof node.className === 'string' ? node.className : '' ) ).toLowerCase() );
		}
		var trail = names.join( ' ' );

		for ( var i = 0; i < plugins.length; i++ ) {
			var slug = plugins[ i ].slug;
			if ( slug.length < MIN_SLUG_LENGTH ) {
				continue;
			}
			if ( markup.indexOf( '/plugins/' + slug + '/' ) !== -1 || trail.indexOf( slug ) !== -1 ) {
				return plugins[ i ];
			}
		}
		return null;
	}

	function ownerOf( doc, node ) {
		var selector = node.target && node.target[ 0 ];
		var element = null;
		if ( typeof selector === 'string' ) {
			try {
				element = doc.querySelector( selector );
			} catch ( error ) {
				element = null;
			}
		}
		if ( ! element ) {
			return { kind: 'theme' };
		}
		var plugin = pluginFor( element );
		if ( plugin ) {
			return { kind: 'plugin', name: plugin.name, slug: plugin.slug, version: plugin.version };
		}
		if ( element.closest( CONTENT_AREAS ) ) {
			return { kind: 'content' };
		}
		return { kind: config.isBlockTheme ? 'site' : 'theme' };
	}

	function classify( outcome, doc ) {
		outcome.violations.forEach( function ( rule ) {
			rule.nodes.forEach( function ( node ) {
				node.owner = ownerOf( doc, node );
			} );
		} );
	}

	function ownerText( owner ) {
		switch ( owner.kind ) {
			case 'content':
				return strings.ownerContent;
			case 'site':
				return strings.ownerSite;
			case 'plugin':
				return format( strings.ownerPlugin, owner.name );
			default:
				return strings.ownerTheme;
		}
	}

	function sameOwner( a, b ) {
		return a.kind === b.kind && a.name === b.name;
	}

	function renderOwner( rule, editUrl ) {
		var owners = rule.nodes.map( function ( node ) {
			return node.owner || { kind: 'theme' };
		} );
		var first = owners[ 0 ];
		var mixed = owners.some( function ( owner ) {
			return ! sameOwner( owner, first );
		} );
		var box = el( 'div', { 'class': 'plainly-a11y-owner plainly-a11y-owner-' + ( mixed ? 'mixed' : first.kind ) } );
		box.appendChild( el( 'h4', null, strings.whoCanFix ) );
		var p = el( 'p', null, mixed ? strings.ownerMixed : ownerText( first ) );
		if ( ! mixed && first.kind === 'content' && editUrl ) {
			p.appendChild( document.createTextNode( ' ' ) );
			p.appendChild( el( 'a', { href: editUrl }, strings.editPage ) );
		}
		box.appendChild( p );
		return box;
	}

	/*
	 * A ready-to-send message for the theme or plugin author, one per
	 * author, with the details a developer needs to reproduce the problem.
	 */
	var MAX_PLACES_IN_REPORT = 3;
	var REPORT_SNIPPET_LENGTH = 200;

	function authorOf( owner ) {
		var theme = config.theme || {};
		if ( owner.kind === 'plugin' ) {
			return {
				key: 'plugin:' + owner.slug,
				name: owner.name,
				label: format( strings.ownerPluginV, owner.name, owner.version ),
				forum: 'https://wordpress.org/support/plugin/' + encodeURIComponent( owner.slug ) + '/'
			};
		}
		if ( owner.kind === 'theme' || owner.kind === 'site' ) {
			return {
				key: 'theme',
				name: theme.name,
				label: format( strings.ownerThemeV, theme.name, theme.version ),
				forum: 'https://wordpress.org/support/theme/' + encodeURIComponent( theme.slug ) + '/'
			};
		}
		return null;
	}

	function reportText( rule, author, nodes, pageUrl ) {
		var text = plain( rule );
		var standards = rule.tags.filter( function ( tag ) {
			return /^wcag\d/.test( tag );
		} ).join( ', ' ) || 'best practice';
		var places = nodes.slice( 0, MAX_PLACES_IN_REPORT ).map( function ( node, i ) {
			var code = node.html.length > REPORT_SNIPPET_LENGTH ? node.html.slice( 0, REPORT_SNIPPET_LENGTH ) + '…' : node.html;
			return ( i + 1 ) + '. ' + code + '\n   Selector: ' + ( node.target || [] ).join( ' ' );
		} ).join( '\n' );
		var values = {
			title: text.title,
			owner: author.label,
			who: text.who,
			help: rule.help,
			rule: rule.id,
			standards: standards,
			page: pageUrl,
			places: places,
			wp: config.wpVersion,
			versions: author.key === 'theme' ? author.label :
				format( strings.ownerThemeV, ( config.theme || {} ).name, ( config.theme || {} ).version ) + '; ' + author.label
		};
		return strings.reportBody.replace( /\{(\w+)\}/g, function ( match, key ) {
			return Object.prototype.hasOwnProperty.call( values, key ) ? values[ key ] : match;
		} );
	}

	var reportCounter = 0;

	function copyFrom( textarea, statusEl ) {
		function done( ok ) {
			statusEl.textContent = ok ? strings.copied : strings.copyFailed;
		}
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( textarea.value ).then( function () {
				done( true );
			}, function () {
				textarea.select();
				done( false );
			} );
			return;
		}
		textarea.select();
		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( error ) {
			ok = false;
		}
		done( ok );
	}

	function renderReports( rule, pageUrl ) {
		var groups = {};
		var order = [];
		rule.nodes.forEach( function ( node ) {
			var author = node.owner ? authorOf( node.owner ) : null;
			if ( ! author ) {
				return;
			}
			if ( ! groups[ author.key ] ) {
				groups[ author.key ] = { author: author, nodes: [] };
				order.push( author.key );
			}
			groups[ author.key ].nodes.push( node );
		} );

		var wrap = el( 'div', { 'class': 'plainly-a11y-reports' } );
		order.forEach( function ( key ) {
			var group = groups[ key ];
			var id = 'plainly-a11y-report-' + ( ++reportCounter );
			var details = el( 'details', { 'class': 'plainly-a11y-report' } );
			details.appendChild( el( 'summary', null, format( strings.reportTitle, group.author.name ) ) );
			details.appendChild( el( 'p', null, strings.reportIntro ) );
			details.appendChild( el( 'label', { 'for': id }, strings.reportLabel ) );
			var box = el( 'textarea', { id: id, rows: '12', readonly: 'readonly' } );
			box.value = reportText( rule, group.author, group.nodes, pageUrl );
			details.appendChild( box );
			var actions = el( 'p', { 'class': 'plainly-a11y-report-actions' } );
			var button = el( 'button', { type: 'button', 'class': 'button' }, strings.copy );
			var copyStatus = el( 'span', { 'class': 'plainly-a11y-copy-status', role: 'status' } );
			button.addEventListener( 'click', function () {
				copyFrom( box, copyStatus );
			} );
			actions.appendChild( button );
			actions.appendChild( document.createTextNode( ' ' ) );
			var forum = el( 'a', { href: group.author.forum, target: '_blank', rel: 'noopener noreferrer' }, strings.supportForum + ' ' );
			forum.appendChild( el( 'span', { 'class': 'screen-reader-text' }, strings.opensNewTab ) );
			actions.appendChild( forum );
			actions.appendChild( copyStatus );
			details.appendChild( actions );
			wrap.appendChild( details );
		} );
		return wrap;
	}

	function byImpact( a, b ) {
		return IMPACT_ORDER.indexOf( a.impact ) - IMPACT_ORDER.indexOf( b.impact );
	}

	function renderViolation( rule, editUrl, pageUrl ) {
		var text = plain( rule );
		var impact = rule.impact || 'minor';
		var article = el( 'article', { 'class': 'plainly-a11y-issue plainly-a11y-impact-' + impact } );

		var title = el( 'h3' );
		title.appendChild( el( 'span', { 'class': 'plainly-a11y-badge' }, strings.impact[ impact ] || impact ) );
		title.appendChild( document.createTextNode( ' ' + text.title ) );
		article.appendChild( title );

		article.appendChild( el( 'h4', null, strings.whoAffected ) );
		article.appendChild( el( 'p', null, text.who ) );

		if ( text.fix ) {
			article.appendChild( el( 'h4', null, strings.howToFix ) );
			article.appendChild( el( 'p', null, text.fix ) );
		}

		article.appendChild( renderOwner( rule, editUrl ) );
		article.appendChild( renderReports( rule, pageUrl ) );

		var link = guideUrl( rule );
		if ( link ) {
			var guide = el( 'a', { href: link, target: '_blank', rel: 'noopener noreferrer' }, strings.fullGuide + ' ' );
			guide.appendChild( el( 'span', { 'class': 'screen-reader-text' }, strings.opensNewTab ) );
			var p = el( 'p' );
			p.appendChild( guide );
			article.appendChild( p );
		}

		var details = el( 'details' );
		details.appendChild( el( 'summary', null, strings.whereFound + ' (' + rule.nodes.length + ')' ) );
		var places = el( 'ol' );
		rule.nodes.forEach( function ( node ) {
			var item = el( 'li' );
			var snippet = node.html.length > 300 ? node.html.slice( 0, 300 ) + '…' : node.html;
			item.appendChild( el( 'code', null, snippet ) );
			if ( node.owner && rule.nodes.length > 1 ) {
				item.appendChild( el( 'p', { 'class': 'plainly-a11y-node-owner' }, strings.whoCanFix + ': ' + ownerText( node.owner ) ) );
			}
			if ( node.failureSummary ) {
				var detail = el( 'p', { 'class': 'plainly-a11y-detail' } );
				detail.appendChild( el( 'strong', null, strings.techDetails ) );
				detail.appendChild( document.createTextNode( '\n' + node.failureSummary ) );
				item.appendChild( detail );
			}
			places.appendChild( item );
		} );
		details.appendChild( places );
		article.appendChild( details );

		return article;
	}

	function renderReview( incomplete ) {
		review.textContent = '';
		if ( ! incomplete.length ) {
			return;
		}
		var details = el( 'details', { 'class': 'plainly-a11y-review' } );
		details.appendChild( el( 'summary', null, strings.needsReview + ' — ' + count( incomplete.length, strings.reviewOne, strings.reviewMany ) ) );
		var items = el( 'ul' );
		incomplete.forEach( function ( rule ) {
			items.appendChild( el( 'li', null, plain( rule ).title + ' (' + rule.nodes.length + ')' ) );
		} );
		details.appendChild( items );
		review.appendChild( details );
	}

	function renderResults( outcome, editUrl, pageUrl ) {
		var violations = outcome.violations.slice().sort( byImpact );
		var places = violations.reduce( function ( total, rule ) {
			return total + rule.nodes.length;
		}, 0 );

		list.textContent = '';
		summary.textContent = violations.length ?
			format(
				strings.summary,
				count( violations.length, strings.problemOne, strings.problemMany ),
				count( places, strings.placeOne, strings.placeMany )
			) :
			strings.noProblems;

		violations.forEach( function ( rule ) {
			list.appendChild( renderViolation( rule, editUrl, pageUrl ) );
		} );
		renderReview( outcome.incomplete || [] );

		results.hidden = false;
		setStatus( strings.done );
		heading.focus();
	}

	/*
	 * Wait until the page has finished building itself: fonts loaded, and
	 * no changes to the page for a short quiet period (capped), so that
	 * menus and other script-built parts are included in every check.
	 */
	function settle( win, doc ) {
		var QUIET_MS = 600;
		var MAX_MS = 5000;
		var fonts = doc.fonts && doc.fonts.ready ? doc.fonts.ready : Promise.resolve();

		return fonts.catch( function () {} ).then( function () {
			return new Promise( function ( resolve ) {
				var quietTimer;
				var observer = new win.MutationObserver( function () {
					win.clearTimeout( quietTimer );
					quietTimer = win.setTimeout( done, QUIET_MS );
				} );
				var capTimer = win.setTimeout( done, MAX_MS );

				function done() {
					observer.disconnect();
					win.clearTimeout( quietTimer );
					win.clearTimeout( capTimer );
					resolve();
				}

				observer.observe( doc.documentElement, { childList: true, subtree: true, attributes: true } );
				quietTimer = win.setTimeout( done, QUIET_MS );
			} );
		} );
	}

	/*
	 * Scan one page. Resolves with the engine's outcome (problems already
	 * tagged with who can fix them), or rejects with a plain-English
	 * message. Other code, such as the Pro add-on, can call this through
	 * window.PlainlyA11y.scanPage and listen for the
	 * "plainly-a11y-scanned" event, which fires after every scan.
	 */
	function scanPage( url, onStage ) {
		return new Promise( function ( resolve, reject ) {
			if ( ! config.engineUrl ) {
				reject( new Error( strings.noEngine ) );
				return;
			}
			var frame = el( 'iframe', { title: 'scan', tabindex: '-1' } );
			var timer = window.setTimeout( function () {
				fail( strings.timedOut );
			}, config.timeoutMs );

			function cleanUp() {
				window.clearTimeout( timer );
				frame.remove();
			}

			function fail( message ) {
				cleanUp();
				reject( new Error( message ) );
			}

			frame.addEventListener( 'load', function () {
				var win, doc;
				try {
					win = frame.contentWindow;
					doc = frame.contentDocument;
				} catch ( error ) {
					fail( strings.loadFailed );
					return;
				}
				if ( ! doc || ! doc.documentElement ) {
					fail( strings.loadFailed );
					return;
				}

				if ( onStage ) {
					onStage( 'scanning' );
				}
				var script = doc.createElement( 'script' );
				script.src = config.engineUrl;
				script.onerror = function () {
					fail( strings.noEngine );
				};
				script.onload = function () {
					settle( win, doc ).then( function () {
						return win.axe.run( doc, {
							runOnly: { type: 'tag', values: WCAG_TAGS },
							resultTypes: [ 'violations', 'incomplete' ]
						} );
					} ).then( function ( outcome ) {
						classify( outcome, doc );
						cleanUp();
						document.dispatchEvent( new CustomEvent( 'plainly-a11y-scanned', {
							detail: { url: url, outcome: outcome }
						} ) );
						resolve( outcome );
					} ).catch( function () {
						fail( strings.loadFailed );
					} );
				};
				doc.head.appendChild( script );
			}, { once: true } );

			frame.src = scanUrl( url );
			frameWrap.appendChild( frame );
		} );
	}

	function targets() {
		return Array.prototype.map.call( select.options, function ( option ) {
			return { url: option.value, title: option.textContent, edit: option.getAttribute( 'data-edit' ) || '' };
		} );
	}

	window.PlainlyA11y = {
		scanPage: scanPage,
		targets: targets,
		setBusy: setBusy,
		strings: strings
	};

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		var url = select.value;
		var editUrl = select.options[ select.selectedIndex ].getAttribute( 'data-edit' ) || '';
		results.hidden = true;
		setBusy( true );
		setStatus( strings.loading );
		scanPage( url, function () {
			setStatus( strings.scanning );
		} ).then( function ( outcome ) {
			setBusy( false );
			renderResults( outcome, editUrl, url );
		} ).catch( function ( error ) {
			setBusy( false );
			setStatus( error.message );
		} );
	} );
}() );
