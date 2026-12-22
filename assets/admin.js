( function () {
	'use strict';
	if ( window.jQuery && window.jQuery.fn.wpColorPicker ) {
		window.jQuery( '.gyftup-admin__colour' ).wpColorPicker();
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-gyftup-copy]' ) : null;
		if ( ! b ) {
			return;
		}
		var src = document.getElementById( b.getAttribute( 'data-gyftup-copy' ) );
		if ( ! src || ! navigator.clipboard ) {
			return;
		}
		navigator.clipboard.writeText( src.textContent ).then( function () {
			var t = b.textContent;
			b.textContent = '✓';
			setTimeout( function () { b.textContent = t; }, 1500 );
		} );
	} );

	var cfg = window.gyftupShopAdmin;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	function ask( action, nonce ) {
		var body = new URLSearchParams();
		body.set( 'action', action );
		body.set( '_wpnonce', nonce );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.text();
		} ).then( function ( t ) {
			return JSON.parse( t.slice( t.indexOf( '{' ) ) );
		} );
	}
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		var act = form.querySelector ? form.querySelector( 'input[name="action"]' ) : null;
		if ( ! act || 'gyftup_shop_connect' !== act.value ) {
			return;
		}
		e.preventDefault();
		var nonce = form.querySelector( 'input[name="_wpnonce"]' ).value;
		var button = form.querySelector( 'button' );
		var tab = window.open( '', '_blank' );
		var note = form.parentNode.querySelector( '.gyftup-admin__wait' );
		if ( ! note ) {
			note = document.createElement( 'div' );
			note.className = 'gyftup-admin__wait';
			note.setAttribute( 'role', 'status' );
			form.parentNode.insertBefore( note, form.nextSibling );
		}
		button.disabled = true;
		function say( text, url, label ) {
			note.textContent = '';
			var p = document.createElement( 'p' );
			p.textContent = text;
			note.appendChild( p );
			if ( url ) {
				var a = document.createElement( 'a' );
				a.className = 'button';
				a.href = url;
				a.target = '_blank';
				a.rel = 'noopener';
				a.textContent = label;
				note.appendChild( a );
			}
		}
		ask( 'gyftup_shop_begin', nonce ).then( function ( r ) {
			if ( ! r || ! r.success ) {
				throw new Error( 'begin' );
			}
			var url = r.data.url;
			if ( tab ) {
				try {
					tab.opener = null;
				} catch ( x ) {}
				tab.location.href = url;
				say( cfg.waiting, url, cfg.again );
			} else {
				say( cfg.waiting, url, cfg.open );
			}
			var tries = 0;
			function retry( message ) {
				if ( tries < 150 ) {
					setTimeout( check, 4000 );
					return;
				}
				button.disabled = false;
				say( message );
			}
			function check() {
				tries++;
				ask( 'gyftup_shop_wait', nonce ).then( function ( w ) {
					if ( w && w.data && w.data.url ) {
						window.location.href = w.data.url;
					} else if ( w && w.data && w.data.waiting ) {
						retry( cfg.expired );
					} else if ( w && w.data && w.data.retry ) {
						retry( cfg.failed );
					} else {
						button.disabled = false;
						say( cfg.failed );
					}
				} ).catch( function () {
					retry( cfg.failed );
				} );
			}
			check();
		} ).catch( function () {
			if ( tab ) {
				tab.close();
			}
			button.disabled = false;
			say( cfg.failed );
		} );
	} );
}() );
