/**
 * Plainly Readable – text analyzer.
 *
 * Pure functions, no WordPress dependencies. Exposed as window.PlainlyReadable.analyze().
 * Core metrics match includes/class-plainly-readable-analyzer.php.
 */
( function ( root ) {
	'use strict';

	var ABBREVIATIONS = /\b(Mr|Mrs|Ms|Dr|Prof|Sr|Jr|St|vs|etc|e\.g|i\.e|Inc|Ltd|No)\./gi;
	var WORD_RE = /[\p{L}\p{N}]+(?:['’-][\p{L}\p{N}]+)*/gu;

	// Common irregular past participles for passive-voice detection.
	var IRREGULAR = [
		'arisen', 'awoken', 'been', 'beaten', 'become', 'begun', 'bent', 'bet', 'bitten', 'bled', 'blown', 'broken', 'brought',
		'built', 'burnt', 'bought', 'caught', 'chosen', 'come', 'cost', 'cut', 'dealt', 'done', 'drawn', 'driven', 'drunk',
		'eaten', 'fallen', 'fed', 'felt', 'fought', 'found', 'flown', 'forbidden', 'forgotten', 'forgiven', 'frozen', 'given',
		'gone', 'grown', 'hung', 'heard', 'hidden', 'hit', 'held', 'hurt', 'kept', 'known', 'laid', 'led', 'left', 'lent',
		'let', 'lost', 'made', 'meant', 'met', 'paid', 'put', 'read', 'ridden', 'rung', 'risen', 'run', 'said', 'seen',
		'sold', 'sent', 'set', 'shaken', 'shown', 'shut', 'sung', 'sunk', 'sat', 'slept', 'spoken', 'spent', 'spread',
		'stolen', 'struck', 'sworn', 'swept', 'swum', 'taken', 'taught', 'torn', 'told', 'thought', 'thrown', 'understood',
		'woken', 'worn', 'won', 'withdrawn', 'written'
	];
	var IRREGULAR_SET = {};
	IRREGULAR.forEach( function ( w ) { IRREGULAR_SET[ w ] = true; } );

	// "-ed" words that are usually adjectives, not passive verbs.
	var ED_EXCEPTIONS = { need: 1, bed: 1, red: 1, shed: 1, sled: 1, seed: 1, speed: 1, feed: 1, weed: 1, bleed: 1, breed: 1, greed: 1, tired: 1, excited: 1, interested: 1, bored: 1, worried: 1, scared: 1, married: 1, pleased: 1, supposed: 1, used: 1, based: 1, related: 1, located: 1, concerned: 1, involved: 1, prepared: 1, closed: 1, open: 1, ready: 1, sacred: 1, naked: 1, wicked: 1, hundred: 1, kindred: 1 };

	var BE_FORMS = { am: 1, is: 1, are: 1, was: 1, were: 1, be: 1, been: 1, being: 1, "isn't": 1, "aren't": 1, "wasn't": 1, "weren't": 1, get: 1, gets: 1, got: 1, gotten: 1 };

	function words( text ) {
		return String( text ).match( WORD_RE ) || [];
	}

	function syllables( word ) {
		var w = String( word ).toLowerCase().replace( /[^a-z]/g, '' );
		if ( ! w ) {
			return 1;
		}
		if ( w.length <= 3 ) {
			return 1;
		}
		w = w.replace( /(?:[^laeiouy]es|[^laeiouy]ed|[^laeiouy]e)$/, '' ).replace( /^y/, '' );
		var m = w.match( /[aeiouy]{1,2}/g );
		return Math.max( 1, m ? m.length : 0 );
	}

	function sentences( text ) {
		var safe = String( text ).replace( ABBREVIATIONS, '$1<DOT>' );
		return safe
			.split( /(?<=[.!?])["'”’)\]]*\s+|\n+/u )
			.map( function ( s ) { return s.replace( /<DOT>/g, '.' ).trim(); } )
			.filter( function ( s ) { return s && words( s ).length > 0; } );
	}

	function escapeRegExp( s ) {
		return s.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	}

	function findPassive( sentence ) {
		var list = words( sentence );
		for ( var i = 0; i < list.length - 1; i++ ) {
			if ( ! BE_FORMS[ list[ i ].toLowerCase().replace( '’', "'" ) ] ) {
				continue;
			}
			// Allow one adverb between ("was quickly made").
			for ( var j = i + 1; j <= Math.min( i + 2, list.length - 1 ); j++ ) {
				var w = list[ j ].toLowerCase();
				var isParticiple = IRREGULAR_SET[ w ] || ( /ed$/.test( w ) && w.length > 3 && ! ED_EXCEPTIONS[ w ] );
				if ( isParticiple ) {
					return list.slice( i, j + 1 ).join( ' ' );
				}
				if ( ! /ly$/.test( w ) ) {
					break;
				}
			}
		}
		return null;
	}

	function gradeLabel( grade ) {
		if ( grade <= 6 ) { return 'Very easy'; }
		if ( grade <= 8 ) { return 'Plain'; }
		if ( grade <= 10 ) { return 'Fairly hard'; }
		if ( grade <= 12 ) { return 'Hard'; }
		return 'Very hard';
	}

	/**
	 * Analyze text segments.
	 *
	 * @param {Array<{id:string,text:string,kind:string}>} segments Text pieces (e.g. one per block).
	 * @param {Object} options targetGrade, maxSentenceWords, maxParagraphWords, wordyPhrases.
	 * @return {Object} metrics and issues.
	 */
	function analyze( segments, options ) {
		options = options || {};
		var maxSentence = options.maxSentenceWords || 20;
		var maxParagraph = options.maxParagraphWords || 120;
		var headingGap = options.headingGap || 300;
		var phrases = options.wordyPhrases || {};
		// Plain nouns after "a", "the", "your" and similar ("a request"), so only flagged as verbs.
		var nouns = ( options.swapRules && options.swapRules.nouns ) || [];
		// Words the site treats as plain (brand names, technical terms everyone knows).
		var simple = {};
		( options.simpleWords || [] ).forEach( function ( w ) { simple[ String( w ).toLowerCase() ] = true; } );

		// Longest phrases first so "in order to" wins over "order".
		var phraseKeys = Object.keys( phrases ).sort( function ( a, b ) { return b.length - a.length; } );
		var phraseRe = phraseKeys.length
			? new RegExp( '\\b(' + phraseKeys.map( escapeRegExp ).join( '|' ) + ')\\b', 'gi' )
			: null;

		var totals = { words: 0, sentences: 0, syllables: 0, complexWords: 0, characters: 0 };
		var issues = { longSentences: [], passive: [], wordy: [], longParagraphs: [], headings: [] };
		var wordsSinceHeading = 0;
		var headingFlagged = false;

		( segments || [] ).forEach( function ( seg ) {
			var text = String( seg.text || '' ).trim();
			if ( seg.kind === 'heading' ) {
				wordsSinceHeading = 0;
				headingFlagged = false;
			}
			if ( ! text ) {
				return;
			}

			var segWords = 0;
			sentences( text ).forEach( function ( s ) {
				var ws = words( s );
				var n = ws.length;
				segWords += n;
				totals.sentences++;
				totals.words += n;
				ws.forEach( function ( w ) {
					totals.characters += w.replace( /['’-]/g, '' ).length;
					var syl = simple[ w.toLowerCase() ] ? 1 : syllables( w );
					totals.syllables += syl;
					if ( syl >= 3 ) { totals.complexWords++; }
				} );

				if ( seg.kind === 'heading' ) {
					return;
				}
				if ( n > maxSentence ) {
					issues.longSentences.push( { id: seg.id, text: s, count: n } );
				}
				var passive = findPassive( s );
				if ( passive ) {
					issues.passive.push( { id: seg.id, text: s, match: passive } );
				}
			} );

			if ( phraseRe ) {
				var m;
				phraseRe.lastIndex = 0;
				while ( ( m = phraseRe.exec( text ) ) !== null ) {
					if ( simple[ m[ 0 ].toLowerCase() ] ) {
						continue;
					}
					if ( nouns.indexOf( m[ 0 ].toLowerCase() ) !== -1 && /(?:^|[^\w-])(?:an?|the|this|that|my|your|our|their|his|her|its|one|each|every|any|no)\s+$/i.test( text.slice( 0, m.index ) ) ) {
						continue;
					}
					issues.wordy.push( { id: seg.id, match: m[ 0 ], suggestion: phrases[ m[ 0 ].toLowerCase() ] || '', source: text, index: m.index } );
				}
			}

			if ( seg.kind === 'paragraph' && segWords > maxParagraph ) {
				issues.longParagraphs.push( { id: seg.id, text: text, count: segWords } );
			}

			if ( seg.kind !== 'heading' ) {
				wordsSinceHeading += segWords;
				if ( wordsSinceHeading > headingGap && ! headingFlagged ) {
					issues.headings.push( { id: seg.id, count: wordsSinceHeading } );
					headingFlagged = true;
				}
			}
		} );

		var grade = 0;
		var ease = 0;
		if ( totals.words && totals.sentences ) {
			var wps = totals.words / totals.sentences;
			var spw = totals.syllables / totals.words;
			grade = Math.max( 0, 0.39 * wps + 11.8 * spw - 15.59 );
			ease = Math.min( 100, Math.max( 0, 206.835 - 1.015 * wps - 84.6 * spw ) );
		}

		// Other common reading-level formulas (US school grades).
		var formulas = { fog: 0, smog: 0, coleman: 0, ari: 0 };
		if ( totals.words && totals.sentences ) {
			var w = totals.words;
			var st = totals.sentences;
			formulas.fog = 0.4 * ( w / st + 100 * totals.complexWords / w );
			formulas.smog = 1.043 * Math.sqrt( totals.complexWords * ( 30 / st ) ) + 3.1291;
			formulas.coleman = 0.0588 * ( 100 * totals.characters / w ) - 0.296 * ( 100 * st / w ) - 15.8;
			formulas.ari = 4.71 * ( totals.characters / w ) + 0.5 * ( w / st ) - 21.43;
			Object.keys( formulas ).forEach( function ( k ) {
				formulas[ k ] = Math.round( Math.max( 0, formulas[ k ] ) * 10 ) / 10;
			} );
		}

		return {
			words: totals.words,
			formulas: formulas,
			tooShort: totals.words < 100,
			sentences: totals.sentences,
			grade: Math.round( grade * 10 ) / 10,
			ease: Math.round( ease * 10 ) / 10,
			label: gradeLabel( grade ),
			avgSentenceWords: totals.sentences ? Math.round( ( totals.words / totals.sentences ) * 10 ) / 10 : 0,
			complexWordPct: totals.words ? Math.round( ( totals.complexWords / totals.words ) * 100 ) : 0,
			readingMinutes: totals.words ? Math.max( 1, Math.ceil( totals.words / 238 ) ) : 0,
			issues: issues
		};
	}

	var api = { analyze: analyze, sentences: sentences, words: words, syllables: syllables, findPassive: findPassive };

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = api;
	} else {
		root.PlainlyReadable = api;
	}
} )( typeof window !== 'undefined' ? window : this );
