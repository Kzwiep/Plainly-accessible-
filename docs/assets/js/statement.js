/* Plainly Plugins – free accessibility statement maker. Runs in the browser; nothing is sent or saved. */
( function () {
	'use strict';

	var $ = function ( id ) { return document.getElementById( id ); };
	var form = $( 'st-form' );
	if ( ! form ) { return; }

	/* Each entry: the tick box label, then the line for "we", then the line for "I". */
	var DO = [
		[ 'We describe the pictures that matter (alt text)', 'We describe the pictures that matter, for people who can\'t see them.', 'I describe the pictures that matter, for people who can\'t see them.' ],
		[ 'We use clear headings to organize our pages', 'We use clear headings, so pages are easier to find your way around.', 'I use clear headings, so pages are easier to find your way around.' ],
		[ 'Our colors have good contrast', 'We choose colors with enough contrast to read comfortably.', 'I choose colors with enough contrast to read comfortably.' ],
		[ 'Our site works with a keyboard, without a mouse', 'We make sure the site can be used with a keyboard, without a mouse.', 'I make sure the site can be used with a keyboard, without a mouse.' ],
		[ 'Our forms have clear labels', 'We label our forms clearly, so people know what to type and where.', 'I label my forms clearly, so people know what to type and where.' ],
		[ 'Our videos have captions', 'We add captions to our videos.', 'I add captions to my videos.' ],
		[ 'We write in plain, simple language', 'We write in plain language that\'s easy to follow.', 'I write in plain language that\'s easy to follow.' ],
		[ 'We check new pages before or after we publish them', 'We check new pages for accessibility problems.', 'I check new pages for accessibility problems.' ]
	];
	var HOW = [
		[ 'With an automated checker, like a plugin or online tool', 'We ran an automated accessibility checker.', 'I ran an automated accessibility checker.' ],
		[ 'By using only the keyboard', 'We moved through the site using only a keyboard.', 'I moved through the site using only a keyboard.' ],
		[ 'With a screen reader', 'We listened to pages with a screen reader.', 'I listened to pages with a screen reader.' ],
		[ 'By zooming in, or using a phone', 'We checked that pages still work when they\'re zoomed in or viewed on a phone.', 'I checked that pages still work when they\'re zoomed in or viewed on a phone.' ],
		[ 'With help from people with disabilities', 'People with disabilities tried the site and told us what they found.', 'People with disabilities tried the site and told me what they found.' ],
		[ 'With an accessibility expert', 'An accessibility expert reviewed the site.', 'An accessibility expert reviewed the site.' ]
	];

	function boxes( id, list ) {
		list.forEach( function ( row, i ) {
			var label = document.createElement( 'label' );
			var input = document.createElement( 'input' );
			var span = document.createElement( 'span' );
			label.className = 'st-check';
			input.type = 'checkbox';
			input.value = i;
			span.textContent = row[ 0 ];
			label.appendChild( input );
			label.appendChild( document.createTextNode( ' ' ) );
			label.appendChild( span );
			$( id ).appendChild( label );
		} );
	}
	boxes( 'st-do', DO );
	boxes( 'st-how', HOW );

	function esc( s ) {
		return String( s ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}
	function val( id ) { return $( id ).value.replace( /\s+/g, ' ' ).trim(); }
	function picked( name ) { return form.querySelector( 'input[name="' + name + '"]:checked' ).value; }
	function ticked( id, list, me ) {
		return Array.prototype.map.call( $( id ).querySelectorAll( 'input:checked' ), function ( i ) { return list[ i.value ][ me ? 2 : 1 ]; } );
	}
	function today() {
		return new Date().toLocaleDateString( document.documentElement.lang || 'en', { day: 'numeric', month: 'long', year: 'numeric' } );
	}
	function webAddress( s ) {
		var u;
		if ( ! s ) { return null; }
		try { u = new URL( /^[a-z][a-z0-9+.-]*:/i.test( s ) ? s : 'https://' + s ); } catch ( e ) { return null; }
		return ( u.protocol === 'http:' || u.protocol === 'https:' ) && u.hostname.indexOf( '.' ) > 0 ? u : null;
	}

	/* The statement as a list of blocks: [ tag, html ] or [ 'ul', [ html, … ] ]. */
	function build() {
		var me = picked( 'st-voice' ) === 'i';
		var We = me ? 'I' : 'We', we = me ? 'I' : 'we', our = me ? 'my' : 'our', us = me ? 'me' : 'us', Were = me ? 'I\'m' : 'We\'re', weve = me ? 'I\'ve' : 'we\'ve', Weve = me ? 'I\'ve' : 'We\'ve';
		var name = esc( val( 'st-name' ) ), url = webAddress( val( 'st-url' ) );
		var email = val( 'st-email' ), phone = val( 'st-phone' ), reply = $( 'st-reply' ).value, goal = $( 'st-goal' ).value, stage = picked( 'st-stage' );
		var does = ticked( 'st-do', DO, me ), how = ticked( 'st-how', HOW, me ), when = val( 'st-when' );
		var known = $( 'st-known' ).value.split( /\n/ ).map( function ( l ) { return l.replace( /^\s*[-*•]\s*/, '' ).replace( /\s+/g, ' ' ).trim(); } ).filter( Boolean );
		var b = [];

		var site = url ? '<a href="' + esc( url.href ) + '">' + esc( ( url.host + url.pathname ).replace( /\/$/, '' ) ) + '</a>' : '';
		b.push( [ 'p', me
			? 'This is the accessibility statement for ' + name + ( site ? ' (' + site + ')' : '' ) + '. I want everyone to be able to use this website, including people with disabilities.'
			: 'At ' + name + ', we want everyone to be able to use our website' + ( site ? ', ' + site : '' ) + ', including people with disabilities.' ] );
		b.push( [ 'p', 'If something here doesn\'t work for you, please tell ' + us + '. ' + We + '\'d like to help.' ] );
		b.push( [ 'p', '<em>Last updated: ' + esc( today() ) + '</em>' ] );

		b.push( [ 'h2', 'Tell ' + us + ' about a problem' ] );
		b.push( [ 'p', 'You can reach ' + us + ' here:' ] );
		var c = [ 'Email: <a href="mailto:' + esc( encodeURI( email ).replace( /\?/g, '%3F' ) ) + '">' + esc( email ) + '</a>' ];
		if ( phone ) { c.push( 'Phone: ' + esc( phone ) ); }
		b.push( [ 'ul', c ] );
		if ( reply ) { b.push( [ 'p', We + ' usually reply ' + reply + '.' ] ); }
		b.push( [ 'p', 'It helps to tell ' + us + ' which page you were on and what went wrong. If you need something from this website in another format, just ask.' ] );

		b.push( [ 'h2', 'What ' + we + ( me ? '\'m' : '\'re' ) + ' aiming for' ] );
		b.push( [ 'p', goal
			? Were + ' working toward the <a href="https://www.w3.org/WAI/standards-guidelines/wcag/">Web Content Accessibility Guidelines (WCAG)</a> ' + goal + ', Level AA. That\'s a widely used standard for making websites work for people with disabilities.'
			: Were + ' using the <a href="https://www.w3.org/WAI/standards-guidelines/wcag/">Web Content Accessibility Guidelines (WCAG)</a> to guide ' + our + ' work. They\'re a widely used standard for making websites work for people with disabilities.' ] );
		b.push( [ 'p', {
			start: Weve + ' just started this work, so you may still run into some problems.',
			some: Weve + ' fixed some problems, and there\'s more to do.',
			none: Weve + ' fixed the problems ' + weve + ' found so far. There may be others ' + we + ' haven\'t found yet, so please tell ' + us + ' if you spot one.'
		}[ stage ] ] );

		if ( does.length ) {
			b.push( [ 'h2', 'What ' + we + ' do' ] );
			b.push( [ 'ul', does.map( esc ) ] );
		}
		if ( how.length || when ) {
			b.push( [ 'h2', 'How ' + we + ' check' ] );
			if ( when ) { b.push( [ 'p', We + ' last checked this website: ' + esc( when ) + '.' ] ); }
			if ( how.length ) { b.push( [ 'ul', how.map( esc ) ] ); }
		}
		if ( known.length || $( 'st-third' ).checked ) {
			b.push( [ 'h2', 'What still needs work' ] );
			if ( known.length ) {
				b.push( [ 'p', 'Here\'s what ' + we + ' know about:' ] );
				b.push( [ 'ul', known.map( esc ) ] );
			}
			if ( $( 'st-third' ).checked ) { b.push( [ 'p', 'Some parts of this website come from other companies, and ' + we + ' can\'t always control how they work. If you get stuck on one, tell ' + us + ' and ' + we + '\'ll do ' + our + ' best to help you another way.' ] ); }
		}
		if ( $( 'st-credit' ).checked ) { b.push( [ 'p', '<small>Made with the free <a href="https://plainlyplugins.com/tools/accessibility-statement-generator/" rel="nofollow">accessibility statement maker</a> from Plainly Plugins.</small>' ] ); }
		return b;
	}

	function html( blocks, h2 ) {
		return blocks.map( function ( x ) {
			if ( x[ 0 ] === 'ul' ) { return '<ul>\n' + x[ 1 ].map( function ( li ) { return '  <li>' + li + '</li>'; } ).join( '\n' ) + '\n</ul>'; }
			var tag = x[ 0 ] === 'h2' ? h2 : x[ 0 ];
			return '<' + tag + '>' + x[ 1 ] + '</' + tag + '>';
		} ).join( '\n' );
	}
	function plain( blocks ) {
		var d = document.createElement( 'div' );
		function t( s ) { d.innerHTML = s; return d.textContent; }
		return blocks.map( function ( x ) { return x[ 0 ] === 'ul' ? x[ 1 ].map( function ( li ) { return '- ' + t( li ); } ).join( '\n' ) : t( x[ 1 ] ); } ).join( '\n\n' );
	}

	function mark( id, bad ) {
		$( id + '-error' ).hidden = ! bad;
		if ( bad ) { $( id ).setAttribute( 'aria-invalid', 'true' ); } else { $( id ).removeAttribute( 'aria-invalid' ); }
		return bad;
	}
	function problems() {
		var n = mark( 'st-name', ! val( 'st-name' ) );
		var e = mark( 'st-email', ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( val( 'st-email' ) ) );
		return n ? 'st-name' : e ? 'st-email' : '';
	}

	var made = false, blocks = [];
	function draw() {
		blocks = build();
		$( 'st-preview' ).innerHTML = html( blocks, 'h3' );
		$( 'st-copied' ).textContent = '';
	}
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var bad = problems();
		if ( bad ) {
			$( 'st-status' ).textContent = 'One more thing is needed before we can make your statement.';
			$( bad ).focus();
			return;
		}
		$( 'st-status' ).textContent = '';
		draw();
		made = true;
		$( 'st-result' ).hidden = false;
		$( 'st-result-title' ).focus();
		$( 'st-result' ).scrollIntoView();
	} );
	form.addEventListener( 'input', function () {
		if ( made && val( 'st-name' ) && val( 'st-email' ) ) { draw(); }
	} );

	/* Copying, with an older method for browsers that block the newer one. */
	function oldCopy( rich, text ) {
		var ok = false;
		function set( e ) {
			e.preventDefault();
			e.clipboardData.setData( 'text/plain', text );
			if ( rich ) { e.clipboardData.setData( 'text/html', rich ); }
			ok = true;
		}
		document.addEventListener( 'copy', set );
		try { document.execCommand( 'copy' ); } catch ( e ) { ok = false; }
		document.removeEventListener( 'copy', set );
		return ok;
	}
	function copy( rich, text, done ) {
		function say( ok ) { $( 'st-copied' ).textContent = ok ? done : 'Your browser didn\'t let us copy. Please select the statement and copy it yourself.'; }
		var job = null;
		try {
			if ( rich && window.ClipboardItem && navigator.clipboard && navigator.clipboard.write ) {
				job = navigator.clipboard.write( [ new ClipboardItem( { 'text/html': new Blob( [ rich ], { type: 'text/html' } ), 'text/plain': new Blob( [ text ], { type: 'text/plain' } ) } ) ] );
			} else if ( ! rich && navigator.clipboard && navigator.clipboard.writeText ) {
				job = navigator.clipboard.writeText( text );
			}
		} catch ( e ) { job = null; }
		if ( job ) { job.then( function () { say( true ); }, function () { say( oldCopy( rich, text ) ); } ); } else { say( oldCopy( rich, text ) ); }
	}
	$( 'st-copy' ).addEventListener( 'click', function () { copy( html( blocks, 'h2' ), plain( blocks ), 'Copied! Now paste it into a new page on your website.' ); } );
	$( 'st-html' ).addEventListener( 'click', function () { copy( '', html( blocks, 'h2' ), 'HTML copied! Paste it where your website asks for code.' ); } );
	$( 'st-save' ).addEventListener( 'click', function () {
		var page = '<!DOCTYPE html>\n<html lang="en">\n<head>\n<meta charset="utf-8">\n<meta name="viewport" content="width=device-width, initial-scale=1">\n<title>Accessibility statement</title>\n</head>\n<body>\n<h1>Accessibility statement</h1>\n' + html( blocks, 'h2' ) + '\n</body>\n</html>\n';
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( new Blob( [ page ], { type: 'text/html' } ) );
		a.download = 'accessibility-statement.html';
		document.body.appendChild( a );
		a.click();
		a.remove();
		setTimeout( function () { URL.revokeObjectURL( a.href ); }, 5000 );
		$( 'st-copied' ).textContent = 'Downloaded as accessibility-statement.html.';
	} );
} )();
