/**
 * Plainly Readable – colour highlights in the editor.
 *
 * Marks long sentences, wordy phrases and passive voice right in the text. It
 * uses the browser's CSS Custom Highlight feature, which paints over the text
 * without adding anything to it, so highlights can never end up in the post.
 */
( function ( root ) {
	'use strict';

	var PR = root.PlainlyReadable = root.PlainlyReadable || {};

	// Later names are painted on top of earlier ones.
	var KINDS = [ 'long', 'passive', 'extra', 'wordy' ];
	var PREFIX = 'plainly-readable-';
	var STYLE_ID = 'plainly-readable-highlights';
	var CSS_RULES =
		'::highlight(plainly-readable-long){background-color:#ffefad;color:#1e1e1e}' +
		'::highlight(plainly-readable-passive){background-color:#c9efd6;color:#1e1e1e;text-decoration:underline dotted #0b6b3a 2px}' +
		'::highlight(plainly-readable-extra){background-color:#efd9ff;color:#1e1e1e;text-decoration:underline dashed #7a2bb3 2px}' +
		'::highlight(plainly-readable-wordy){background-color:#cfe0ff;color:#1e1e1e;text-decoration:underline solid #1d4ed8 2px}';

	/**
	 * The window the post is drawn in: an iframe in most setups.
	 */
	function canvas() {
		var frame = root.document.querySelector( 'iframe[name="editor-canvas"]' );
		try {
			if ( frame && frame.contentWindow && frame.contentDocument ) {
				return frame.contentWindow;
			}
		} catch ( e ) {
			return null;
		}
		return root;
	}

	function supported( win ) {
		win = win || root;
		return !! ( win.CSS && win.CSS.highlights && win.Highlight );
	}

	function addStyles( doc ) {
		if ( doc.getElementById( STYLE_ID ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = STYLE_ID;
		style.textContent = CSS_RULES;
		( doc.head || doc.documentElement ).appendChild( style );
	}

	/**
	 * A block's own text, with a note of where each character sits on the page.
	 * Blocks nested inside it are left out.
	 */
	function readBlock( doc, id ) {
		var block = doc.querySelector( '[data-block="' + id + '"]' );
		if ( ! block ) {
			return null;
		}
		var out = { text: '', nodes: [], offsets: [] };
		( function walk( node ) {
			if ( node.nodeType === 3 ) {
				var data = node.data;
				for ( var i = 0; i < data.length; i++ ) {
					var c = data.charAt( i );
					if ( c === '\uFEFF' ) {
						continue; // Added by the editor, not part of the post.
					}
					out.text += c === '\u00A0' ? ' ' : c;
					out.nodes.push( node );
					out.offsets.push( i );
				}
				return;
			}
			if ( node.nodeType !== 1 || ( node !== block && node.hasAttribute( 'data-block' ) ) ) {
				return;
			}
			if ( node.nodeName === 'BR' ) {
				out.text += '\n';
				out.nodes.push( null );
				out.offsets.push( 0 );
				return;
			}
			for ( var child = node.firstChild; child; child = child.nextSibling ) {
				walk( child );
			}
		}( block ) );
		return out;
	}

	function toRange( doc, map, start, end ) {
		while ( start < end && ! map.nodes[ start ] ) { start++; }
		while ( end > start && ! map.nodes[ end - 1 ] ) { end--; }
		if ( start >= end || start < 0 || end > map.text.length ) {
			return null;
		}
		var range = doc.createRange();
		range.setStart( map.nodes[ start ], map.offsets[ start ] );
		range.setEnd( map.nodes[ end - 1 ], map.offsets[ end - 1 ] + 1 );
		return range;
	}

	function clean( text ) {
		return String( text ).replace( /\uFEFF/g, '' ).replace( /\u00A0/g, ' ' );
	}

	/**
	 * Find words that follow each other, whatever punctuation is between them.
	 */
	function findWords( text, phrase, from, to ) {
		var pattern = clean( phrase ).split( ' ' ).map( function ( w ) {
			return w.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
		} ).join( '[^\\p{L}\\p{N}]+' );
		var m = new RegExp( '(?<![\\p{L}\\p{N}])' + pattern + '(?![\\p{L}\\p{N}])', 'u' ).exec( text.slice( from, to ) );
		return m ? [ from + m.index, from + m.index + m[ 0 ].length ] : null;
	}

	/**
	 * Paint the highlights.
	 *
	 * @param {Array<{id:string,kind:string,text:?string,match:?string,index:?number}>} items
	 *        kind is long, passive, extra or wordy. text is the whole sentence.
	 * @return {number} How many were painted.
	 */
	function paint( items ) {
		var win = canvas();
		if ( ! win || ! supported( win ) ) {
			return 0;
		}
		var doc = win.document;
		var maps = {};
		var used = {};
		var ranges = { long: [], passive: [], extra: [], wordy: [] };
		var total = 0;

		items.forEach( function ( item ) {
			if ( maps[ item.id ] === undefined ) {
				maps[ item.id ] = readBlock( doc, item.id );
			}
			var map = maps[ item.id ];
			if ( ! map || ! ranges[ item.kind ] ) {
				return;
			}
			var span = null;
			if ( item.text ) {
				var sentence = clean( item.text );
				// The same sentence can appear twice, so carry on from the last one.
				var key = item.id + item.kind + sentence;
				var at = map.text.indexOf( sentence, used[ key ] || 0 );
				if ( at === -1 ) {
					return;
				}
				used[ key ] = at + sentence.length;
				span = [ at, at + sentence.length ];
				if ( item.match ) {
					span = findWords( map.text, item.match, at, at + sentence.length );
				}
			} else if ( item.match ) {
				var match = clean( item.match );
				if ( item.index !== undefined && map.text.substr( item.index, match.length ) === match ) {
					span = [ item.index, item.index + match.length ];
				} else {
					var matchKey = item.id + item.kind + match;
					span = findWords( map.text, match, used[ matchKey ] || 0, map.text.length );
					if ( span ) {
						used[ matchKey ] = span[ 1 ];
					}
				}
			}
			var range = span && toRange( doc, map, span[ 0 ], span[ 1 ] );
			if ( range ) {
				ranges[ item.kind ].push( range );
				total++;
			}
		} );

		addStyles( doc );
		KINDS.forEach( function ( kind, i ) {
			if ( ! ranges[ kind ].length ) {
				win.CSS.highlights.delete( PREFIX + kind );
				return;
			}
			var highlight = new win.Highlight();
			ranges[ kind ].forEach( function ( r ) { highlight.add( r ); } );
			highlight.priority = i + 1;
			win.CSS.highlights.set( PREFIX + kind, highlight );
		} );
		return total;
	}

	function clear() {
		var win = canvas();
		if ( win && supported( win ) ) {
			KINDS.forEach( function ( kind ) { win.CSS.highlights.delete( PREFIX + kind ); } );
		}
	}

	PR.highlights = { supported: supported, paint: paint, clear: clear, canvas: canvas };
}( window ) );
