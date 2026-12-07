/**
 * ACF Tweaks by AfzaliWP — settings page behaviour.
 *
 * 1. Tabs: the links already work without JS (?tab=...). Here they become
 *    instant client-side switches with the URL kept in sync.
 * 2. Switches: save on change through REST. A feature that is in use asks
 *    for confirmation first; all strings come from data attributes.
 */
( function () {
	'use strict';

	var config = window.AfzaliWPACFTweaks;
	var root = document.querySelector( '.afza' );
	if ( ! config || ! root || 'function' !== typeof window.fetch ) {
		return;
	}

	/* Tabs ---------------------------------------------------------------- */

	var tabs = Array.prototype.slice.call( root.querySelectorAll( '[data-afza-tab]' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( '.afza-panel' ) );

	function activate( id, updateUrl ) {
		tabs.forEach( function ( tab ) {
			var on = tab.getAttribute( 'data-afza-tab' ) === id;
			tab.classList.toggle( 'is-active', on );
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
		} );
		panels.forEach( function ( panel ) {
			panel.hidden = panel.id !== 'afza-panel-' + id;
		} );
		if ( updateUrl && window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', config.tabUrl.replace( '__tab__', encodeURIComponent( id ) ) );
		}
	}

	function sibling( index, step ) {
		return tabs[ ( index + step + tabs.length ) % tabs.length ];
	}

	tabs.forEach( function ( tab, index ) {
		tab.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			activate( tab.getAttribute( 'data-afza-tab' ), true );
			tab.focus();
		} );

		tab.addEventListener( 'keydown', function ( event ) {
			var target;
			switch ( event.key ) {
				case 'ArrowDown':
				case 'ArrowRight':
					target = sibling( index, 1 );
					break;
				case 'ArrowUp':
				case 'ArrowLeft':
					target = sibling( index, -1 );
					break;
				case 'Home':
					target = tabs[0];
					break;
				case 'End':
					target = tabs[tabs.length - 1];
					break;
				default:
					return;
			}
			event.preventDefault();
			target.focus();
			activate( target.getAttribute( 'data-afza-tab' ), true );
		} );
	} );

	tabs.forEach( function ( tab ) {
		if ( 'true' !== tab.getAttribute( 'aria-selected' ) ) {
			tab.tabIndex = -1;
		}
	} );

	/* Switches ------------------------------------------------------------ */

	var dialog = root.querySelector( '.afza-dialog' );
	var pending = null;

	function status( input, text ) {
		var node = input.parentNode.querySelector( '.afza-feature__status' );
		if ( node ) {
			node.textContent = text || '';
		}
	}

	function save( input, enabled ) {
		var row = input.closest( '.afza-feature' );

		input.disabled = true;
		row.classList.add( 'is-saving' );
		status( input, input.getAttribute( 'data-afza-text-saving' ) );

		window
			.fetch( input.getAttribute( 'data-afza-endpoint' ), {
				method: 'PUT',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
				body: JSON.stringify( { enabled: enabled } ),
			} )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( response.status );
				}
				return response.json();
			} )
			.then( function ( data ) {
				input.checked = !! data.enabled;
				status( input, input.getAttribute( 'data-afza-text-saved' ) );
			} )
			.catch( function () {
				input.checked = ! enabled;
				status( input, input.getAttribute( 'data-afza-text-failed' ) );
			} )
			.then( function () {
				input.disabled = false;
				row.classList.remove( 'is-saving' );
			} );
	}

	function ask( input, message ) {
		if ( dialog && 'function' === typeof dialog.showModal ) {
			pending = input;
			dialog.querySelector( '.afza-dialog__title' ).textContent = input.getAttribute( 'data-afza-dialog-title' );
			dialog.querySelector( '.afza-dialog__message' ).textContent = message;
			dialog.returnValue = '';
			dialog.showModal();
			dialog.querySelector( '[value="cancel"]' ).focus();
			return;
		}
		if ( window.confirm( message ) ) {
			save( input, false );
		} else {
			input.checked = true;
		}
	}

	if ( dialog ) {
		dialog.addEventListener( 'close', function () {
			if ( ! pending ) {
				return;
			}
			if ( 'confirm' === dialog.returnValue ) {
				save( pending, false );
			} else {
				pending.checked = true;
			}
			pending = null;
		} );
	}

	Array.prototype.slice.call( root.querySelectorAll( '[data-afza-switch]' ) ).forEach( function ( input ) {
		input.addEventListener( 'change', function () {
			if ( input.checked ) {
				save( input, true );
				return;
			}
			if ( '1' === input.getAttribute( 'data-afza-in-use' ) ) {
				input.checked = true;
				ask( input, input.getAttribute( 'data-afza-dialog-message' ) );
				return;
			}
			save( input, false );
		} );
	} );
}() );
