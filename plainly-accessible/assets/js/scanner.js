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
	var WCAG_TAGS = config.wcagTags || [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

	/*
	 * Add-ons can adjust each scan's outcome before it is shown and saved,
	 * for example to leave out problems someone chose to ignore. Each
	 * filter gets ( outcome, url ) and returns the outcome.
	 */
	var outcomeFilters = [];

	function applyFilters( outcome, url ) {
		return outcomeFilters.reduce( function ( current, filter ) {
			try {
				return filter( current, url ) || current;
			} catch ( error ) {
				return current;
			}
		}, outcome );
	}

	/*
	 * Add-ons can add their own checks that look at the loaded page, such
	 * as its stylesheets. Each check gets ( doc, win, url ) and returns a
	 * list of problems (or a promise of one) in the same shape as the
	 * engine's: { id, impact, tags, help, nodes: [ { html, target,
	 * failureSummary, owner? } ] }.
	 */
	var pageChecks = [];

	function runPageChecks( doc, win, url ) {
		var off = config.disabledRules || [];
		return Promise.all( pageChecks.map( function ( check ) {
			return Promise.resolve().then( function () {
				return check( doc, win, url );
			} ).catch( function () {
				return [];
			} );
		} ) ).then( function ( lists ) {
			return lists.reduce( function ( all, found ) {
				return all.concat( Array.isArray( found ) ? found : [] );
			}, [] ).filter( function ( rule ) {
				return rule && rule.id && rule.nodes && rule.nodes.length && off.indexOf( rule.id ) === -1;
			} );
		} );
	}

	// Checks someone turned off in the settings. Only rules the engine
	// knows are passed to it; add-on checks are filtered separately.
	function ruleOptions( win ) {
		var known = {};
		try {
			win.axe.getRules().forEach( function ( rule ) {
				known[ rule.ruleId ] = true;
			} );
		} catch ( error ) {
			known = null;
		}
		var rules = {};
		( config.disabledRules || [] ).forEach( function ( id ) {
			if ( ! known || known[ id ] ) {
				rules[ id ] = { enabled: false };
			}
		} );
		return rules;
	}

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
	var counts = document.getElementById( 'plainly-a11y-counts' );
	var clear = document.getElementById( 'plainly-a11y-clear' );
	var againButton = document.getElementById( 'plainly-a11y-again' );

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

	var SVG_NS = 'http://www.w3.org/2000/svg';

	/*
	 * Small line icons. Shapes are fixed here; nothing from the page or
	 * the user is turned into markup.
	 */
	var OWNER_ICONS = {
		person: [ [ 'circle', { cx: '12', cy: '8', r: '4' } ], [ 'path', { d: 'M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6' } ] ],
		layout: [ [ 'rect', { x: '3', y: '4', width: '18', height: '16', rx: '2' } ], [ 'path', { d: 'M3 9h18' } ] ]
	};

	function lineIcon( name, size ) {
		var svg = document.createElementNS( SVG_NS, 'svg' );
		var attrs = {
			width: String( size ), height: String( size ), viewBox: '0 0 24 24', fill: 'none',
			stroke: 'currentColor', 'stroke-width': '2.2', 'stroke-linecap': 'round',
			'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false'
		};
		Object.keys( attrs ).forEach( function ( key ) {
			svg.setAttribute( key, attrs[ key ] );
		} );
		OWNER_ICONS[ name ].forEach( function ( shape ) {
			var node = document.createElementNS( SVG_NS, shape[ 0 ] );
			Object.keys( shape[ 1 ] ).forEach( function ( key ) {
				node.setAttribute( key, shape[ 1 ][ key ] );
			} );
			svg.appendChild( node );
		} );
		return svg;
	}

	// Severity icons are drawn once by the server in the summary cards; reuse them.
	function impactIcon( impact, size ) {
		var source = counts && counts.querySelector( '[data-impact="' + impact + '"] svg' );
		if ( ! source ) {
			return document.createTextNode( '' );
		}
		var icon = source.cloneNode( true );
		icon.setAttribute( 'width', String( size ) );
		icon.setAttribute( 'height', String( size ) );
		return icon;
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
		// Stop before <body>: plugins such as WooCommerce put their name there on every page.
		for ( var node = element; node && node.nodeType === 1 && node.tagName !== 'BODY' && node.tagName !== 'HTML'; node = node.parentElement ) {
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

	function elementFor( doc, node ) {
		var selector = node.target && node.target[ 0 ];
		if ( typeof selector !== 'string' ) {
			return null;
		}
		try {
			return doc.querySelector( selector );
		} catch ( error ) {
			return null;
		}
	}

	/*
	 * Which shared part of the page an element sits in: a menu, the site
	 * header, the site footer or a sidebar. These usually repeat on every
	 * page, so one fix there fixes the whole site. Headers and footers
	 * inside a post (such as a post's own title area) do not count.
	 */
	var REGIONS = [
		[ 'menu', 'nav, [role="navigation"]' ],
		[ 'header', 'header, [role="banner"], .site-header, #masthead' ],
		[ 'footer', 'footer, [role="contentinfo"], .site-footer, #colophon' ],
		[ 'sidebar', 'aside, [role="complementary"], .widget-area, #secondary, .sidebar' ]
	];
	var INSIDE_CONTENT = 'main article, [role="main"] article, ' + CONTENT_AREAS;

	function regionOf( element ) {
		if ( ! element || element.closest( CONTENT_AREAS ) ) {
			return '';
		}
		for ( var i = 0; i < REGIONS.length; i++ ) {
			var part = element.closest( REGIONS[ i ][ 1 ] );
			if ( part && ! part.closest( INSIDE_CONTENT ) ) {
				return REGIONS[ i ][ 0 ];
			}
		}
		return '';
	}

	/*
	 * Which block each element came from. While a page is checked, the
	 * server wraps every block in small comments (see
	 * class-plainly-a11y-locate.php). Read them in page order, remember
	 * the innermost block for each element, then take them out so the
	 * check sees the page exactly as visitors do.
	 */
	var MARKER = /^plainly-a11y (\S+) (\S+)$/;
	var MARKER_END = '/plainly-a11y';
	var BLOCK_MARK = 'data-plainly-a11y-block';
	var IMAGE_MARK = 'data-plainly-a11y-image';

	function readMarkers( doc ) {
		var found = { blocks: new Map(), images: new Map() };
		var open = [];
		var used = [];
		var walker = doc.createTreeWalker( doc.documentElement, 1 | 128 ); // Elements and comments.
		while ( walker.nextNode() ) {
			var node = walker.currentNode;
			if ( node.nodeType === 8 ) {
				var match = MARKER.exec( node.data );
				if ( match ) {
					open.push( { path: match[ 1 ], name: match[ 2 ] } );
					used.push( node );
				} else if ( node.data === MARKER_END ) {
					open.pop();
					used.push( node );
				}
				continue;
			}
			if ( open.length ) {
				found.blocks.set( node, open[ open.length - 1 ] );
			}
			if ( node.hasAttribute( BLOCK_MARK ) ) {
				var parts = node.getAttribute( BLOCK_MARK ).split( ' ' );
				found.blocks.set( node, { path: parts[ 0 ], name: parts[ 1 ] || '' } );
				node.removeAttribute( BLOCK_MARK );
			}
			if ( node.hasAttribute( IMAGE_MARK ) ) {
				found.images.set( node, node.getAttribute( IMAGE_MARK ) );
				node.removeAttribute( IMAGE_MARK );
			}
		}
		used.forEach( function ( comment ) {
			comment.remove();
		} );
		return found;
	}

	function blockOf( marks, element ) {
		for ( var node = element; node && marks; node = node.parentElement ) {
			if ( marks.blocks.has( node ) ) {
				return marks.blocks.get( node );
			}
		}
		return null;
	}

	/*
	 * The Media Library picture behind a problem that a picture description
	 * would fix, such as a linked picture with no description.
	 */
	var PICTURE_RULES = [ 'image-alt', 'image-redundant-alt', 'link-name', 'button-name' ];

	function pictureOf( marks, ruleId, element ) {
		if ( ! marks || PICTURE_RULES.indexOf( ruleId ) === -1 ) {
			return '';
		}
		var images = element.tagName === 'IMG' ? [ element ] : element.querySelectorAll( 'img' );
		return images.length === 1 && marks.images.has( images[ 0 ] ) ? marks.images.get( images[ 0 ] ) : '';
	}

	/*
	 * Product cards repeat for every product, so a problem in the card's
	 * design is shared, wherever the list of products appears. It is not
	 * shared when the card is built from blocks on this very page, or when
	 * the fix is one product's own picture description.
	 */
	var PRODUCT_CARDS = 'ul.products > li.product, .wc-block-grid__product, .wc-block-product';

	function inSharedCard( marks, element ) {
		var card = element.closest( PRODUCT_CARDS );
		if ( ! card ) {
			return false;
		}
		var inner = blockOf( marks, element );
		var outer = blockOf( marks, card.parentElement );
		return ( inner ? inner.path : '' ) === ( outer ? outer.path : '' );
	}

	function ownerOf( doc, node, element, marks ) {
		if ( ! element ) {
			return { kind: 'theme' };
		}
		// WordPress's own blocks on this page are the page editor's to fix.
		var block = blockOf( marks, element );
		if ( block && block.name.indexOf( 'core/' ) === 0 && block.name !== 'core/shortcode' ) {
			return { kind: 'content' };
		}
		var plugin = pluginFor( element );
		if ( plugin ) {
			return { kind: 'plugin', name: plugin.name, slug: plugin.slug, version: plugin.version };
		}
		if ( element.closest( CONTENT_AREAS ) || block ) {
			return { kind: 'content' };
		}
		return { kind: config.isBlockTheme ? 'site' : 'theme' };
	}

	function classify( outcome, doc, marks ) {
		outcome.violations.forEach( function ( rule ) {
			rule.nodes.forEach( function ( node ) {
				var element = elementFor( doc, node );
				if ( ! node.owner ) {
					node.owner = ownerOf( doc, node, element, marks );
				}
				var block = element ? blockOf( marks, element ) : null;
				node.region = block ? '' : regionOf( element );
				if ( ! element ) {
					return;
				}
				node.picture = pictureOf( marks, rule.id, element );
				if ( ! node.region && ! node.picture && inSharedCard( marks, element ) ) {
					node.region = 'products';
				}
				if ( block && ! node.region && ! node.picture ) {
					node.block = block;
				}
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
		var kind = mixed ? 'mixed' : first.kind;
		var box = el( 'div', { 'class': 'plainly-a11y-owner plainly-a11y-owner-' + kind } );
		box.appendChild( lineIcon( kind === 'content' ? 'person' : 'layout', 18 ) );
		var p = el( 'p' );
		p.appendChild( el( 'strong', null, strings.whoCanFix + ':' ) );
		p.appendChild( document.createTextNode( ' ' + ( mixed ? strings.ownerMixed : ownerText( first ) ) ) );
		var text = el( 'div' );
		text.appendChild( p );
		var shared = rule.nodes.length > 0 && rule.nodes.every( function ( node ) {
			return node.region;
		} );
		if ( shared && strings.sharedNote ) {
			var cards = strings.sharedCard && rule.nodes.every( function ( node ) {
				return node.region === 'products';
			} );
			text.appendChild( el( 'p', { 'class': 'plainly-a11y-shared-note' }, cards ? strings.sharedCard : strings.sharedNote ) );
		}
		box.appendChild( text );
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

	/*
	 * Contrast fixer: for text that is hard to read, suggest the nearest
	 * text colour (and background colour) that passes, keeping the same hue
	 * so the design still looks like itself.
	 */
	var MAX_COLOUR_PAIRS = 4;
	var CONTRAST_MARGIN = 0.1;

	function parseHex( hex ) {
		var m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec( String( hex || '' ).trim() );
		if ( ! m ) {
			return null;
		}
		var h = m[ 1 ].length === 3 ? m[ 1 ].replace( /./g, '$&$&' ) : m[ 1 ];
		return [ 0, 2, 4 ].map( function ( i ) {
			return parseInt( h.slice( i, i + 2 ), 16 );
		} );
	}

	function toHex( rgb ) {
		return '#' + rgb.map( function ( v ) {
			var s = Math.round( Math.max( 0, Math.min( 255, v ) ) ).toString( 16 );
			return s.length === 1 ? '0' + s : s;
		} ).join( '' );
	}

	function luminance( rgb ) {
		var c = rgb.map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}

	function ratio( a, b ) {
		var la = luminance( a );
		var lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	}

	function toHsl( rgb ) {
		var r = rgb[ 0 ] / 255, g = rgb[ 1 ] / 255, b = rgb[ 2 ] / 255;
		var max = Math.max( r, g, b ), min = Math.min( r, g, b );
		var l = ( max + min ) / 2, h = 0, s = 0, d = max - min;
		if ( d ) {
			s = l > 0.5 ? d / ( 2 - max - min ) : d / ( max + min );
			h = max === r ? ( g - b ) / d + ( g < b ? 6 : 0 ) : max === g ? ( b - r ) / d + 2 : ( r - g ) / d + 4;
			h /= 6;
		}
		return [ h, s, l ];
	}

	function fromHsl( hsl ) {
		var h = hsl[ 0 ], s = hsl[ 1 ], l = hsl[ 2 ];
		if ( ! s ) {
			return [ l * 255, l * 255, l * 255 ];
		}
		function hue( p, q, t ) {
			t = t < 0 ? t + 1 : t > 1 ? t - 1 : t;
			if ( t < 1 / 6 ) {
				return p + ( q - p ) * 6 * t;
			}
			if ( t < 1 / 2 ) {
				return q;
			}
			return t < 2 / 3 ? p + ( q - p ) * ( 2 / 3 - t ) * 6 : p;
		}
		var q = l < 0.5 ? l * ( 1 + s ) : l + s - l * s;
		var p = 2 * l - q;
		return [ hue( p, q, h + 1 / 3 ) * 255, hue( p, q, h ) * 255, hue( p, q, h - 1 / 3 ) * 255 ];
	}

	/*
	 * Move one colour's lightness (darker or lighter, whichever needs the
	 * smaller change) until it reaches the target ratio against the other.
	 * Returns null when no lightness of that hue can get there.
	 */
	function nearestPassing( change, fixed, target ) {
		var hsl = toHsl( change );
		var best = null;
		[ 0, 1 ].forEach( function ( end ) {
			var bound = fromHsl( [ hsl[ 0 ], hsl[ 1 ], end ] );
			if ( ratio( bound, fixed ) < target ) {
				return;
			}
			var lo = hsl[ 2 ], hi = end;
			for ( var i = 0; i < 24; i++ ) {
				var mid = ( lo + hi ) / 2;
				if ( ratio( fromHsl( [ hsl[ 0 ], hsl[ 1 ], mid ] ), fixed ) >= target ) {
					hi = mid;
				} else {
					lo = mid;
				}
			}
			var colour = fromHsl( [ hsl[ 0 ], hsl[ 1 ], hi ] ).map( Math.round );
			// Rounding can land a hair short; nudge until it passes.
			for ( var step = 0; step < 20 && ratio( colour, fixed ) < target; step++ ) {
				colour = colour.map( function ( v ) {
					return end ? Math.min( 255, v + 1 ) : Math.max( 0, v - 1 );
				} );
			}
			var distance = Math.abs( hi - hsl[ 2 ] );
			if ( ! best || distance < best.distance ) {
				best = { rgb: colour, distance: distance };
			}
		} );
		return best ? best.rgb : null;
	}

	function contrastPairs( rule ) {
		var seen = {};
		var pairs = [];
		rule.nodes.forEach( function ( node ) {
			var check = ( node.any || [] ).filter( function ( c ) {
				return c.id === 'color-contrast' && c.data;
			} )[ 0 ];
			if ( ! check ) {
				return;
			}
			var data = check.data;
			var fg = parseHex( data.fgColor );
			var bg = parseHex( data.bgColor );
			var key = String( data.fgColor ) + '|' + String( data.bgColor );
			if ( seen[ key ] ) {
				seen[ key ].count++;
				return;
			}
			var needed = parseFloat( data.expectedContrastRatio ) || 4.5;
			var pair = { fg: fg, bg: bg, needed: needed, count: 1, current: Number( data.contrastRatio ) || ( fg && bg ? ratio( fg, bg ) : 0 ) };
			if ( fg && bg ) {
				pair.newFg = nearestPassing( fg, bg, needed + CONTRAST_MARGIN );
				pair.newBg = nearestPassing( bg, fg, needed + CONTRAST_MARGIN );
			}
			seen[ key ] = pair;
			pairs.push( pair );
		} );
		return pairs;
	}

	function swatch( fg, bg, label ) {
		var box = el( 'span', { 'class': 'plainly-a11y-swatch', 'aria-hidden': 'true' }, 'Aa' );
		box.style.color = toHex( fg );
		box.style.backgroundColor = toHex( bg );
		var wrap = el( 'span', { 'class': 'plainly-a11y-swatch-wrap' } );
		wrap.appendChild( box );
		wrap.appendChild( el( 'span', null, label ) );
		return wrap;
	}

	function renderContrastFixer( rule, small ) {
		var pairs = contrastPairs( rule );
		if ( ! pairs.length ) {
			return null;
		}
		var box = el( 'div', { 'class': 'plainly-a11y-contrast' } );
		box.appendChild( el( small, null, strings.contrastTitle ) );
		var items = el( 'ul' );
		pairs.slice( 0, MAX_COLOUR_PAIRS ).forEach( function ( pair ) {
			var li = el( 'li' );
			if ( ! pair.fg || ! pair.bg ) {
				li.appendChild( el( 'p', null, strings.contrastNoBg ) );
				items.appendChild( li );
				return;
			}
			li.appendChild( swatch( pair.fg, pair.bg, format( strings.contrastNow, toHex( pair.fg ), toHex( pair.bg ), pair.current.toFixed( 2 ), pair.needed ) +
				( pair.count > 1 ? ' ' + format( strings.contrastPlaces, pair.count ) : '' ) ) );
			var options = el( 'ul', { 'class': 'plainly-a11y-contrast-options' } );
			if ( pair.newFg ) {
				var o1 = el( 'li' );
				o1.appendChild( swatch( pair.newFg, pair.bg, format( strings.contrastText, toHex( pair.newFg ), ratio( pair.newFg, pair.bg ).toFixed( 2 ) ) ) );
				options.appendChild( o1 );
			}
			if ( pair.newBg ) {
				var o2 = el( 'li' );
				o2.appendChild( swatch( pair.fg, pair.newBg, format( strings.contrastBg, toHex( pair.newBg ), ratio( pair.fg, pair.newBg ).toFixed( 2 ) ) ) );
				options.appendChild( o2 );
			}
			if ( ! pair.newFg && ! pair.newBg ) {
				options.appendChild( el( 'li', null, strings.contrastNone ) );
			}
			li.appendChild( options );
			items.appendChild( li );
		} );
		box.appendChild( items );
		box.appendChild( el( 'p', { 'class': 'description' }, strings.contrastHow ) );
		return box;
	}

	function byImpact( a, b ) {
		return IMPACT_ORDER.indexOf( a.impact ) - IMPACT_ORDER.indexOf( b.impact );
	}

	function hasContentOwner( rule ) {
		return rule.nodes.some( function ( node ) {
			return node.owner && node.owner.kind === 'content';
		} );
	}

	// A link that keeps the results open while the problem is fixed in a new tab.
	function newTabLink( url, label, className ) {
		var link = el( 'a', { href: url, target: '_blank', rel: 'noopener' }, label + ' ' );
		if ( className ) {
			link.className = className;
		}
		link.appendChild( el( 'span', { 'class': 'screen-reader-text' }, strings.opensNewTab ) );
		return link;
	}

	function blockUrl( editUrl, block ) {
		var url = new URL( editUrl, window.location.href );
		url.searchParams.set( config.blockArgs.path, block.path );
		url.searchParams.set( config.blockArgs.name, block.name );
		return url.toString();
	}

	function pictureUrl( id ) {
		return config.mediaEdit + encodeURIComponent( id );
	}

	// Every place is in the same block, so one link is enough.
	function inOneBlock( rule ) {
		return rule.nodes.every( function ( node ) {
			return node.block && rule.nodes[ 0 ].block && node.block.path === rule.nodes[ 0 ].block.path;
		} );
	}

	// The main button: straight to the block or picture when we know it.
	function renderFixLink( rule, editUrl ) {
		var blocks = rule.nodes.filter( function ( node ) {
			return node.block;
		} );
		var pictures = rule.nodes.filter( function ( node ) {
			return node.picture;
		} );
		var main = 'button button-primary';
		if ( editUrl && blocks.length ) {
			return newTabLink( blockUrl( editUrl, blocks[ 0 ].block ), inOneBlock( rule ) ? strings.goToBlock : strings.goToFirst, main );
		}
		if ( pictures.length && pictures.length === rule.nodes.length ) {
			return newTabLink( pictureUrl( pictures[ 0 ].picture ), pictures.length === 1 ? strings.openPicture : strings.goToFirst, main );
		}
		if ( editUrl && hasContentOwner( rule ) ) {
			return newTabLink( editUrl, strings.editPage, main );
		}
		return null;
	}

	/*
	 * Split what was found into problems on this page and problems in
	 * shared parts of the site. A problem type found in both is listed in
	 * both, each with its own places.
	 */
	function splitShared( violations ) {
		var groups = { page: [], shared: [] };
		violations.forEach( function ( rule ) {
			var parts = { page: [], shared: [] };
			rule.nodes.forEach( function ( node ) {
				parts[ node.region ? 'shared' : 'page' ].push( node );
			} );
			[ 'page', 'shared' ].forEach( function ( key ) {
				if ( parts[ key ].length ) {
					groups[ key ].push( Object.assign( {}, rule, { nodes: parts[ key ] } ) );
				}
			} );
		} );
		return groups;
	}

	function renderGroup( key, title, note, rules, editUrl, pageUrl ) {
		var id = 'plainly-a11y-group-' + key;
		var section = el( 'section', { 'class': 'plainly-a11y-group', 'aria-labelledby': id } );
		section.appendChild( el( 'h3', { id: id }, title + ' (' + rules.length + ')' ) );
		section.appendChild( el( 'p', { 'class': 'plainly-a11y-group-note' }, note ) );
		rules.forEach( function ( rule ) {
			section.appendChild( renderViolation( rule, editUrl, pageUrl, 4 ) );
		} );
		return section;
	}

	function renderViolation( rule, editUrl, pageUrl, level ) {
		level = level || 3;
		var small = 'h' + ( level + 1 );
		var text = plain( rule );
		var impact = rule.impact || 'minor';
		var article = el( 'article', { 'class': 'plainly-a11y-issue plainly-a11y-impact-' + impact, 'data-rule': rule.id } );

		var head = el( 'div', { 'class': 'plainly-a11y-issue-head' } );
		var title = el( 'h' + level, { 'class': 'plainly-a11y-issue-title' } );
		var badge = el( 'span', { 'class': 'plainly-a11y-badge' } );
		badge.appendChild( impactIcon( impact, 14 ) );
		badge.appendChild( document.createTextNode( strings.impact[ impact ] || impact ) );
		title.appendChild( badge );
		title.appendChild( document.createTextNode( ' ' + text.title ) );
		head.appendChild( title );
		head.appendChild( el( 'span', { 'class': 'plainly-a11y-issue-places' },
			rule.nodes.length === 1 ? strings.placeShort : format( strings.placesShort, rule.nodes.length ) ) );
		article.appendChild( head );

		article.appendChild( renderOwner( rule, editUrl ) );

		var grid = el( 'div', { 'class': 'plainly-a11y-issue-grid' } );
		var who = el( 'div' );
		who.appendChild( el( small, null, strings.whoAffected ) );
		who.appendChild( el( 'p', null, text.who ) );
		grid.appendChild( who );
		if ( text.fix ) {
			var how = el( 'div' );
			how.appendChild( el( small, null, strings.howToFix ) );
			how.appendChild( el( 'p', null, text.fix ) );
			grid.appendChild( how );
		}
		article.appendChild( grid );

		if ( rule.id === 'color-contrast' ) {
			var fixer = renderContrastFixer( rule, small );
			if ( fixer ) {
				article.appendChild( fixer );
			}
		}

		var actions = el( 'div', { 'class': 'plainly-a11y-actions' } );
		var fixLink = renderFixLink( rule, editUrl );
		if ( fixLink ) {
			actions.appendChild( fixLink );
		}
		var extra = ( config.ruleActions || {} )[ rule.id ];
		if ( extra && extra.url && extra.label ) {
			actions.appendChild( el( 'a', { href: extra.url, 'class': 'button' }, extra.label ) );
		}
		var link = guideUrl( rule );
		if ( link ) {
			var guide = el( 'a', { href: link, target: '_blank', rel: 'noopener noreferrer' }, strings.fullGuide + ' ' );
			guide.appendChild( el( 'span', { 'class': 'screen-reader-text' }, strings.opensNewTab ) );
			actions.appendChild( guide );
		}
		article.appendChild( actions );

		article.appendChild( renderReports( rule, pageUrl ) );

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
			if ( node.region && strings.regions && strings.regions[ node.region ] ) {
				item.appendChild( el( 'p', { 'class': 'plainly-a11y-node-owner' }, strings.foundIn + ': ' + strings.regions[ node.region ] ) );
			}
			if ( rule.nodes.length > 1 && ! inOneBlock( rule ) && ( node.picture || ( node.block && editUrl ) ) ) {
				var jump = el( 'p', { 'class': 'plainly-a11y-jump' } );
				jump.appendChild( node.picture ?
					newTabLink( pictureUrl( node.picture ), strings.openPicture ) :
					newTabLink( blockUrl( editUrl, node.block ), strings.goToBlock ) );
				item.appendChild( jump );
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

	function tallyOf( rules ) {
		var tally = { critical: 0, serious: 0, moderate: 0, minor: 0 };
		rules.forEach( function ( rule ) {
			var impact = rule.impact || 'minor';
			tally[ impact ] = ( tally[ impact ] || 0 ) + 1;
		} );
		return tally;
	}

	// The big number is this page only; shared parts get their own line.
	function renderCounts( groups ) {
		var page = tallyOf( groups.page );
		var shared = tallyOf( groups.shared );
		Array.prototype.forEach.call( counts.querySelectorAll( '[data-impact]' ), function ( card ) {
			var impact = card.getAttribute( 'data-impact' );
			var n = page[ impact ] || 0;
			var number = card.querySelector( '.plainly-a11y-count-number' );
			number.textContent = String( n );
			card.classList.toggle( 'plainly-a11y-count-none', n === 0 );
			var old = card.querySelector( '.plainly-a11y-count-shared' );
			if ( old ) {
				old.remove();
			}
			if ( shared[ impact ] ) {
				number.after( el( 'span', { 'class': 'plainly-a11y-count-shared' }, format( strings.countShared, shared[ impact ] ) ) );
			}
		} );
		return page.critical + shared.critical;
	}

	function placesIn( rules ) {
		return rules.reduce( function ( total, rule ) {
			return total + rule.nodes.length;
		}, 0 );
	}

	function renderResults( outcome, editUrl, pageUrl, pageTitle ) {
		var violations = outcome.violations.slice().sort( byImpact );
		var groups = splitShared( violations );

		list.textContent = '';
		heading.textContent = pageTitle ? format( strings.resultsFor, pageTitle ) : heading.textContent;

		var found = violations.length > 0;
		counts.hidden = ! found;
		clear.hidden = found;
		summary.hidden = ! found;

		if ( found ) {
			var critical = renderCounts( groups );
			var sharedCount = count( groups.shared.length, strings.problemOne, strings.problemMany );
			var text = '';
			if ( groups.page.length ) {
				text = format(
					strings.summary,
					count( groups.page.length, strings.problemOne, strings.problemMany ),
					count( placesIn( groups.page ), strings.placeOne, strings.placeMany )
				) + ( groups.shared.length ? ' ' + format( strings.sharedToo, sharedCount ) : '' );
			} else {
				text = format( strings.sharedOnly, sharedCount );
			}
			summary.textContent = text + ( critical ? ' ' + strings.fixFirst : '' );
		} else {
			summary.textContent = '';
		}

		if ( groups.shared.length ) {
			if ( groups.page.length ) {
				list.appendChild( renderGroup( 'page', strings.groupPage, strings.groupPageNote, groups.page, editUrl, pageUrl ) );
			}
			list.appendChild( renderGroup( 'shared', strings.groupShared, strings.groupSharedNote, groups.shared, editUrl, pageUrl ) );
		} else {
			groups.page.forEach( function ( rule ) {
				list.appendChild( renderViolation( rule, editUrl, pageUrl ) );
			} );
		}
		renderReview( outcome.incomplete || [] );

		results.hidden = false;
		setStatus( found ? strings.done : strings.done + ' ' + strings.noProblems + '.' );
		document.dispatchEvent( new CustomEvent( 'plainly-a11y-rendered', {
			detail: { url: pageUrl, outcome: outcome, list: list }
		} ) );
		heading.focus();
	}

	if ( againButton ) {
		againButton.addEventListener( 'click', function () {
			select.focus();
		} );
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
				var marks = readMarkers( doc );
				var script = doc.createElement( 'script' );
				script.src = config.engineUrl;
				script.onerror = function () {
					fail( strings.noEngine );
				};
				script.onload = function () {
					settle( win, doc ).then( function () {
						return win.axe.run( doc, {
							runOnly: { type: 'tag', values: WCAG_TAGS },
							rules: ruleOptions( win ),
							resultTypes: [ 'violations', 'incomplete' ]
						} );
					} ).then( function ( outcome ) {
						return runPageChecks( doc, win, url ).then( function ( extra ) {
							outcome.violations = outcome.violations.concat( extra );
							return outcome;
						} );
					} ).then( function ( outcome ) {
						classify( outcome, doc, marks );
						outcome = applyFilters( outcome, url );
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
		strings: strings,
		addOutcomeFilter: function ( filter ) {
			if ( typeof filter === 'function' ) {
				outcomeFilters.push( filter );
			}
		},
		addPageCheck: function ( check ) {
			if ( typeof check === 'function' ) {
				pageChecks.push( check );
			}
		},
		plain: plain
	};

	// A short note about Pro under the results (see class-plainly-a11y-upgrade.php).
	if ( config.upgrade ) {
		var upgradeBox = document.getElementById( 'plainly-a11y-upgrade' );
		var IMAGE_RULES = [ 'image-alt', 'role-img-alt', 'input-image-alt', 'svg-img-alt', 'object-alt' ];
		document.addEventListener( 'plainly-a11y-rendered', function ( event ) {
			if ( ! upgradeBox || ! config.upgrade ) {
				return;
			}
			var u = config.upgrade;
			var us = u.strings;
			var violations = ( event.detail && event.detail.outcome && event.detail.outcome.violations ) || [];
			var images = violations.reduce( function ( total, rule ) {
				return IMAGE_RULES.indexOf( rule.id ) > -1 ? total + rule.nodes.length : total;
			}, 0 );
			var text = us.general;
			if ( ! violations.length ) {
				text = us.clear;
			} else if ( images >= 2 ) {
				text = format( us.images, String( images ) );
			}

			upgradeBox.textContent = '';
			var note = el( 'div', { 'class': 'plainly-a11y-upgrade-note' } );
			note.appendChild( el( 'p', { 'class': 'plainly-a11y-upgrade-title' }, us.title ) );
			note.appendChild( el( 'p', null, text ) );
			var actions = el( 'p', { 'class': 'plainly-a11y-upgrade-actions' } );
			var trial = el( 'a', { 'class': 'button', href: u.trialUrl, target: '_blank', rel: 'noopener noreferrer' }, us.trial + ' ' );
			trial.appendChild( el( 'span', { 'class': 'screen-reader-text' }, us.newTab ) );
			actions.appendChild( trial );
			actions.appendChild( el( 'span', { 'class': 'plainly-a11y-upgrade-nocard' }, us.noCard ) );
			var more = el( 'a', { href: u.proUrl, target: '_blank', rel: 'noopener noreferrer' }, us.more + ' ' );
			more.appendChild( el( 'span', { 'class': 'screen-reader-text' }, us.newTab ) );
			actions.appendChild( more );
			var later = el( 'button', { type: 'button', 'class': 'button-link' }, us.later );
			later.addEventListener( 'click', function () {
				window.fetch( u.hideUrl + '&quiet=1', { credentials: 'same-origin' } ).catch( function () {} );
				config.upgrade = null;
				upgradeBox.textContent = '';
				heading.focus();
			} );
			actions.appendChild( later );
			note.appendChild( actions );
			upgradeBox.appendChild( note );
		} );
	}

	// Count finished checks so the one-time review note can appear later.
	if ( config.review ) {
		document.addEventListener( 'plainly-a11y-scanned', function () {
			var body = new FormData();
			body.append( 'action', config.review.action );
			body.append( '_ajax_nonce', config.review.nonce );
			window.fetch( config.review.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).catch( function () {} );
		} );
	}

	// After a check goes well, ask for a review right there (see class-plainly-a11y-review.php).
	if ( config.review && config.review.resultAction ) {
		var asked = false;
		document.addEventListener( 'plainly-a11y-rendered', function ( event ) {
			if ( asked || document.getElementById( 'plainly-a11y-review-note' ) ) {
				return;
			}
			var detail = event.detail || {};
			var problems = detail.outcome && detail.outcome.violations ? detail.outcome.violations.length : 0;
			var body = new FormData();
			body.append( 'action', config.review.resultAction );
			body.append( '_ajax_nonce', config.review.resultNonce );
			body.append( 'url', detail.url || '' );
			body.append( 'problems', String( problems ) );
			window.fetch( config.review.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( answer ) {
					if ( asked || ! answer || ! answer.success || ! answer.data.show ) {
						return;
					}
					asked = true;
					showHappyNote( answer.data );
				} )
				.catch( function () {} );
		} );
	}

	function showHappyNote( data ) {
		var r = config.review;
		var rs = r.strings;
		var lead = 'clear' === data.kind ? rs.clear : count( data.fewer, rs.betterOne, rs.betterMany );
		var note = el( 'div', { 'class': 'plainly-a11y-review-note plainly-a11y-panel', id: 'plainly-a11y-happy-note', role: 'status' } );
		note.appendChild( el( 'p', null, lead + ' ' + rs.ask ) );
		var actions = el( 'p', { 'class': 'plainly-a11y-review-actions' } );
		var yes = el( 'a', { 'class': 'button button-primary', href: r.reviewUrl, target: '_blank', rel: 'noopener noreferrer' }, rs.yes + ' ' );
		yes.appendChild( el( 'span', { 'class': 'screen-reader-text' }, rs.newTab ) );
		var later = el( 'button', { type: 'button', 'class': 'button-link' }, rs.later );
		var no = el( 'button', { type: 'button', 'class': 'button-link' }, rs.no );
		actions.appendChild( yes );
		actions.appendChild( later );
		actions.appendChild( no );
		note.appendChild( actions );

		function close( url, message ) {
			window.fetch( url, { credentials: 'same-origin' } ).catch( function () {} );
			if ( message ) {
				note.textContent = '';
				note.appendChild( el( 'p', null, message ) );
				window.setTimeout( function () {
					note.remove();
				}, 4000 );
			} else {
				note.remove();
				heading.focus();
			}
		}
		yes.addEventListener( 'click', function () {
			close( r.doneUrl, rs.thanks );
		} );
		later.addEventListener( 'click', function () {
			close( r.laterUrl );
		} );
		no.addEventListener( 'click', function () {
			close( r.doneUrl );
		} );

		// Right under the result summary, where the good news is.
		var anchor = clear.hidden ? summary : clear;
		anchor.parentNode.insertBefore( note, anchor.nextSibling );
	}

	// Opening the review link also hides the note for good.
	var reviewYes = document.getElementById( 'plainly-a11y-review-yes' );
	if ( reviewYes ) {
		reviewYes.addEventListener( 'click', function () {
			window.fetch( reviewYes.getAttribute( 'data-done' ), { credentials: 'same-origin' } ).catch( function () {} );
			var note = document.getElementById( 'plainly-a11y-review-note' );
			if ( note ) {
				note.hidden = true;
			}
		} );
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		var url = select.value;
		var option = select.options[ select.selectedIndex ];
		var editUrl = option.getAttribute( 'data-edit' ) || '';
		var pageTitle = option.textContent;
		results.hidden = true;
		setBusy( true );
		setStatus( strings.loading );
		scanPage( url, function () {
			setStatus( strings.scanning );
		} ).then( function ( outcome ) {
			setBusy( false );
			renderResults( outcome, editUrl, url, pageTitle );
		} ).catch( function ( error ) {
			setBusy( false );
			setStatus( error.message );
		} );
	} );
}() );
