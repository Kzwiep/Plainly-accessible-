/**
 * Plainly Accessible: check a draft before it is published.
 *
 * Saves a preview the same way the editor's Preview button does, loads it
 * in a hidden frame on this site, runs axe-core inside it, and lists the
 * problems found in the page content. Nothing leaves the site.
 */
( function ( wp ) {
	'use strict';

	var config = window.plainlyA11yPrepublish;
	if ( ! config || ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var components = wp.components;
	var editorApi = wp.editor || {};
	var editPostApi = wp.editPost || {};
	var PrePublishPanel = editorApi.PluginPrePublishPanel || editPostApi.PluginPrePublishPanel;
	var DocumentPanel = editorApi.PluginDocumentSettingPanel || editPostApi.PluginDocumentSettingPanel;
	var s = config.strings;
	var LOCK = 'plainly-a11y-prepublish';
	var CONTENT_AREAS = '.entry-content, .wp-block-post-content, .post-content, .page-content';
	var BLOCKING = [ 'critical', 'serious' ];
	var IMPACT_ORDER = [ 'critical', 'serious', 'moderate', 'minor' ];

	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		return template.replace( /%(\d)\$s/g, function ( m, n ) {
			return String( args[ Number( n ) - 1 ] );
		} ).replace( '%s', String( args[ 0 ] ) );
	}

	function withFlag( url ) {
		var parsed = new URL( url, window.location.href );
		parsed.searchParams.set( config.scanFlag, '1' );
		return parsed.toString();
	}

	// Wait for fonts and a short quiet period, so script-built parts are in.
	function settle( win, doc ) {
		var fonts = doc.fonts && doc.fonts.ready ? doc.fonts.ready : Promise.resolve();
		return fonts.catch( function () {} ).then( function () {
			return new Promise( function ( resolve ) {
				var quiet;
				var observer = new win.MutationObserver( function () {
					win.clearTimeout( quiet );
					quiet = win.setTimeout( done, 400 );
				} );
				var cap = win.setTimeout( done, 3000 );
				function done() {
					observer.disconnect();
					win.clearTimeout( quiet );
					win.clearTimeout( cap );
					resolve();
				}
				observer.observe( doc.documentElement, { childList: true, subtree: true, attributes: true } );
				quiet = win.setTimeout( done, 400 );
			} );
		} );
	}

	// Run axe-core on one address; resolves with problems inside the content.
	function checkUrl( url ) {
		return new Promise( function ( resolve, reject ) {
			var frame = document.createElement( 'iframe' );
			frame.setAttribute( 'aria-hidden', 'true' );
			frame.setAttribute( 'tabindex', '-1' );
			frame.title = 'scan';
			frame.style.cssText = 'position:absolute;left:-10000px;top:0;width:1200px;height:900px;border:0;';
			var timer = window.setTimeout( function () {
				fail( s.timedOut );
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
				} catch ( e ) {
					fail( s.loadFailed );
					return;
				}
				if ( ! doc || ! doc.documentElement ) {
					fail( s.loadFailed );
					return;
				}
				var script = doc.createElement( 'script' );
				script.src = config.engineUrl;
				script.onerror = function () {
					fail( s.loadFailed );
				};
				script.onload = function () {
					settle( win, doc ).then( function () {
						var rules = {};
						( config.disabledRules || [] ).forEach( function ( id ) {
							rules[ id ] = { enabled: false };
						} );
						return win.axe.run( doc, {
							runOnly: { type: 'tag', values: config.wcagTags },
							rules: rules,
							resultTypes: [ 'violations' ]
						} );
					} ).then( function ( outcome ) {
						var hasContent = !! doc.querySelector( CONTENT_AREAS );
						var problems = [];
						outcome.violations.forEach( function ( rule ) {
							var nodes = rule.nodes.filter( function ( node ) {
								if ( ! hasContent ) {
									return true;
								}
								var element = null;
								try {
									element = doc.querySelector( node.target && node.target[ 0 ] );
								} catch ( e ) {
									element = null;
								}
								return element && element.closest( CONTENT_AREAS );
							} );
							if ( nodes.length ) {
								var plain = config.rules[ rule.id ];
								problems.push( {
									id: rule.id,
									impact: rule.impact || 'minor',
									title: plain ? plain.title : rule.help,
									fix: plain ? plain.fix : '',
									places: nodes.length
								} );
							}
						} );
						problems.sort( function ( a, b ) {
							return IMPACT_ORDER.indexOf( a.impact ) - IMPACT_ORDER.indexOf( b.impact );
						} );
						cleanUp();
						resolve( { problems: problems, wholePage: ! hasContent } );
					} ).catch( function () {
						fail( s.loadFailed );
					} );
				};
				doc.head.appendChild( script );
			}, { once: true } );

			frame.src = withFlag( url );
			document.body.appendChild( frame );
		} );
	}

	/*
	 * Images with no description that are not marked decorative. WordPress
	 * prints these as alt="" (the code for "decorative"), so no automatic
	 * page check can catch them; the editor knows the difference.
	 */
	function missingDescriptions() {
		var found = [];
		function walk( blocks ) {
			( blocks || [] ).forEach( function ( block ) {
				var a = block.attributes || {};
				if ( block.name === 'core/image' && a.url && ! String( a.alt || '' ).trim() && ! a.isDecorative ) {
					found.push( block.clientId );
				}
				if ( block.name === 'core/media-text' && a.mediaType === 'image' && a.mediaUrl && ! String( a.mediaAlt || '' ).trim() ) {
					found.push( block.clientId );
				}
				walk( block.innerBlocks );
			} );
		}
		walk( wp.data.select( 'core/block-editor' ).getBlocks() );
		return found;
	}

	function addEditorProblems( result ) {
		var ids = missingDescriptions();
		if ( ! ids.length ) {
			return result;
		}
		var already = result.problems.some( function ( p ) {
			return p.id === 'image-alt';
		} );
		var problem = {
			id: 'plainly-editor-image-alt',
			impact: 'critical',
			title: config.rules[ 'image-alt' ] ? config.rules[ 'image-alt' ].title : s.imageAlt,
			fix: s.imageAltFix,
			places: ids.length,
			blocks: ids
		};
		if ( already ) {
			// The page check found some too; keep one entry, with the editor's buttons.
			result.problems = result.problems.filter( function ( p ) {
				return p.id !== 'image-alt';
			} );
		}
		result.problems.unshift( problem );
		return result;
	}

	// Save a preview of the current edits (like the Preview button), then check it.
	function checkDraft() {
		var editor = wp.data.dispatch( 'core/editor' );
		var select = wp.data.select( 'core/editor' );
		return Promise.resolve( editor.savePost( { isPreview: true } ) ).then( function () {
			var link = select.getEditedPostPreviewLink() || ( select.getPermalink && select.getPermalink() );
			if ( ! link ) {
				throw new Error( s.noPreview );
			}
			return checkUrl( link );
		} ).then( addEditorProblems );
	}

	/*
	 * One check per version of the content, shared by every panel. Saving
	 * the preview briefly replaces the publish panel with a spinner, which
	 * unmounts it; keeping the check here means it carries on instead of
	 * starting over when the panel comes back.
	 */
	var cache = { key: null, promise: null, result: null, error: '' };

	function contentKey() {
		var select = wp.data.select( 'core/editor' );
		return String( select.getEditedPostAttribute( 'title' ) ) + '\n' + String( select.getEditedPostContent() );
	}

	function startCheck( force ) {
		var key = contentKey();
		if ( ! force && cache.key === key && ( cache.promise || cache.result ) ) {
			return cache.promise || Promise.resolve( cache.result );
		}
		var entry = { key: key, promise: null, result: null, error: '' };
		entry.promise = checkDraft().then( function ( result ) {
			entry.result = result;
			entry.promise = null;
			return result;
		}, function ( error ) {
			entry.error = error.message || s.loadFailed;
			entry.promise = null;
			throw error;
		} );
		cache = entry;
		return entry.promise;
	}

	function isBlocking( result ) {
		return !! result && result.problems.some( function ( p ) {
			return BLOCKING.indexOf( p.impact ) !== -1;
		} );
	}

	function ProblemList( props ) {
		var result = props.result;
		if ( ! result.problems.length ) {
			return el( 'p', { className: 'plainly-a11y-pp-clear' }, s.noProblems );
		}
		var places = result.problems.reduce( function ( n, p ) {
			return n + p.places;
		}, 0 );
		return el( 'div', null,
			el( 'p', null, format( result.problems.length === 1 ? s.summaryOne : s.summaryMany, result.problems.length, places ) ),
			result.wholePage ? el( 'p', { className: 'plainly-a11y-pp-note' }, s.wholePage ) : null,
			el( 'ul', { className: 'plainly-a11y-pp-list' }, result.problems.map( function ( p ) {
				return el( 'li', { key: p.id, className: 'plainly-a11y-pp-' + p.impact },
					el( 'strong', null, ( s.impact[ p.impact ] || p.impact ) + ': ' ),
					p.title,
					p.places > 1 ? ' ' + format( s.places, p.places ) : '',
					p.fix ? el( 'span', { className: 'plainly-a11y-pp-fix' }, p.fix ) : null,
					p.blocks ? el( 'span', { className: 'plainly-a11y-pp-select' }, p.blocks.map( function ( id, i ) {
						return el( components.Button, { key: id, variant: 'link', onClick: function () {
							wp.data.dispatch( 'core/block-editor' ).selectBlock( id );
						} }, format( s.selectImage, i + 1 ) );
					} ) ) : null
				);
			} ) )
		);
	}

	function Checker( props ) {
		var fresh = cache.key === contentKey();
		var state = useState( {
			busy: fresh && !! cache.promise,
			result: fresh ? cache.result : null,
			error: fresh ? cache.error : '',
			overridden: false
		} );
		var st = state[ 0 ];
		var set = state[ 1 ];
		var required = config.mode === 'required' && props.gate;
		var mounted = wp.element.useRef( true );

		function run( force ) {
			set( { busy: true, result: null, error: '', overridden: false } );
			startCheck( force ).then( function ( result ) {
				if ( mounted.current ) {
					set( { busy: false, result: result, error: '', overridden: false } );
				}
			}, function ( error ) {
				if ( mounted.current ) {
					set( { busy: false, result: null, error: error.message || s.loadFailed, overridden: false } );
				}
			} );
		}

		useEffect( function () {
			mounted.current = true;
			if ( props.auto ) {
				run( false );
			}
			return function () {
				mounted.current = false;
			};
		}, [] );

		// "Required": keep the Publish button locked while serious problems remain.
		var locked = required && ! st.overridden && ( st.busy || isBlocking( st.result ) );
		useEffect( function () {
			if ( ! required ) {
				return undefined;
			}
			var editor = wp.data.dispatch( 'core/editor' );
			if ( locked ) {
				editor.lockPostSaving( LOCK );
			} else {
				editor.unlockPostSaving( LOCK );
			}
			return function () {
				editor.unlockPostSaving( LOCK );
			};
		}, [ locked ] );

		var children = [];
		if ( st.busy ) {
			children.push( el( 'p', { key: 'busy', className: 'plainly-a11y-pp-busy', role: 'status' }, components.Spinner ? el( components.Spinner ) : null, ' ', s.checking ) );
		} else if ( st.error ) {
			children.push( el( 'p', { key: 'error', role: 'alert' }, st.error ) );
		} else if ( st.result ) {
			children.push( el( 'div', { key: 'result', role: 'status' }, el( ProblemList, { result: st.result } ) ) );
		} else {
			children.push( el( 'p', { key: 'intro' }, s.intro ) );
		}
		if ( locked && ! st.busy ) {
			children.push( el( 'p', { key: 'locked', className: 'plainly-a11y-pp-locked' }, s.locked ) );
			if ( config.canOverride ) {
				children.push( el( components.Button, { key: 'override', variant: 'link', isDestructive: true, onClick: function () {
					set( Object.assign( {}, st, { overridden: true } ) );
				} }, s.override ) );
			}
		}
		children.push( el( 'p', { key: 'actions' },
			el( components.Button, { variant: 'secondary', onClick: function () {
				run( true );
			}, disabled: st.busy, __next40pxDefaultSize: true }, st.result || st.error ? s.again : s.check )
		) );
		return el( 'div', { className: 'plainly-a11y-pp' }, children );
	}

	wp.plugins.registerPlugin( 'plainly-a11y-prepublish', {
		render: function () {
			var parts = [];
			if ( PrePublishPanel ) {
				parts.push( el( PrePublishPanel, { key: 'pre', title: s.title, initialOpen: true, className: 'plainly-a11y-pp-panel' },
					el( Checker, { auto: true, gate: true } ) ) );
			}
			if ( DocumentPanel ) {
				parts.push( el( DocumentPanel, { key: 'doc', name: 'plainly-a11y-check', title: s.title, className: 'plainly-a11y-pp-panel' },
					el( Checker, { auto: false, gate: false } ) ) );
			}
			return el( wp.element.Fragment, null, parts );
		}
	} );
}( window.wp ) );
