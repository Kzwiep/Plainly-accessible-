/* Plainly Plugins – free reading level checker. Uses the Plainly Readable analyzer; runs in the browser. */
( function () {
	'use strict';

	var $ = function ( id ) { return document.getElementById( id ); };
	var input = $( 'rl-text' );
	if ( ! input || ! window.PlainlyReadable ) { return; }

	var PHRASES = {
		'utilize': 'use', 'utilise': 'use', 'utilization': 'use', 'commence': 'start', 'terminate': 'end', 'facilitate': 'help',
		'endeavor': 'try', 'endeavour': 'try', 'ascertain': 'find out', 'approximately': 'about', 'subsequently': 'later',
		'prior to': 'before', 'in order to': 'to', 'in the event that': 'if', 'due to the fact that': 'because',
		'owing to the fact that': 'because', 'in light of the fact that': 'because', 'despite the fact that': 'although',
		'at this point in time': 'now', 'at the present time': 'now', 'in the near future': 'soon', 'a large number of': 'many',
		'a majority of': 'most', 'a number of': 'some', 'with regard to': 'about', 'with respect to': 'about',
		'in regard to': 'about', 'in reference to': 'about', 'in relation to': 'about', 'for the purpose of': 'for',
		'in accordance with': 'under', 'in addition to': 'and', 'in excess of': 'more than', 'is able to': 'can',
		'are able to': 'can', 'has the ability to': 'can', 'have the ability to': 'can', 'make a decision': 'decide',
		'take into consideration': 'consider', 'give consideration to': 'consider', 'provide assistance': 'help',
		'demonstrate': 'show', 'implement': 'carry out', 'additional': 'more', 'numerous': 'many', 'sufficient': 'enough',
		'purchase': 'buy', 'obtain': 'get', 'request': 'ask for', 'require': 'need', 'regarding': 'about',
		'nevertheless': 'but', 'notwithstanding': 'despite', 'therefore': 'so', 'whereas': 'while', 'individuals': 'people',
		'remuneration': 'pay', 'inform': 'tell', 'indicate': 'show', 'modify': 'change', 'optimal': 'best', 'objective': 'aim',
		'it is important to note that': '(cut this phrase)', 'it should be noted that': '(cut this phrase)',
		'needless to say': '(cut this phrase)', 'each and every': 'each', 'first and foremost': 'first'
	};

	var SAMPLE = 'In order to facilitate a smoother onboarding experience for all individuals who purchase a membership, ' +
		'it is important to note that a number of additional documents are required to be submitted prior to the commencement of services. ' +
		'Applications that are received after the deadline will be reviewed at a later date, and individuals should be aware that ' +
		'processing times may vary considerably depending on the volume of requests. ' +
		'In the event that further information is required, a member of our team will contact you at the earliest opportunity.\n\n' +
		'We would like to take this opportunity to thank you for your patience and understanding with regard to this matter. ' +
		'It should be noted that memberships that are not activated within thirty days of purchase will subsequently be cancelled.';

	function el( tag, cls, text ) {
		var e = document.createElement( tag );
		if ( cls ) { e.className = cls; }
		if ( text !== undefined ) { e.textContent = text; }
		return e;
	}

	function clip( s, n ) {
		s = String( s );
		return s.length > n ? s.slice( 0, n - 1 ).trim() + '…' : s;
	}

	function grade( g ) {
		if ( g < 1 ) { return 'below grade 1'; }
		if ( g >= 16 ) { return 'college graduate'; }
		if ( g >= 13 ) { return 'college'; }
		var n = Math.round( g );
		var suf = n === 1 ? 'st' : n === 2 ? 'nd' : n === 3 ? 'rd' : 'th';
		return n + suf + ' grade';
	}

	// How the reading ease score feels, matching the table in our guide.
	function easeLabel( e ) {
		return e >= 90 ? 'very easy' : e >= 80 ? 'easy' : e >= 70 ? 'fairly easy' : e >= 60 ? 'plain English' : e >= 50 ? 'fairly hard' : e >= 30 ? 'hard' : 'very hard';
	}

	function gradeText( g ) { return g < 1 ? 'below grade 1' : 'grade ' + g; }

	// The previous check, so people can see their edits working. Kept in memory only.
	var last = null;

	function check() {
		var text = input.value.replace( /\r/g, '' );
		var segments = text.split( /\n\s*\n/ ).map( function ( t, i ) {
			return { id: 'p' + i, text: t.replace( /\s*\n\s*/g, ' ' ), kind: 'paragraph' };
		} ).filter( function ( s ) { return s.text.trim(); } );

		var out = $( 'rl-results' );
		out.innerHTML = '';
		if ( ! segments.length ) {
			out.hidden = true;
			$( 'rl-status' ).textContent = 'Paste or type some text first.';
			input.focus();
			return;
		}

		var target = parseInt( $( 'rl-target' ).value, 10 );
		var r = window.PlainlyReadable.analyze( segments, { wordyPhrases: PHRASES, maxSentenceWords: 20, maxParagraphWords: 120, headingGap: 1e9 } );
		var ok = r.grade <= target;

		var head = el( 'div', 'rl-score ' + ( ok ? 'is-ok' : 'is-high' ) );
		head.appendChild( el( 'p', 'ratio-label', 'Reading level' ) );
		var big = el( 'p', 'ratio', r.grade < 1 ? 'Below grade 1' : 'Grade ' + r.grade );
		big.id = 'rl-grade';
		big.tabIndex = -1;
		head.appendChild( big );
		var summary = ok
			? 'Nice work. This is at or below your ' + grade( target ) + ' target, so most people can read it easily.'
			: 'This is ' + ( r.grade - target <= 1 ? 'just ' : '' ) + 'above your ' + grade( target ) + ' target. Shorter sentences and plainer words will bring it down.';
		head.appendChild( el( 'p', 'verdict', r.label + '. ' + summary ) );
		if ( last && last.text !== text ) {
			var diff = Math.round( ( last.grade - r.grade ) * 10 ) / 10;
			var note = 'Your last check was ' + gradeText( last.grade ) + '. ';
			note += diff > 0 ? 'This one is easier to read!' : diff < 0 ? 'This one is a little harder to read.' : 'This one is the same.';
			var cmp = el( 'p', 'hint', note );
			cmp.id = 'rl-compare';
			head.appendChild( cmp );
		}
		last = { text: text, grade: r.grade };
		if ( r.tooShort ) {
			head.appendChild( el( 'p', 'hint', 'Your text is under 100 words, so treat this score as a rough guide.' ) );
		}
		out.appendChild( head );

		var stats = el( 'dl', 'rl-stats' );
		[
			[ 'Words', r.words ],
			[ 'Sentences', r.sentences ],
			[ 'Average sentence', r.avgSentenceWords + ' words' ],
			[ 'Long words (3+ syllables)', r.complexWordPct + '%' ],
			[ 'Flesch reading ease', r.ease + ' (' + easeLabel( r.ease ) + ')' ],
			[ 'Reading time', r.readingMinutes + ' min' ]
		].forEach( function ( p ) {
			var d = el( 'div' );
			d.appendChild( el( 'dt', '', p[ 0 ] ) );
			d.appendChild( el( 'dd', '', String( p[ 1 ] ) ) );
			stats.appendChild( d );
		} );
		out.appendChild( stats );

		var issues = r.issues;
		var groups = [
			{ title: 'Long sentences', note: 'over 20 words. Try splitting each into two.', items: issues.longSentences.map( function ( i ) { return { quote: clip( i.text, 220 ), tip: i.count + ' words' }; } ) },
			{ title: 'Wordy phrases', note: 'a plainer word usually works.', items: issues.wordy.map( function ( i ) { return { quote: i.match, tip: i.suggestion.charAt( 0 ) === '(' ? 'cut this phrase' : 'try "' + i.suggestion + '"' }; } ) },
			{ title: 'Passive voice', note: 'say who does what, if you can.', items: issues.passive.map( function ( i ) { return { quote: clip( i.text, 220 ), tip: '"' + i.match + '"' }; } ) },
			{ title: 'Long paragraphs', note: 'over 120 words. Break them up.', items: issues.longParagraphs.map( function ( i ) { return { quote: clip( i.text, 140 ), tip: i.count + ' words' }; } ) }
		];

		var total = 0;
		var wrap = el( 'div', 'rl-issues' );
		wrap.appendChild( el( 'h3', '', 'What to improve' ) );
		groups.forEach( function ( g ) {
			if ( ! g.items.length ) { return; }
			total += g.items.length;
			var h = el( 'h4' );
			h.appendChild( el( 'span', '', g.title + ' (' + g.items.length + ')' ) );
			h.appendChild( el( 'span', 'rl-note', ', ' + g.note ) );
			wrap.appendChild( h );
			var ul = el( 'ul' );
			g.items.slice( 0, 15 ).forEach( function ( it ) {
				var li = el( 'li' );
				li.appendChild( el( 'q', '', it.quote ) );
				li.appendChild( el( 'span', 'rl-tip', ' ' + it.tip ) );
				ul.appendChild( li );
			} );
			wrap.appendChild( ul );
			if ( g.items.length > 15 ) { wrap.appendChild( el( 'p', 'hint', 'And ' + ( g.items.length - 15 ) + ' more.' ) ); }
		} );
		if ( ! total ) { wrap.appendChild( el( 'p', '', 'Nothing to flag. Your sentences are short and your words are plain.' ) ); }
		out.appendChild( wrap );

		var more = el( 'details', 'rl-formulas' );
		more.appendChild( el( 'summary', '', 'Other reading-level formulas' ) );
		var t = el( 'table', 'results' );
		t.innerHTML = '<thead><tr><th scope="col">Formula</th><th scope="col">US school grade</th></tr></thead>';
		var tb = el( 'tbody' );
		[
			[ 'Flesch-Kincaid (used above)', r.grade ],
			[ 'Gunning Fog', r.formulas.fog ],
			[ 'SMOG', r.formulas.smog ],
			[ 'Coleman-Liau', r.formulas.coleman ],
			[ 'Automated Readability Index', r.formulas.ari ]
		].forEach( function ( row ) {
			var tr = el( 'tr' );
			var th = el( 'th', '', row[ 0 ] );
			th.scope = 'row';
			tr.appendChild( th );
			tr.appendChild( el( 'td', '', String( row[ 1 ] ) ) );
			tb.appendChild( tr );
		} );
		t.appendChild( tb );
		more.appendChild( t );
		out.appendChild( more );

		out.hidden = false;
		$( 'rl-status' ).textContent = 'Reading level: ' + gradeText( r.grade ) + '. Flesch reading ease: ' + r.ease + ', ' + easeLabel( r.ease ) + '. ' + total + ( total === 1 ? ' thing' : ' things' ) + ' to improve.';
		big.focus();
	}

	$( 'rl-check' ).addEventListener( 'click', check );
	$( 'rl-sample' ).addEventListener( 'click', function () { last = null; input.value = SAMPLE; check(); } );
	$( 'rl-clear' ).addEventListener( 'click', function () {
		input.value = '';
		last = null;
		$( 'rl-results' ).hidden = true;
		$( 'rl-status' ).textContent = '';
		input.focus();
	} );
} )();
