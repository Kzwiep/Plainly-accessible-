/**
 * Plainly Readable – one-click word swaps.
 *
 * plan() works out how to swap a phrase without breaking the sentence, or
 * returns null when a person should make the change by hand. It has no
 * WordPress dependencies.
 */
( function ( root ) {
	'use strict';

	// "a request", "your purchase": the word is a noun here, so a verb swap would be wrong.
	var DETERMINERS = /^(?:a|an|the|this|that|these|those|my|your|our|their|his|her|its|one|each|every)$/i;
	// Words that come right before a verb: "to request", "you must purchase".
	var VERB_CUES = /^(?:to|i|you|we|they|who|please|must|can|could|should|would|will|may|might|shall|do|don['’]t|not|never|cannot|can['’]t|then|also)$/i;

	function has( list, word ) {
		return ( list || [] ).indexOf( word ) !== -1;
	}

	function isCut( suggestion ) {
		return /^\(cut this/i.test( suggestion );
	}

	function capitalize( s ) {
		return s.charAt( 0 ).toUpperCase() + s.slice( 1 );
	}

	function matchCase( original, replacement ) {
		if ( original.length > 3 && original === original.toUpperCase() && original !== original.toLowerCase() ) {
			return replacement.toUpperCase();
		}
		var first = original.charAt( 0 );
		return first !== first.toLowerCase() ? capitalize( replacement ) : replacement;
	}

	function needsAn( word ) {
		if ( /^(?:hour|honest|heir|honor|honour)/i.test( word ) ) { return true; }
		return /^[aeiou]/i.test( word ) && ! /^(?:use|usual|uni|eu|one\b)/i.test( word );
	}

	/**
	 * Work out the edits for one swap.
	 *
	 * @param {string} text       The block's text.
	 * @param {number} index      Where the phrase starts.
	 * @param {string} match      The phrase as written.
	 * @param {string} suggestion The plainer word.
	 * @param {Object} rules      Lists of lowercase phrases: review, verbs, sentenceStart, noDeterminer, noArticle.
	 * @return {?Array<{start:number,end:number,insert:string}>} Edits, last one first, or null.
	 */
	function plan( text, index, match, suggestion, rules ) {
		rules = rules || {};
		var key = String( match ).toLowerCase();
		if ( ! suggestion || has( rules.review, key ) || text.substr( index, match.length ) !== match ) {
			return null;
		}
		var end = index + match.length;
		var before = text.slice( 0, index );
		var after = text.slice( end );

		// Part of a longer word, such as "pre-purchase" or "individuals’".
		if ( /[-\w]$/.test( before ) || /^(?:[-\w]|['’])/.test( after ) ) {
			return null;
		}

		var prev = ( before.match( /([\p{L}\p{N}'’]+)\s+$/u ) || [] )[ 1 ] || '';
		var next = ( after.match( /^\s+([\p{L}\p{N}'’]+)/u ) || [] )[ 1 ] || '';
		var atStart = /(?:^|[.!?:]["'”’)\]]*\s|\n)\s*$/.test( before );

		if ( has( rules.verbs, key ) && ( ( ! atStart && ! VERB_CUES.test( prev ) ) || /^that$/i.test( next ) ) ) {
			return null;
		}
		if ( has( rules.noDeterminer, key ) && DETERMINERS.test( prev ) ) {
			return null;
		}
		if ( has( rules.noArticle, key ) && /^an?$/i.test( prev ) ) {
			return null;
		}
		if ( has( rules.sentenceStart, key ) && ! atStart ) {
			return null;
		}

		if ( isCut( suggestion ) ) {
			var trailing = /^\s*(?:[.,;:!?)]|$)/.test( after );
			if ( trailing && ! atStart ) {
				// "10 and 20, respectively." becomes "10 and 20."
				var lead = before.match( /,?\s*$/ )[ 0 ].length;
				return [ { start: index - lead, end: end, insert: '' } ];
			}
			var gap = after.match( /^,?\s*/ )[ 0 ].length;
			var edits = [];
			var nextChar = text.charAt( end + gap );
			if ( ! nextChar ) {
				return null;
			}
			if ( atStart && nextChar !== nextChar.toUpperCase() ) {
				edits.push( { start: end + gap, end: end + gap + 1, insert: nextChar.toUpperCase() } );
			}
			edits.push( { start: index, end: end + gap, insert: '' } );
			return edits;
		}

		var insert = matchCase( match, suggestion );
		var out = [];
		// "Therefore, we" becomes "So we".
		if ( atStart && /^(?:so|but)$/i.test( suggestion ) && /^,/.test( after ) ) {
			out.push( { start: end, end: end + 1, insert: '' } );
		}
		out.push( { start: index, end: end, insert: insert } );

		// "an approximate" and "a rough" need the right article.
		if ( /^an?$/i.test( prev ) ) {
			var an = needsAn( insert );
			if ( an !== ( prev.length === 2 ) ) {
				var at = before.search( /[\p{L}\p{N}'’]+\s+$/u );
				out.push( { start: at, end: at + prev.length, insert: an ? prev.charAt( 0 ) + 'n' : prev.charAt( 0 ) } );
			}
		}
		return out;
	}

	/**
	 * Find the phrase nearest to where it was when the text was checked.
	 *
	 * @param {string} text  Current text.
	 * @param {string} match Phrase.
	 * @param {number} index Expected position.
	 * @return {number} Position, or -1.
	 */
	function locate( text, match, index ) {
		var best = -1;
		var at = text.indexOf( match );
		while ( at !== -1 ) {
			var whole = ! /[-\w]/.test( text.charAt( at - 1 ) ) && ! /[-\w]/.test( text.charAt( at + match.length ) );
			if ( whole && ( best === -1 || Math.abs( at - index ) < Math.abs( best - index ) ) ) {
				best = at;
			}
			at = text.indexOf( match, at + 1 );
		}
		return best;
	}

	/**
	 * Apply edits to plain text (used in tests).
	 *
	 * @param {string} text  Text.
	 * @param {Array}  edits Edits from plan().
	 * @return {string} New text.
	 */
	function applyToText( text, edits ) {
		edits.forEach( function ( e ) {
			text = text.slice( 0, e.start ) + e.insert + text.slice( e.end );
		} );
		return text;
	}

	var api = { plan: plan, locate: locate, applyToText: applyToText, isCut: isCut };

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = api;
	} else if ( root.PlainlyReadable ) {
		root.PlainlyReadable.swaps = api;
	}
} )( typeof window !== 'undefined' ? window : this );
