/**
 * Plainly Accessible: open the editor at the block a problem is in.
 */
( function ( wp ) {
	'use strict';

	var config = window.plainlyA11yJump;
	if ( ! config || ! wp || ! wp.data ) {
		return;
	}

	var GIVE_UP_MS = 20000;
	var started = Date.now();
	var finished = false;

	function blocksIn( id ) {
		return wp.data.select( 'core/block-editor' ).getBlocks( id );
	}

	// When the editor shows the page inside its template, the page's own
	// blocks sit inside the template's "Content" block.
	function contentBlock( blocks ) {
		for ( var i = 0; i < blocks.length; i++ ) {
			if ( blocks[ i ].name === 'core/post-content' ) {
				return blocks[ i ].clientId;
			}
			var inside = contentBlock( blocks[ i ].innerBlocks || [] );
			if ( inside ) {
				return inside;
			}
		}
		return '';
	}

	function find() {
		var root = contentBlock( blocksIn() );
		var level = root ? blocksIn( root ) : blocksIn();
		var block = null;
		config.path.split( '.' ).every( function ( n ) {
			block = level[ Number( n ) ] || null;
			level = block ? block.innerBlocks || [] : [];
			return !! block;
		} );
		if ( ! block || ( block.name !== config.name && block.name !== 'core/missing' ) ) {
			return null;
		}
		return block;
	}

	function notice( kind, text, options ) {
		wp.data.dispatch( 'core/notices' ).createNotice( kind, text, options );
	}

	function openBlockSettings() {
		try {
			wp.data.dispatch( 'core/interface' ).enableComplementaryArea( 'core', 'edit-post/block' );
		} catch ( error ) {
			// The block is still selected; only the side panel stays as it was.
		}
	}

	// The page is drawn in a frame in newer WordPress versions.
	function show( id, tries ) {
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		var doc = frame && frame.contentDocument ? frame.contentDocument : document;
		var node = doc.querySelector( '[data-block="' + id + '"]' );
		if ( node ) {
			node.scrollIntoView( { block: 'center' } );
		} else if ( tries > 0 ) {
			window.setTimeout( function () {
				show( id, tries - 1 );
			}, 200 );
		}
	}

	// Reloading the editor should not jump again.
	function cleanAddress() {
		try {
			var url = new URL( window.location.href );
			config.args.forEach( function ( arg ) {
				url.searchParams.delete( arg );
			} );
			window.history.replaceState( window.history.state, '', url.toString() );
		} catch ( error ) {
			// Only the address looks longer.
		}
	}

	function finish( block ) {
		if ( finished ) {
			return;
		}
		finished = true;
		window.clearInterval( timer );
		cleanAddress();
		if ( ! block ) {
			notice( 'warning', config.strings.missing, { id: 'plainly-a11y-jump', isDismissible: true } );
			return;
		}
		wp.data.dispatch( 'core/block-editor' ).selectBlock( block.clientId );
		openBlockSettings();
		show( block.clientId, 25 );
		notice( 'info', config.strings.found, { id: 'plainly-a11y-jump', type: 'snackbar' } );
	}

	function ready() {
		var editor = wp.data.select( 'core/editor' );
		return editor && editor.getCurrentPostId && editor.getCurrentPostId() && blocksIn().length > 0;
	}

	var settled = 0;
	var timer = window.setInterval( function () {
		var late = Date.now() - started > GIVE_UP_MS;
		if ( ! ready() ) {
			if ( late ) {
				finish( null );
			}
			return;
		}
		var block = find();
		// Give the editor a moment to finish arranging its blocks before giving up.
		settled++;
		if ( block || settled > 12 || late ) {
			finish( block );
		}
	}, 250 );
}( window.wp ) );
