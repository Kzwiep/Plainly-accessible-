/* Plainly Linked: runs checks and handles the buttons on the results screen. */
( function () {
	'use strict';

	var cfg = window.plainlyLinked;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var box = document.getElementById( 'plainly-linked-progress' );
	var stopped = false;

	function send( what, data ) {
		var body = new FormData();
		body.append( 'action', 'plainly_linked' );
		body.append( '_ajax_nonce', cfg.nonce );
		body.append( 'do', what );
		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.catch( function () {
				return { success: false, offline: true, data: {} };
			} )
			.then( function ( reply ) {
				if ( ! reply || ! reply.success ) {
					var error = new Error( ( reply && reply.data && reply.data.message ) || __( 'Something went wrong. Refresh the page and try again.', 'plainly-linked' ) );
					error.offline = ! reply || !! reply.offline;
					throw error;
				}
				return reply.data;
			} );
	}

	/* Running a check */

	function show( state ) {
		var bar = box.querySelector( 'progress' );
		var text = document.getElementById( 'plainly-linked-progress-text' );
		if ( 'collect' === state.phase ) {
			bar.removeAttribute( 'value' );
			text.textContent = sprintf(
				/* translators: %s: number of links. */
				__( 'Looking for links in your content. Found so far: %s.', 'plainly-linked' ),
				state.total
			);
			return;
		}
		bar.value = state.total ? Math.round( ( state.done / state.total ) * 100 ) : 100;
		text.textContent = state.busy && state.done < state.total
			? sprintf(
				/* translators: %s: number of links. */
				__( 'Giving %s slow websites a second chance. This takes about half a minute.', 'plainly-linked' ),
				state.total - state.done
			)
			: sprintf(
				/* translators: 1: number checked. 2: total. */
				__( '%1$s of %2$s addresses checked.', 'plainly-linked' ),
				state.done,
				state.total
			);
	}

	function run( misses ) {
		if ( stopped ) {
			return;
		}
		send( 'step' ).then(
			function ( state ) {
				show( state );
				if ( 'collect' === state.phase || 'check' === state.phase ) {
					setTimeout( run, state.busy ? 5000 : 200, 0 );
					return;
				}
				wp.a11y.speak( __( 'Check finished. Loading your results.', 'plainly-linked' ), 'assertive' );
				window.location.href = cfg.results;
			},
			function () {
				// One slow answer from the server is no reason to give up.
				if ( misses < 5 ) {
					setTimeout( run, 8000, misses + 1 );
					return;
				}
				document.getElementById( 'plainly-linked-progress-text' ).textContent = __( 'We lost touch with your site. The check carries on in the background, so come back in a while or refresh the page.', 'plainly-linked' );
			}
		);
	}

	document.querySelectorAll( '[data-start]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var data = {};
			var weekly = document.getElementById( 'plainly-linked-weekly' );
			if ( 'first' === button.dataset.start ) {
				data.first = 1;
				data.weekly = weekly && weekly.checked ? 1 : '';
			}
			button.disabled = true;
			send( 'start', data ).then(
				function ( state ) {
					document.getElementById( 'plainly-linked-start-panel' ).hidden = true;
					box.hidden = false;
					document.getElementById( 'plainly-linked-progress-title' ).focus();
					stopped = false;
					show( state );
					run( 0 );
				},
				function ( error ) {
					button.disabled = false;
					wp.a11y.speak( error.message, 'assertive' );
					window.alert( error.message ); // eslint-disable-line no-alert
				}
			);
		} );
	} );

	if ( box ) {
		box.querySelector( '[data-stop]' ).addEventListener( 'click', function () {
			stopped = true;
			this.disabled = true;
			send( 'stop' ).then( function () {
				window.location.href = cfg.results;
			}, function () {
				window.location.reload();
			} );
		} );
		if ( cfg.running ) {
			run( 0 );
		}
	}

	/* Buttons on each link */

	function say( place, message, isError, undo ) {
		var status = place.querySelector( '.plainly-linked-status' );
		if ( ! status ) {
			status = document.createElement( 'p' );
			status.className = 'plainly-linked-status';
			place.appendChild( status );
		}
		status.textContent = message;
		status.classList.toggle( 'is-error', !! isError );
		status.hidden = false;
		if ( undo ) {
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button';
			button.textContent = __( 'Undo', 'plainly-linked' );
			button.addEventListener( 'click', function () {
				button.disabled = true;
				undo( button );
			} );
			status.appendChild( button );
			button.focus();
		}
		wp.a11y.speak( message, isError ? 'assertive' : 'polite' );
	}

	/* Keep the numbers at the top right after each change. */
	function numbers( reply ) {
		var title = document.querySelector( '.plainly-linked-summary h2' );
		var badge = document.querySelector( '#toplevel_page_plainly-linked .awaiting-mod' );
		if ( ! reply.counts || ! title ) {
			return;
		}
		title.textContent = reply.headline;
		document.querySelectorAll( '[data-count]' ).forEach( function ( count ) {
			count.textContent = reply.counts[ count.dataset.count ];
		} );
		if ( badge ) {
			badge.style.display = '0' === reply.counts.fix ? 'none' : '';
			badge.firstElementChild.textContent = reply.counts.fix;
			badge.lastElementChild.textContent = reply.headline;
		}
	}

	// Lets add-ons keep the numbers right too.
	cfg.numbers = numbers;

	/* Once every place is dealt with, the whole box says so. */
	function finish( place, reply ) {
		var item = place.closest( '.plainly-linked-item' );
		place.classList.add( 'is-done' );
		if ( item.querySelectorAll( '.plainly-linked-place.is-done' ).length < Number( item.dataset.places ) ) {
			return;
		}
		item.dataset.group = reply.fixed ? 'done' : 'unsure';
		item.querySelector( 'h3' ).textContent = reply.title;
		item.querySelectorAll( '.plainly-linked-advice, .plainly-linked-item-buttons, details' ).forEach( function ( part ) {
			part.hidden = true;
		} );
	}

	/* Hide everything but the message once a link is dealt with. */
	function settle( place, done ) {
		place.querySelectorAll( ':scope > .plainly-linked-buttons, :scope > .plainly-linked-form' ).forEach( function ( part ) {
			part.hidden = done || part.classList.contains( 'plainly-linked-form' );
		} );
	}

	function fixed( place, reply ) {
		settle( place, true );
		finish( place, reply );
		numbers( reply );
		say( place, reply.message, false, function ( button ) {
			send( 'undo', { token: reply.token } ).then(
				function ( back ) {
					settle( place, false );
					say( place, back.message );
					// The list has new numbers now, so load it again before anything else is pressed.
					setTimeout( function () {
						window.location.reload();
					}, 1500 );
				},
				function ( error ) {
					button.disabled = false;
					say( place, error.message, true );
				}
			);
		} );
	}

	function suggest( place ) {
		var spot = place.querySelector( '.plainly-linked-suggestion' );
		var input = place.querySelector( '.plainly-linked-form input' );
		if ( spot.dataset.asked ) {
			return;
		}
		spot.dataset.asked = '1';
		send( 'suggest', { id: place.dataset.id } ).then( function ( reply ) {
			if ( ! reply.suggestion ) {
				return;
			}
			var button = document.createElement( 'button' );
			spot.textContent = reply.suggestion.why + ': ' + reply.suggestion.url + ' ';
			button.type = 'button';
			button.className = 'button';
			button.textContent = __( 'Use this', 'plainly-linked' );
			button.addEventListener( 'click', function () {
				input.value = reply.suggestion.url;
				input.focus();
			} );
			spot.appendChild( button );
			spot.hidden = false;
			wp.a11y.speak( spot.firstChild.textContent );
		} ).catch( function () {} );
	}

	function toggle( place, open ) {
		var form = place.querySelector( '.plainly-linked-form' );
		var button = place.querySelector( '[data-do="form"]' );
		form.hidden = ! open;
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			form.querySelector( 'input' ).focus();
			form.querySelector( 'input' ).select();
			suggest( place );
		} else {
			button.focus();
		}
	}

	document.querySelectorAll( '.plainly-linked-list' ).forEach( function ( list ) {
		list.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-do]' );
			if ( ! button ) {
				return;
			}
			var what = button.dataset.do;
			var place = button.closest( '.plainly-linked-place' );
			var item = button.closest( '.plainly-linked-item' );

			if ( 'form' === what ) {
				toggle( place, 'true' !== button.getAttribute( 'aria-expanded' ) );
				return;
			}
			if ( 'cancel' === what ) {
				toggle( place, false );
				return;
			}

			button.disabled = true;
			if ( 'unlink' === what ) {
				send( 'unlink', { id: place.dataset.id } ).then( function ( reply ) {
					button.disabled = false;
					fixed( place, reply );
				}, function ( error ) {
					button.disabled = false;
					say( place, error.message, true );
				} );
				return;
			}

			var holder = item.querySelector( '.plainly-linked-item-buttons' );
			if ( 'recheck' === what ) {
				say( holder, __( 'Checking…', 'plainly-linked' ) );
			}
			send( what, { id: item.dataset.id } ).then( function ( reply ) {
				button.disabled = false;
				numbers( reply );
				if ( 'ignore' === what ) {
					holder.querySelectorAll( ':scope > .button' ).forEach( function ( other ) {
						other.hidden = true;
					} );
					say( holder, reply.message, false, function () {
						send( 'unignore', { id: item.dataset.id } ).then( function ( back ) {
							numbers( back );
							holder.querySelectorAll( ':scope > .button' ).forEach( function ( other ) {
								other.hidden = false;
							} );
							say( holder, back.message );
							holder.querySelector( '[data-do="ignore"]' ).focus();
						}, function ( error ) {
							say( holder, error.message, true );
						} );
					} );
					return;
				}
				say( holder, sprintf(
					/* translators: %s: result, such as "This link works". */
					__( 'Checked just now: %s.', 'plainly-linked' ),
					reply.message
				), 'fix' === reply.group );
				button.focus();
			}, function ( error ) {
				button.disabled = false;
				say( holder, error.message, true );
			} );
		} );

		list.addEventListener( 'submit', function ( event ) {
			var place = event.target.closest( '.plainly-linked-place' );
			if ( ! place ) {
				return; // A form from an add-on.
			}
			event.preventDefault();
			var button = event.target.querySelector( '.button-primary' );
			button.disabled = true;
			send( 'change', { id: place.dataset.id, url: event.target.querySelector( 'input' ).value } ).then( function ( reply ) {
				button.disabled = false;
				fixed( place, reply );
			}, function ( error ) {
				button.disabled = false;
				say( place, error.message, true );
				event.target.querySelector( 'input' ).focus();
			} );
		} );
	} );
}() );
