/* Tables in guides: when one is wider than the screen, let people scroll it with the keyboard too. */
( function () {
	document.querySelectorAll( '.article table' ).forEach( function ( table, i ) {
		if ( table.closest( '.table-scroll' ) ) {
			return;
		}
		var box = document.createElement( 'div' );
		var heading = null;
		var el = table;
		while ( ( el = el.previousElementSibling ) && ! heading ) {
			if ( /^H[1-6]$/.test( el.tagName ) ) {
				heading = el;
			}
		}
		box.className = 'table-scroll';
		table.parentNode.insertBefore( box, table );
		box.appendChild( table );
		function check() {
			if ( box.scrollWidth > box.clientWidth + 1 ) {
				box.tabIndex = 0;
				box.setAttribute( 'role', 'region' );
				box.setAttribute( 'aria-label', ( heading ? heading.textContent.trim() + ', table' : 'Table ' + ( i + 1 ) ) );
			} else {
				box.removeAttribute( 'tabindex' );
				box.removeAttribute( 'role' );
				box.removeAttribute( 'aria-label' );
			}
		}
		check();
		window.addEventListener( 'resize', check );
	} );
}() );
