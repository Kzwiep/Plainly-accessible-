/**
 * Plainly Accessible: runs only inside the frame a page is checked in.
 * Moves the "which block is this" comments onto the elements they cover,
 * before blocks that redraw themselves can drop them.
 */
( function () {
	'use strict';

	var walker = document.createTreeWalker( document.body, 1 | 128 );
	var open = [];
	var used = [];
	var seen = new Map();

	while ( walker.nextNode() ) {
		var node = walker.currentNode;
		if ( node.nodeType === 8 ) {
			if ( node.data.indexOf( 'plainly-a11y ' ) === 0 ) {
				open.push( node.data.slice( 13 ) );
				used.push( node );
			} else if ( node.data === '/plainly-a11y' ) {
				open.pop();
				used.push( node );
			}
			continue;
		}
		var mark = open[ open.length - 1 ];
		seen.set( node, mark );
		if ( mark && seen.get( node.parentElement ) !== mark ) {
			node.setAttribute( 'data-plainly-a11y-block', mark );
		}
	}
	used.forEach( function ( comment ) {
		comment.remove();
	} );
}() );
