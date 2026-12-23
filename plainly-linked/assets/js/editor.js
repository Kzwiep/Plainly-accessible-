/* Plainly Linked: jumps to the block that holds the link you came to fix. */
( function () {
	'use strict';

	var spot = window.plainlyLinkedSpot;
	var tries = 0;
	var nth = parseInt( spot.nth, 10 );

	function addresses( block ) {
		// The block's own HTML, without the blocks inside it.
		var out = [];
		var holder = document.implementation.createHTMLDocument( '' ).createElement( 'div' );
		try {
			holder.innerHTML = wp.blocks.getSaveContent( block.name, block.attributes, [] );
		} catch ( error ) {
			return out;
		}
		if ( ! holder.innerHTML && block.originalContent ) {
			holder.innerHTML = block.originalContent;
		}
		holder.querySelectorAll( 'image' === spot.kind ? 'img[src]' : 'a[href]' ).forEach( function ( tag ) {
			out.push( tag.getAttribute( 'image' === spot.kind ? 'src' : 'href' ) );
		} );
		if ( ! out.length && 'link' === spot.kind && block.attributes.url ) {
			out.push( block.attributes.url );
		}
		return out;
	}

	function find( blocks, seen ) {
		for ( var i = 0; i < blocks.length; i++ ) {
			var here = addresses( blocks[ i ] );
			for ( var j = 0; j < here.length; j++ ) {
				if ( here[ j ] === spot.raw && seen.n++ === nth ) {
					return blocks[ i ].clientId;
				}
			}
			var inside = find( blocks[ i ].innerBlocks || [], seen );
			if ( inside ) {
				return inside;
			}
		}
		return null;
	}

	function jump() {
		var blocks = wp.data.select( 'core/block-editor' ).getBlocks();
		if ( ! blocks.length && tries++ < 40 ) {
			setTimeout( jump, 250 );
			return;
		}
		var id = find( blocks, { n: 0 } );
		if ( id ) {
			wp.data.dispatch( 'core/block-editor' ).selectBlock( id );
			wp.data.dispatch( 'core/notices' ).createInfoNotice(
				'image' === spot.kind
					? wp.i18n.__( 'The missing picture is in the selected block.', 'plainly-linked' )
					: wp.i18n.__( 'The link to fix is in the selected block.', 'plainly-linked' ),
				{ id: 'plainly-linked', type: 'snackbar' }
			);
		}
	}

	wp.domReady( function () {
		setTimeout( jump, 500 );
	} );
}() );
