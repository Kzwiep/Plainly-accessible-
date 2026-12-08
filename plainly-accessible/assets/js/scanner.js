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
		if ( config.guideBase ) {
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

	function byImpact( a, b ) {
		return IMPACT_ORDER.indexOf( a.impact ) - IMPACT_ORDER.indexOf( b.impact );
	}

	function renderViolation( rule ) {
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
			if ( node.failureSummary ) {
				item.appendChild( el( 'p', { 'class': 'plainly-a11y-detail' }, node.failureSummary ) );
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

	function renderResults( outcome ) {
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
			list.appendChild( renderViolation( rule ) );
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

	function finish( frame, timer ) {
		window.clearTimeout( timer );
		frame.remove();
		setBusy( false );
	}

	function fail( message, frame, timer ) {
		finish( frame, timer );
		setStatus( message );
	}

	function runScan( url ) {
		var frame = el( 'iframe', { title: 'scan', tabindex: '-1' } );
		var timer = window.setTimeout( function () {
			fail( strings.timedOut, frame, timer );
		}, config.timeoutMs );

		frame.addEventListener( 'load', function () {
			var win, doc;
			try {
				win = frame.contentWindow;
				doc = frame.contentDocument;
			} catch ( error ) {
				fail( strings.loadFailed, frame, timer );
				return;
			}
			if ( ! doc || ! doc.documentElement ) {
				fail( strings.loadFailed, frame, timer );
				return;
			}

			setStatus( strings.scanning );
			var script = doc.createElement( 'script' );
			script.src = config.engineUrl;
			script.onerror = function () {
				fail( strings.noEngine, frame, timer );
			};
			script.onload = function () {
				settle( win, doc ).then( function () {
					return win.axe.run( doc, {
					runOnly: { type: 'tag', values: WCAG_TAGS },
					resultTypes: [ 'violations', 'incomplete' ]
					} );
				} ).then( function ( outcome ) {
					finish( frame, timer );
					renderResults( outcome );
				} ).catch( function () {
					fail( strings.loadFailed, frame, timer );
				} );
			};
			doc.head.appendChild( script );
		}, { once: true } );

		frame.src = scanUrl( url );
		frameWrap.appendChild( frame );
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		if ( ! config.engineUrl ) {
			setStatus( strings.noEngine );
			return;
		}
		results.hidden = true;
		setBusy( true );
		setStatus( strings.loading );
		runScan( select.value );
	} );
}() );
