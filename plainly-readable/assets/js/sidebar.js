/**
 * Plainly Readable – block editor sidebar.
 *
 * Written without JSX so it runs without a build step.
 */
( function ( wp, PR, config ) {
	'use strict';

	if ( ! wp || ! PR ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useSelect = wp.data.useSelect;
	var dispatch = wp.data.dispatch;
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;

	// WP 6.6+ exposes these on wp.editor; older versions on wp.editPost.
	var source = ( wp.editor && wp.editor.PluginSidebar ) ? wp.editor : wp.editPost;
	var PluginSidebar = source.PluginSidebar;
	var PluginSidebarMoreMenuItem = source.PluginSidebarMoreMenuItem;

	var SIDEBAR = 'plainly-readable-sidebar';
	config = config || {};
	var target = config.targetGrade || 8;

	var TEXT_BLOCKS = {
		'core/paragraph': { attr: 'content', kind: 'paragraph' },
		'core/heading': { attr: 'content', kind: 'heading' },
		'core/list-item': { attr: 'content', kind: 'listItem' },
		'core/verse': { attr: 'content', kind: 'paragraph' },
		'core/preformatted': { attr: 'content', kind: 'paragraph' },
		'core/pullquote': { attr: 'value', kind: 'paragraph' },
		'core/details': { attr: 'summary', kind: 'heading' }
	};

	function toPlainText( html ) {
		if ( html === undefined || html === null ) {
			return '';
		}
		var str = String( html ); // RichTextData (WP 6.5+) stringifies to HTML.
		if ( str.indexOf( '<' ) === -1 && str.indexOf( '&' ) === -1 ) {
			return str;
		}
		var doc = new window.DOMParser().parseFromString( str.replace( /<br\s*\/?>/gi, '\n' ), 'text/html' );
		return doc.body.textContent || '';
	}

	function collectSegments( blocks, out ) {
		( blocks || [] ).forEach( function ( block ) {
			var def = TEXT_BLOCKS[ block.name ];
			if ( def ) {
				out.push( { id: block.clientId, text: toPlainText( block.attributes[ def.attr ] ), kind: def.kind } );
			}
			if ( block.innerBlocks && block.innerBlocks.length ) {
				collectSegments( block.innerBlocks, out );
			}
		} );
		return out;
	}

	// Let add-ons (such as Pro) read the editor's text the same way.
	PR.collectSegments = collectSegments;

	function truncate( text, max ) {
		text = String( text );
		return text.length > max ? text.slice( 0, max - 1 ).trim() + '…' : text;
	}

	function statusFor( grade ) {
		if ( grade <= target ) { return 'good'; }
		if ( grade <= target + 2 ) { return 'ok'; }
		return 'hard';
	}

	function labelFor( grade ) {
		if ( grade <= 6 ) { return __( 'Very easy', 'plainly-readable' ); }
		if ( grade <= 8 ) { return __( 'Plain', 'plainly-readable' ); }
		if ( grade <= 10 ) { return __( 'Fairly hard', 'plainly-readable' ); }
		if ( grade <= 12 ) { return __( 'Hard', 'plainly-readable' ); }
		return __( 'Very hard', 'plainly-readable' );
	}

	function goTo( clientId ) {
		dispatch( 'core/block-editor' ).selectBlock( clientId );
	}

	/**
	 * Edits for an item's one-click swap, or null when it needs a person.
	 */
	function swapPlan( item ) {
		if ( ! PR.swaps || ! item.suggestion || item.source === undefined ) {
			return null;
		}
		var editor = wp.data.select( 'core/block-editor' );
		if ( editor.getBlockEditingMode && editor.getBlockEditingMode( item.id ) === 'disabled' ) {
			return null;
		}
		return PR.swaps.plan( item.source, item.index, item.match, item.suggestion, config.swapRules );
	}

	/**
	 * Swap phrases in the post, keeping bold, links and other formatting.
	 * Everything changes in one step, so one Undo puts it all back.
	 *
	 * @param {Array} items Items with id, match, suggestion and index.
	 * @return {number} How many were changed.
	 */
	function applySwaps( items ) {
		var RT = wp.richText;
		var byBlock = {};
		var count = 0;
		items.forEach( function ( item ) {
			( byBlock[ item.id ] = byBlock[ item.id ] || [] ).push( item );
		} );
		var changes = [];
		Object.keys( byBlock ).forEach( function ( id ) {
			var block = wp.data.select( 'core/block-editor' ).getBlock( id );
			var def = block && TEXT_BLOCKS[ block.name ];
			if ( ! def ) {
				return;
			}
			var original = block.attributes[ def.attr ];
			var spaces = block.name === 'core/preformatted' || block.name === 'core/verse';
			var value = RT.create( { html: String( original ), preserveWhiteSpace: spaces } );
			var changed = 0;
			// Last one first, so earlier positions stay the same.
			byBlock[ id ].slice().sort( function ( a, b ) { return b.index - a.index; } ).forEach( function ( item ) {
				var at = PR.swaps.locate( value.text, item.match, item.index );
				var edits = at === -1 ? null : PR.swaps.plan( value.text, at, item.match, item.suggestion, config.swapRules );
				if ( ! edits ) {
					return;
				}
				edits.forEach( function ( e ) {
					var piece = RT.create( { text: e.insert } );
					var formats = value.formats[ e.start ];
					if ( formats ) {
						for ( var i = 0; i < e.insert.length; i++ ) {
							piece.formats[ i ] = formats;
						}
					}
					value = RT.insert( value, piece, e.start, e.end );
				} );
				changed++;
			} );
			if ( changed ) {
				var html = RT.toHTMLString( { value: value, preserveWhiteSpace: spaces } );
				var attrs = {};
				// WP 6.5+ keeps rich text as an object; older versions use a string.
				attrs[ def.attr ] = typeof original !== 'string' && RT.RichTextData ? RT.RichTextData.fromHTMLString( html, { preserveWhiteSpace: spaces } ) : html;
				changes.push( { id: id, attrs: attrs } );
				count += changed;
			}
		} );
		if ( changes.length ) {
			var attributes = {};
			changes.forEach( function ( c ) { attributes[ c.id ] = c.attrs; } );
			dispatch( 'core/block-editor' ).updateBlockAttributes( Object.keys( attributes ), attributes, true );
		}
		return count;
	}

	// Add-ons (such as Pro) can offer to swap several at once.
	PR.swapPlan = swapPlan;

	function swapOne( item ) {
		var cut = PR.swaps.isCut( item.suggestion );
		var done = applySwaps( [ item ] );
		wp.a11y.speak( ! done
			? __( 'That text has changed. Please edit it by hand.', 'plainly-readable' )
			: ( cut
				/* translators: %s: the phrase that was removed. */
				? sprintf( __( 'Removed “%s”.', 'plainly-readable' ), item.match )
				/* translators: 1: old phrase, 2: new phrase. */
				: sprintf( __( 'Changed “%1$s” to “%2$s”.', 'plainly-readable' ), item.match, item.suggestion ) ) );
		return done;
	}

	// Add-ons can let writers dismiss a single warning ("Ignore this one").
	var IGNORE_META = '_plainly_readable_ignored';

	var SUMMARY_META = '_plainly_readable_summary';

	function issueKey( kind, item ) {
		return kind + ':' + String( item.match || item.text || item.count ).toLowerCase().replace( /\s+/g, ' ' ).slice( 0, 120 );
	}

	function IssueList( props ) {
		if ( ! props.items.length ) {
			return el( 'p', { className: 'pr-none' }, props.empty );
		}
		return el(
			'ul',
			{ className: 'pr-issues' },
			props.items.map( function ( item, i ) {
				return el(
					'li',
					{ key: i, className: 'pr-issue-row' },
					el(
						Button,
						{ className: 'pr-issue', onClick: function () { goTo( item.id ); } },
						el( 'span', { className: 'pr-issue__text' }, props.renderText( item ) ),
						el( 'span', { className: 'pr-issue__meta' }, props.renderMeta( item ) )
					),
					swapPlan( item ) || props.onIgnore ? el(
						'div',
						{ className: 'pr-actions' },
						swapPlan( item ) ? el(
							Button,
							{
								variant: 'secondary',
								size: 'small',
								className: 'pr-swap',
								onClick: function () { props.onSwap( item ); },
								'aria-label': PR.swaps.isCut( item.suggestion )
									/* translators: %s: the phrase to remove. */
									? sprintf( __( 'Cut it: remove “%s”', 'plainly-readable' ), item.match )
									/* translators: 1: old phrase, 2: new phrase. */
									: sprintf( __( 'Use this: change “%1$s” to “%2$s”', 'plainly-readable' ), item.match, item.suggestion )
							},
							PR.swaps.isCut( item.suggestion ) ? __( 'Cut it', 'plainly-readable' ) : __( 'Use this', 'plainly-readable' )
						) : null,
						props.onIgnore ? el(
							Button,
							{
								variant: 'link',
								className: 'pr-ignore',
								onClick: function () { props.onIgnore( item ); },
								/* translators: %s: the text of the warning. */
								'aria-label': sprintf( __( 'Ignore: %s', 'plainly-readable' ), truncate( props.renderText( item ), 60 ) )
							},
							__( 'Ignore', 'plainly-readable' )
						) : null
					) : null
				);
			} )
		);
	}

	function Section( props ) {
		var count = props.items.length;
		var ref = useRef( null );
		var refocus = useRef( false );

		// The swapped item leaves the list, so move focus to the next one.
		useEffect( function () {
			if ( ! refocus.current || ! ref.current ) {
				return;
			}
			refocus.current = false;
			var next = ref.current.querySelector( '.pr-swap' ) || ref.current.querySelector( '.components-panel__body-toggle' );
			if ( next ) {
				next.focus();
			}
		}, [ props.items.map( function ( i ) { return i.id + ':' + i.index + ':' + i.match; } ).join( '|' ) ] );

		function onSwap( item ) {
			// Wait for the list to catch up before taking another click.
			if ( ! refocus.current ) {
				refocus.current = swapOne( item ) > 0;
			}
		}
		function swapMany( items ) {
			if ( refocus.current ) {
				return;
			}
			var done = applySwaps( items );
			refocus.current = done > 0;
			/* translators: %d: number of phrases changed. */
			wp.a11y.speak( sprintf( _n( 'Changed %d phrase.', 'Changed %d phrases.', done, 'plainly-readable' ), done ) );
		}
		var actions = ( count && wp.hooks && wp.hooks.applyFilters )
			? wp.hooks.applyFilters( 'plainlyReadable.sectionActions', null, props.kind, props.items, swapMany )
			: null;

		return el(
			PanelBody,
			{
				ref: ref,
				title: el(
					Fragment,
					null,
					props.title,
					el( 'span', { className: 'pr-count pr-count--' + ( count ? 'warn' : 'ok' ) }, count )
				),
				initialOpen: props.initialOpen && count > 0
			},
			props.help ? el( 'p', { className: 'pr-help' }, props.help ) : null,
			actions,
			el( IssueList, Object.assign( {}, props, { onSwap: onSwap } ) )
		);
	}

	function ScoreCard( props ) {
		var r = props.result;
		var status = statusFor( r.grade );
		var issueCount = props.issueCount || 0;
		var message = status === 'good'
			? ( issueCount
				? sprintf(
					/* translators: %d: number of issues to fix. */
					_n( 'Easy to read overall, with %d thing to tidy up below.', 'Easy to read overall, with %d things to tidy up below.', issueCount, 'plainly-readable' ),
					issueCount
				)
				: __( 'On target. Nice and clear.', 'plainly-readable' ) )
			: sprintf(
				/* translators: %d: target grade level. */
				__( 'Above your target of grade %d. Try the fixes below.', 'plainly-readable' ),
				target
			) + ( props.suggestSummary ? ' ' + __( 'If the topic has to stay complex, add a plain-language summary.', 'plainly-readable' ) : '' );

		return el(
			'div',
			{ className: 'pr-score pr-score--' + status },
			el(
				'div',
				{ className: 'pr-score__main' },
				el( 'span', { className: 'pr-score__label' }, __( 'Reading level', 'plainly-readable' ) ),
				el( 'span', { className: 'pr-score__grade' }, r.grade < 1 ? __( 'Below grade 1', 'plainly-readable' ) : sprintf(
					/* translators: %s: grade level number. */
					__( 'Grade %s', 'plainly-readable' ),
					r.grade.toFixed( 1 )
				) ),
				el( 'span', { className: 'pr-score__word' }, labelFor( r.grade ) )
			),
			el( 'p', { className: 'pr-score__msg', role: 'status' }, message ),
			el(
				'p',
				{ className: 'pr-score__target' },
				sprintf(
					/* translators: %d: target grade level. */
					__( 'Lower grades are easier to read. Your target: grade %d.', 'plainly-readable' ),
					target
				),
				config.settingsUrl ? ' ' : null,
				config.settingsUrl ? el( 'a', { href: config.settingsUrl }, __( 'Change', 'plainly-readable' ) ) : null
			),
			el(
				'dl',
				{ className: 'pr-stats' },
				el( 'dt', null, __( 'Words', 'plainly-readable' ) ), el( 'dd', null, r.words.toLocaleString() ),
				el( 'dt', null, __( 'Reading time', 'plainly-readable' ) ), el( 'dd', null, sprintf(
					/* translators: %d: minutes. */
					_n( '%d min', '%d min', r.readingMinutes, 'plainly-readable' ),
					r.readingMinutes
				) ),
				el( 'dt', null, __( 'Avg. sentence', 'plainly-readable' ) ), el( 'dd', null, sprintf(
					/* translators: %s: average words per sentence. */
					__( '%s words', 'plainly-readable' ),
					r.avgSentenceWords
				) ),
				el( 'dt', null, __( 'Long words', 'plainly-readable' ) ), el( 'dd', null, r.complexWordPct + '%' ),
				el( 'dt', null, __( 'Reading ease', 'plainly-readable' ) ), el( 'dd', null, r.ease + ' / 100' )
			),
			config.showFormulas && r.formulas ? el(
				'details',
				{ className: 'pr-formulas' },
				el( 'summary', null, __( 'Other reading-level scores', 'plainly-readable' ) ),
				el(
					'dl',
					{ className: 'pr-stats' },
					el( 'dt', null, 'Flesch-Kincaid' ), el( 'dd', null, r.grade.toFixed( 1 ) ),
					el( 'dt', null, 'Gunning Fog' ), el( 'dd', null, r.formulas.fog.toFixed( 1 ) ),
					el( 'dt', null, 'SMOG' ), el( 'dd', null, r.formulas.smog.toFixed( 1 ) ),
					el( 'dt', null, 'Coleman-Liau' ), el( 'dd', null, r.formulas.coleman.toFixed( 1 ) ),
					el( 'dt', null, 'ARI' ), el( 'dd', null, r.formulas.ari.toFixed( 1 ) )
				),
				el( 'p', { className: 'pr-help' }, r.tooShort
					? __( 'These scores are less reliable under 100 words.', 'plainly-readable' )
					: __( 'All scores are US school grades. Different formulas weigh sentence length and word length differently.', 'plainly-readable' ) )
			) : null
		);
	}

	/**
	 * Marks the issues in the text itself, with a switch and a key to the colours.
	 * The same issues are in the lists below, so nothing depends on seeing colour.
	 */
	function Highlighter( props ) {
		var on = useSelect( function ( select ) {
			var saved = select( 'core/preferences' ) && select( 'core/preferences' ).get( 'plainly-readable', 'highlights' );
			return saved === undefined ? true : !! saved;
		}, [] );
		// Changing the preview size can redraw the post, so paint again.
		var view = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return [
				editor.getDeviceType ? editor.getDeviceType() : '',
				editor.getRenderingMode ? editor.getRenderingMode() : ''
			].join( '|' );
		}, [] );
		var items = props.items;

		useEffect( function () {
			if ( ! on || ! PR.highlights.supported() ) {
				PR.highlights.clear();
				return;
			}
			PR.highlights.paint( items );
			var again = setTimeout( function () { PR.highlights.paint( items ); }, 600 );
			return function () { clearTimeout( again ); };
		}, [ on, view, items ] );

		// Closing the sidebar takes the highlights away.
		useEffect( function () {
			return function () { PR.highlights.clear(); };
		}, [] );

		if ( ! PR.highlights.supported() ) {
			return null;
		}
		function has( kind ) {
			return items.some( function ( i ) { return i.kind === kind; } );
		}
		var key = [
			[ 'long', __( 'Long sentence', 'plainly-readable' ) ],
			[ 'wordy', __( 'Wordy phrase', 'plainly-readable' ) ],
			[ 'passive', __( 'Passive voice', 'plainly-readable' ) ]
		].concat( has( 'extra' ) ? [ [ 'extra', __( 'Other checks', 'plainly-readable' ) ] ] : [] );

		return el(
			'div',
			{ className: 'pr-highlights' },
			el( ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Highlight in the text', 'plainly-readable' ),
				checked: on,
				onChange: function ( value ) {
					dispatch( 'core/preferences' ).set( 'plainly-readable', 'highlights', value );
				}
			} ),
			on ? el(
				'ul',
				{ className: 'pr-key', 'aria-label': __( 'What the highlights mean', 'plainly-readable' ) },
				key.map( function ( k ) {
					return el( 'li', { key: k[ 0 ] }, el( 'span', { className: 'pr-mark pr-mark--' + k[ 0 ] }, k[ 1 ] ) );
				} )
			) : null
		);
	}

	/**
	 * A short, simple version of the page, shown to visitors.
	 */
	function SummaryPanel( props ) {
		var text = props.value;
		var res = text.trim() ? PR.analyze( [ { id: 'summary', text: text, kind: 'paragraph' } ], config ) : null;
		var note = '';
		if ( res && res.words ) {
			/* translators: %d: number of words. */
			note = sprintf( _n( '%d word,', '%d words,', res.words, 'plainly-readable' ), res.words ) + ' ' + ( res.grade < 1
				? __( 'below grade 1.', 'plainly-readable' )
				/* translators: %s: grade level number. */
				: sprintf( __( 'grade %s.', 'plainly-readable' ), res.grade.toFixed( 1 ) ) ) + ' ' + ( res.grade <= target
				? __( 'Easy to read.', 'plainly-readable' )
				/* translators: %d: target grade level. */
				: sprintf( __( 'Above your target of grade %d. Try shorter sentences and everyday words.', 'plainly-readable' ), target ) );
		}
		var where = {
			before: __( 'Visitors see this before the content.', 'plainly-readable' ),
			after: __( 'Visitors see this after the content.', 'plainly-readable' ),
			off: __( 'Summaries are turned off on this site, so visitors won’t see this.', 'plainly-readable' )
		}[ config.summary.place ];
		return el(
			PanelBody,
			{ title: __( 'Plain-language summary', 'plainly-readable' ), initialOpen: !! text || props.needed },
			el( 'p', { className: 'pr-help' }, __( 'For a page that has to stay complex, give readers the main points in a few short sentences.', 'plainly-readable' ) + ' ' + where ),
			el( TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Summary', 'plainly-readable' ),
				rows: 6,
				value: text,
				maxLength: 3000,
				onChange: function ( v ) {
					var meta = {};
					meta[ SUMMARY_META ] = v;
					dispatch( 'core/editor' ).editPost( { meta: meta } );
				}
			} ),
			note ? el( 'p', { className: 'pr-summary-note' }, note ) : null
		);
	}

	/**
	 * A short note about Pro and its free trial, under the results.
	 */
	function UpgradeNote( props ) {
		var hiddenState = useState( false );
		if ( hiddenState[ 0 ] || ! config.upgrade ) {
			return null;
		}
		var u = config.upgrade;
		function newTab() {
			return el( 'span', { className: 'screen-reader-text' }, ' ' + __( '(opens in a new tab)', 'plainly-readable' ) );
		}
		return el(
			'div',
			{ className: 'pr-upgrade' },
			el( 'h2', { className: 'pr-upgrade__title' }, __( 'Check your whole site with Pro', 'plainly-readable' ) ),
			el( 'p', null, props.hard
				? __( 'This page is above your target. Pro finds every other page that is too, hardest first, and emails you a weekly summary.', 'plainly-readable' )
				: __( 'This page is on target. Pro checks every post and page in one click, shows the hardest ones first, and emails you a weekly summary.', 'plainly-readable' ) ),
			el(
				'p',
				null,
				el( 'a', { className: 'components-button is-secondary', href: u.trialUrl, target: '_blank', rel: 'noopener noreferrer' },
					/* translators: %d: number of days. */
					sprintf( __( 'Try Pro free for %d days', 'plainly-readable' ), u.trialDays ), newTab() )
			),
			el( 'p', { className: 'pr-help' }, __( 'No card needed.', 'plainly-readable' ) ),
			el(
				'p',
				{ className: 'pr-upgrade__more' },
				el( 'a', { href: u.proUrl, target: '_blank', rel: 'noopener noreferrer' }, __( 'See what is in Pro', 'plainly-readable' ), newTab() ),
				el( Button, {
					variant: 'link',
					onClick: function () {
						config.upgrade = null;
						hiddenState[ 1 ]( true );
						if ( window.fetch ) {
							window.fetch( u.hideUrl, { credentials: 'same-origin' } );
						}
						if ( wp.a11y && wp.a11y.speak ) {
							wp.a11y.speak( __( 'Hidden for 30 days.', 'plainly-readable' ) );
						}
					}
				}, __( 'Not now', 'plainly-readable' ) )
			)
		);
	}

	function ReadabilityPanel() {
		var blocks = useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlocks();
		}, [] );

		var ignoredRaw = useSelect( function ( select ) {
			if ( ! config.ignore ) {
				return '';
			}
			var meta = select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
			return meta[ IGNORE_META ] || '';
		}, [] );

		var summary = useSelect( function ( select ) {
			if ( ! config.summary ) {
				return null;
			}
			var meta = select( 'core/editor' ).getEditedPostAttribute( 'meta' );
			return meta && meta[ SUMMARY_META ] !== undefined ? String( meta[ SUMMARY_META ] ) : null;
		}, [] );

		var state = useState( null );
		var result = state[ 0 ];
		var setResult = state[ 1 ];

		useEffect( function () {
			var timer = setTimeout( function () {
				var segments = collectSegments( blocks, [] );
				var analysis = PR.analyze( segments, config );
				// Add-ons can add their own checks. Each one is
				// { kind, title, help, empty, items: [ { id, text|match, meta } ] }.
				var extra = ( wp.hooks && wp.hooks.applyFilters )
					? wp.hooks.applyFilters( 'plainlyReadable.extraChecks', [], segments, config )
					: [];
				analysis.extra = Array.isArray( extra ) ? extra.filter( function ( c ) {
					return c && c.kind && Array.isArray( c.items );
				} ) : [];
				setResult( analysis );
			}, 400 );
			return function () { clearTimeout( timer ); };
		}, [ blocks ] );

		if ( ! result ) {
			return el( 'div', { className: 'pr-panel' }, el( 'p', { className: 'pr-none' }, __( 'Checking…', 'plainly-readable' ) ) );
		}

		if ( ! result.words ) {
			return el(
				'div',
				{ className: 'pr-panel' },
				el( 'p', { className: 'pr-empty' }, __( 'Start writing and your reading level will show up here.', 'plainly-readable' ) )
			);
		}

		var ignored = [];
		try {
			ignored = ignoredRaw ? JSON.parse( ignoredRaw ) : [];
		} catch ( e ) {
			ignored = [];
		}
		if ( ! Array.isArray( ignored ) ) {
			ignored = [];
		}
		var off = config.disabledChecks || [];
		function visible( kind, items ) {
			if ( off.indexOf( kind ) !== -1 ) {
				return [];
			}
			return items.filter( function ( i ) { return ignored.indexOf( issueKey( kind, i ) ) === -1; } );
		}
		function onIgnoreFor( kind ) {
			if ( ! config.ignore ) {
				return null;
			}
			return function ( item ) {
				var meta = {};
				meta[ IGNORE_META ] = JSON.stringify( ignored.concat( [ issueKey( kind, item ) ] ) );
				dispatch( 'core/editor' ).editPost( { meta: meta } );
			};
		}
		function clearIgnored() {
			var meta = {};
			meta[ IGNORE_META ] = '';
			dispatch( 'core/editor' ).editPost( { meta: meta } );
		}

		var iss = {
			longSentences: visible( 'longSentences', result.issues.longSentences ),
			wordy: visible( 'wordy', result.issues.wordy ),
			passive: visible( 'passive', result.issues.passive ),
			longParagraphs: visible( 'longParagraphs', result.issues.longParagraphs ),
			headings: visible( 'headings', result.issues.headings )
		};
		var extraChecks = ( result.extra || [] ).filter( function ( c ) { return off.indexOf( c.kind ) === -1; } ).map( function ( c ) {
			return { check: c, items: visible( c.kind, c.items ) };
		} );
		var issueCount = iss.longSentences.length + iss.wordy.length + iss.passive.length + iss.longParagraphs.length + iss.headings.length;
		extraChecks.forEach( function ( x ) { issueCount += x.items.length; } );
		function shown( kind ) {
			return off.indexOf( kind ) === -1;
		}
		var marks = [].concat(
			iss.longSentences.map( function ( i ) { return { id: i.id, kind: 'long', text: i.text }; } ),
			iss.passive.map( function ( i ) { return { id: i.id, kind: 'passive', text: i.text, match: i.match }; } ),
			iss.wordy.map( function ( i ) { return { id: i.id, kind: 'wordy', match: i.match, index: i.index }; } )
		);
		extraChecks.forEach( function ( x ) {
			x.items.forEach( function ( i ) {
				if ( i.match ) {
					marks.push( { id: i.id, kind: 'extra', match: i.match, index: i.index } );
				}
			} );
		} );

		return el(
			'div',
			{ className: 'pr-panel' },
			el( ScoreCard, { result: result, issueCount: issueCount, suggestSummary: summary === '' } ),
			el( Highlighter, { items: marks } ),
			shown( 'longSentences' ) && el( Section, {
				kind: 'longSentences',
				onIgnore: onIgnoreFor( 'longSentences' ),
				title: __( 'Long sentences', 'plainly-readable' ),
				items: iss.longSentences,
				initialOpen: true,
				help: sprintf(
					/* translators: %d: word limit. */
					__( 'Sentences over %d words. Split them in two or cut extra words.', 'plainly-readable' ),
					config.maxSentenceWords || 20
				),
				empty: __( 'No long sentences.', 'plainly-readable' ),
				renderText: function ( i ) { return truncate( i.text, 110 ); },
				renderMeta: function ( i ) {
					/* translators: %d: number of words. */
					return sprintf( _n( '%d word', '%d words', i.count, 'plainly-readable' ), i.count );
				}
			} ),
			shown( 'wordy' ) && el( Section, {
				kind: 'wordy',
				onIgnore: onIgnoreFor( 'wordy' ),
				title: __( 'Wordy phrases', 'plainly-readable' ),
				items: iss.wordy,
				initialOpen: true,
				help: __( 'Swap these for shorter, everyday words.', 'plainly-readable' ),
				empty: __( 'No wordy phrases found.', 'plainly-readable' ),
				renderText: function ( i ) { return '“' + i.match + '”'; },
				renderMeta: function ( i ) {
					/* translators: %s: suggested replacement. */
					return sprintf( __( 'Try: %s', 'plainly-readable' ), i.suggestion );
				}
			} ),
			shown( 'passive' ) && el( Section, {
				kind: 'passive',
				onIgnore: onIgnoreFor( 'passive' ),
				title: __( 'Passive voice', 'plainly-readable' ),
				items: iss.passive,
				help: __( 'Say who does what: “We sent the form” instead of “The form was sent.”', 'plainly-readable' ),
				empty: __( 'No passive voice found.', 'plainly-readable' ),
				renderText: function ( i ) { return truncate( i.text, 110 ); },
				renderMeta: function ( i ) { return '“' + i.match + '”'; }
			} ),
			shown( 'longParagraphs' ) && el( Section, {
				kind: 'longParagraphs',
				onIgnore: onIgnoreFor( 'longParagraphs' ),
				title: __( 'Long paragraphs', 'plainly-readable' ),
				items: iss.longParagraphs,
				help: __( 'Big blocks of text are hard to scan. Break them up.', 'plainly-readable' ),
				empty: __( 'No long paragraphs.', 'plainly-readable' ),
				renderText: function ( i ) { return truncate( i.text, 80 ); },
				renderMeta: function ( i ) {
					/* translators: %d: number of words. */
					return sprintf( _n( '%d word', '%d words', i.count, 'plainly-readable' ), i.count );
				}
			} ),
			shown( 'headings' ) && el( Section, {
				kind: 'headings',
				onIgnore: onIgnoreFor( 'headings' ),
				title: __( 'Missing headings', 'plainly-readable' ),
				items: iss.headings,
				help: sprintf(
					/* translators: %d: number of words. */
					__( 'Add a heading every %d words or so to help readers find their way.', 'plainly-readable' ),
					config.headingGap || 300
				),
				empty: __( 'Headings look good.', 'plainly-readable' ),
				renderText: function () { return __( 'Long stretch without a heading', 'plainly-readable' ); },
				renderMeta: function ( i ) {
					/* translators: %d: number of words. */
					return sprintf( __( 'About %d words', 'plainly-readable' ), i.count );
				}
			} ),
			extraChecks.map( function ( x ) {
				return el( Section, {
					key: x.check.kind,
					kind: x.check.kind,
					onIgnore: onIgnoreFor( x.check.kind ),
					title: x.check.title,
					items: x.items,
					initialOpen: !! x.check.initialOpen,
					help: x.check.help,
					empty: x.check.empty || __( 'Nothing to fix here.', 'plainly-readable' ),
					renderText: function ( i ) { return i.text ? truncate( i.text, 110 ) : '“' + i.match + '”'; },
					renderMeta: function ( i ) { return i.meta || ''; }
				} );
			} ),
			summary !== null ? el( SummaryPanel, { value: summary, needed: result.grade > target } ) : null,
			result.tooShort ? null : el( UpgradeNote, { hard: result.grade > target } ),
			ignored.length ? el(
				'p',
				{ className: 'pr-footer' },
				sprintf(
					/* translators: %d: number of ignored warnings. */
					_n( '%d warning ignored on this post.', '%d warnings ignored on this post.', ignored.length, 'plainly-readable' ),
					ignored.length
				),
				' ',
				el( Button, { variant: 'link', onClick: clearIgnored }, __( 'Show them again', 'plainly-readable' ) )
			) : null,
			config.settingsUrl
				? el( 'p', { className: 'pr-footer' }, el( 'a', { href: config.settingsUrl }, __( 'Change your target reading level', 'plainly-readable' ) ) )
				: null
		);
	}

	var icon = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
		el( 'path', { fillRule: 'evenodd', d: 'M5 3h6.5a5 5 0 0 1 0 10H8v8H5V3zm3 3v4h3.5a2 2 0 0 0 0-4H8z' } ),
		el( 'rect', { x: 13, y: 15, width: 8, height: 2, rx: 1 } ),
		el( 'rect', { x: 13, y: 19, width: 6, height: 2, rx: 1 } )
	);

	function PlainlyReadableSidebar() {
		return el(
			Fragment,
			null,
			el( PluginSidebarMoreMenuItem, { target: SIDEBAR, icon: icon }, __( 'Plainly Readable', 'plainly-readable' ) ),
			el(
				PluginSidebar,
				{ name: SIDEBAR, title: __( 'Plainly Readable', 'plainly-readable' ), icon: icon },
				el( ReadabilityPanel )
			)
		);
	}

	wp.plugins.registerPlugin( 'plainly-readable', { render: PlainlyReadableSidebar } );
} )( window.wp, window.PlainlyReadable, window.plainlyReadableConfig );
