/* Plainly Plugins – free colour contrast checker. Runs entirely in the browser. */
( function () {
	'use strict';

	var $ = function ( id ) { return document.getElementById( id ); };
	var fgText = $( 'fg-text' ), fgPick = $( 'fg-pick' ), bgText = $( 'bg-text' ), bgPick = $( 'bg-pick' );
	if ( ! fgText ) { return; }

	var CHECKS = [
		{ id: 'normal-aa', min: 4.5 },
		{ id: 'normal-aaa', min: 7 },
		{ id: 'large-aa', min: 3 },
		{ id: 'large-aaa', min: 4.5 },
		{ id: 'ui', min: 3 }
	];

	function parse( value ) {
		var v = String( value || '' ).trim().toLowerCase();
		var m = v.match( /^#?([0-9a-f]{3}|[0-9a-f]{6})$/ );
		if ( m ) {
			var h = m[ 1 ];
			if ( h.length === 3 ) { h = h[ 0 ] + h[ 0 ] + h[ 1 ] + h[ 1 ] + h[ 2 ] + h[ 2 ]; }
			return [ parseInt( h.slice( 0, 2 ), 16 ), parseInt( h.slice( 2, 4 ), 16 ), parseInt( h.slice( 4, 6 ), 16 ) ];
		}
		m = v.match( /^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})/ );
		if ( m ) {
			var rgb = [ +m[ 1 ], +m[ 2 ], +m[ 3 ] ];
			return rgb.every( function ( n ) { return n <= 255; } ) ? rgb : null;
		}
		return null;
	}

	function hex( rgb ) {
		return '#' + rgb.map( function ( n ) { return ( '0' + Math.round( n ).toString( 16 ) ).slice( -2 ); } ).join( '' );
	}

	function luminance( rgb ) {
		var c = rgb.map( function ( n ) {
			n = n / 255;
			return n <= 0.04045 ? n / 12.92 : Math.pow( ( n + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}

	function ratio( a, b ) {
		var l1 = luminance( a ), l2 = luminance( b );
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}

	function toHsl( rgb ) {
		var r = rgb[ 0 ] / 255, g = rgb[ 1 ] / 255, b = rgb[ 2 ] / 255;
		var max = Math.max( r, g, b ), min = Math.min( r, g, b ), h = 0, s = 0, l = ( max + min ) / 2;
		if ( max !== min ) {
			var d = max - min;
			s = l > 0.5 ? d / ( 2 - max - min ) : d / ( max + min );
			if ( max === r ) { h = ( g - b ) / d + ( g < b ? 6 : 0 ); } else if ( max === g ) { h = ( b - r ) / d + 2; } else { h = ( r - g ) / d + 4; }
			h /= 6;
		}
		return [ h, s, l ];
	}

	function fromHsl( hsl ) {
		var h = hsl[ 0 ], s = hsl[ 1 ], l = hsl[ 2 ];
		if ( s === 0 ) { return [ l * 255, l * 255, l * 255 ]; }
		function f( p, q, t ) {
			if ( t < 0 ) { t += 1; }
			if ( t > 1 ) { t -= 1; }
			if ( t < 1 / 6 ) { return p + ( q - p ) * 6 * t; }
			if ( t < 1 / 2 ) { return q; }
			if ( t < 2 / 3 ) { return p + ( q - p ) * ( 2 / 3 - t ) * 6; }
			return p;
		}
		var q = l < 0.5 ? l * ( 1 + s ) : l + s - l * s, p = 2 * l - q;
		return [ f( p, q, h + 1 / 3 ) * 255, f( p, q, h ) * 255, f( p, q, h - 1 / 3 ) * 255 ];
	}

	// Closest colour (same hue and saturation) that reaches the target against `other`.
	function nearestPassing( color, other, target ) {
		var hsl = toHsl( color ), best = null;
		[ 0, 1 ].forEach( function ( end ) {
			var lo = hsl[ 2 ], hi = end, found = null;
			var test = fromHsl( [ hsl[ 0 ], hsl[ 1 ], end ] ).map( Math.round );
			if ( ratio( test, other ) < target ) { return; }
			for ( var i = 0; i < 24; i++ ) {
				var mid = ( lo + hi ) / 2, c = fromHsl( [ hsl[ 0 ], hsl[ 1 ], mid ] ).map( Math.round );
				if ( ratio( c, other ) >= target ) { found = c; hi = mid; } else { lo = mid; }
			}
			found = found || test;
			var dist = Math.abs( toHsl( found )[ 2 ] - hsl[ 2 ] );
			if ( ! best || dist < best.dist ) { best = { rgb: found, dist: dist }; }
		} );
		return best ? best.rgb : null;
	}

	function fmt( r ) {
		var v = Math.floor( r * 100 ) / 100;
		return ( v % 1 === 0 ? v.toFixed( 0 ) : v.toFixed( 2 ).replace( /0$/, '' ) ) + ':1';
	}

	var announceTimer;
	function update( fromPicker ) {
		var fg = parse( fgText.value ), bg = parse( bgText.value );
		fgText.setAttribute( 'aria-invalid', fg ? 'false' : 'true' );
		bgText.setAttribute( 'aria-invalid', bg ? 'false' : 'true' );
		$( 'fg-error' ).hidden = !! fg;
		$( 'bg-error' ).hidden = !! bg;
		if ( ! fg || ! bg ) { return; }
		if ( ! fromPicker ) { fgPick.value = hex( fg ); bgPick.value = hex( bg ); }

		var r = ratio( fg, bg );
		var preview = $( 'preview' );
		preview.style.color = hex( fg );
		preview.style.backgroundColor = hex( bg );
		$( 'ratio' ).textContent = fmt( r );

		var passes = 0;
		CHECKS.forEach( function ( c ) {
			var ok = r >= c.min, cell = $( c.id );
			if ( ok ) { passes++; }
			cell.className = ok ? 'pass' : 'fail';
			cell.innerHTML = ok ? '<span aria-hidden="true">✓</span> Pass' : '<span aria-hidden="true">✗</span> Fail';
		} );

		var verdict;
		if ( r >= 7 ) { verdict = 'Great. This passes every text check, even the strictest (AAA).'; }
		else if ( r >= 4.5 ) { verdict = 'Good. This passes for all text at level AA, the level most laws point to.'; }
		else if ( r >= 3 ) { verdict = 'Only OK for large text, icons and borders. Normal-size text needs at least 4.5:1.'; }
		else { verdict = 'Too low. Many people will struggle to read this.'; }
		$( 'verdict' ).textContent = verdict;

		var fix = $( 'fix' );
		if ( r < 4.5 ) {
			var newFg = nearestPassing( fg, bg, 4.6 ), newBg = nearestPassing( bg, fg, 4.6 );
			fix.hidden = false;
			setFix( 'fix-fg', newFg, bg, 'fg' );
			setFix( 'fix-bg', newBg, fg, 'bg' );
		} else {
			fix.hidden = true;
		}

		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'fg', hex( fg ).slice( 1 ) );
			url.searchParams.set( 'bg', hex( bg ).slice( 1 ) );
			window.history.replaceState( null, '', url );
		} catch ( e ) {}

		clearTimeout( announceTimer );
		announceTimer = setTimeout( function () {
			$( 'status' ).textContent = 'Contrast ratio ' + fmt( r ).replace( ':', ' to ' ) + '. ' + verdict;
		}, 700 );
	}

	function setFix( id, rgb, other, which ) {
		var row = $( id );
		if ( ! rgb ) { row.hidden = true; return; }
		row.hidden = false;
		var h = hex( rgb );
		row.querySelector( '.swatch' ).style.backgroundColor = h;
		row.querySelector( '.fix-hex' ).textContent = h;
		row.querySelector( '.fix-ratio' ).textContent = fmt( ratio( rgb, other ) );
		row.querySelector( 'button' ).onclick = function () {
			( which === 'fg' ? fgText : bgText ).value = h;
			update();
			$( 'ratio' ).focus();
		};
	}

	fgText.addEventListener( 'input', function () { update(); } );
	bgText.addEventListener( 'input', function () { update(); } );
	fgPick.addEventListener( 'input', function () { fgText.value = fgPick.value; update( true ); } );
	bgPick.addEventListener( 'input', function () { bgText.value = bgPick.value; update( true ); } );
	$( 'swap' ).addEventListener( 'click', function () {
		var t = fgText.value; fgText.value = bgText.value; bgText.value = t; update();
	} );

	$( 'copy-link' ).addEventListener( 'click', function () {
		var fg = parse( fgText.value ), bg = parse( bgText.value ), note = $( 'copy-note' );
		if ( ! fg || ! bg ) { note.textContent = 'Fix the color code above first, then copy the link.'; return; }
		var link = window.location.origin + window.location.pathname + '?fg=' + hex( fg ).slice( 1 ) + '&bg=' + hex( bg ).slice( 1 );
		var showLink = function () { note.textContent = 'Copy this link: ' + link; };
		if ( ! navigator.clipboard ) { showLink(); return; }
		navigator.clipboard.writeText( link ).then( function () {
			note.textContent = 'Link copied. Anyone who opens it will see these two colors.';
		}, showLink );
	} );

	try {
		var params = new URLSearchParams( window.location.search );
		if ( parse( params.get( 'fg' ) ) ) { fgText.value = '#' + params.get( 'fg' ).replace( '#', '' ); }
		if ( parse( params.get( 'bg' ) ) ) { bgText.value = '#' + params.get( 'bg' ).replace( '#', '' ); }
	} catch ( e ) {}
	update();
} )();
