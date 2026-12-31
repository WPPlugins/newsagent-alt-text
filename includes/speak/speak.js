/**
 * Speak block 1.0.6: one press, and the same tab stands there in the other language; what was typed, ticked and opened is still there.
 *
 * The choice is stored first. Only when the site says it is stored, the page is asked for anew. Refused or no answer → nothing changes and it
 * is said beside the button: the true cause (signed out, the page is too old, the site did not save it), in the language of the screen.
 *
 *   While a work runs on the page (the motion block, a button of the stay block, data-nsat-busy on a thing of the plugin) the page is not
 *   taken away: the language changes when the work is finished.
 *   A typed key or password is never put aside: he is told that it is not saved, and presses once more if he wants to go on without it.
 *
 *   NsatSpeak.to( 'en' | 'wp' | … )    from a script of the plugin
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatSpeak ) {
		return;
	}
	var KEY = 'nsat-speak';
	var BUSY = '.nsat-motion.is-running, .nsat-motion-small.is-running, .nsat-stay-busy, [data-nsat-busy], .nsat-motion.is-running, .nsat-motion-small.is-running, [data-nsat-busy]'; // the blocks of the screen; in a Pro they are those of the free plugin inside it
	var root = null;
	var waits = null;

	function each( list, f ) {
		Array.prototype.forEach.call( list, f );
	}

	/* ------------------------------------------------------------ what he has typed and opened */

	function changed( n ) {
		if ( 'SELECT' === n.tagName ) {
			var set = Array.prototype.some.call( n.options, function ( o ) {
				return o.defaultSelected;
			} );
			return Array.prototype.some.call( n.options, function ( o, i ) {
				return o.selected !== ( set || n.multiple ? o.defaultSelected : 0 === i );
			} );
		}
		if ( 'checkbox' === n.type || 'radio' === n.type ) {
			return n.checked !== n.defaultChecked;
		}
		return n.value !== n.defaultValue;
	}
	/** The same name on the page before and after: words are other ones, names of fields are not. */
	function name( n ) {
		return n.id ? '#' + n.id : [ n.tagName, n.type || '', n.name || '', 'checkbox' === n.type || 'radio' === n.type ? n.value : '' ].join( '|' );
	}
	function fields() {
		return Array.prototype.filter.call( root.querySelectorAll( 'input, select, textarea' ), function ( n ) {
			return ! /^(hidden|submit|button|image|reset)$/.test( n.type ) && ! n.closest( '[data-nsat-speak-form]' );
		} );
	}
	function numbered( list, f ) {
		var seen = {};
		each( list, function ( n ) {
			var id = name( n );
			seen[ id ] = ( seen[ id ] || 0 ) + 1;
			f( n, id + '|' + seen[ id ] );
		} );
	}
	/** Something that must not be put aside in the browser: a key, a password, a chosen file. */
	function secret() {
		return fields().some( function ( n ) {
			return ( 'password' === n.type || 'file' === n.type || n.hasAttribute( 'data-nsat-secret' ) ) && n.value !== n.defaultValue;
		} );
	}
	function keep( more ) {
		var all = { fields: {}, open: [], at: Date.now() };
		Object.assign( all, more );
		numbered( fields(), function ( n, id ) {
			if ( changed( n ) && 'password' !== n.type && 'file' !== n.type && ! n.hasAttribute( 'data-nsat-secret' ) ) {
				all.fields[ id ] = 'SELECT' === n.tagName ? Array.prototype.filter.call( n.options, function ( o ) {
					return o.selected;
				} ).map( function ( o ) {
					return o.value;
				} ) : ( 'checkbox' === n.type || 'radio' === n.type ? n.checked : n.value );
			}
		} );
		each( root.querySelectorAll( 'details' ), function ( n, i ) {
			if ( n.open ) {
				all.open.push( n.id || i );
			}
		} );
		w.sessionStorage.setItem( KEY, JSON.stringify( all ) );
	}
	function put( n, was ) {
		if ( 'SELECT' === n.tagName ) {
			each( n.options, function ( o ) {
				o.selected = was.indexOf( o.value ) > -1;
			} );
		} else if ( 'checkbox' === n.type || 'radio' === n.type ) {
			if ( n.checked === was ) {
				return;
			}
			n.checked = was;
		} else {
			if ( n.value === was ) {
				return;
			}
			n.value = was;
		}
		[ 'input', 'change' ].forEach( function ( e ) {
			n.dispatchEvent( new Event( e, { bubbles: true } ) );
		} );
	}
	/** «Preparing the screen…» of the stay block stands there: what is under it has no place and no height yet. */
	function preparing() {
		return d.querySelector( '[data-nsat-wait]' );
	}
	/** Now, or in the very moment the screen is shown, before the eye sees it. The stay block waits 25 seconds at most. */
	function shown( f ) {
		var over = false;
		var look;
		function end() {
			if ( ! over ) {
				over = true;
				look.disconnect();
				f();
			}
		}
		if ( ! preparing() || ! w.MutationObserver ) {
			f();
			return;
		}
		look = new w.MutationObserver( function () {
			if ( ! preparing() ) {
				end();
			}
		} );
		look.observe( root.parentNode, { attributes: true, attributeFilter: [ 'data-nsat-wait' ], subtree: true } );
		w.setTimeout( end, 30000 );
	}
	/** Put everything back. Fields a script draws later are waited for. */
	function restore( all ) {
		var stop = Date.now() + 20000;
		each( root.querySelectorAll( 'details' ), function ( n, i ) {
			if ( all.open.indexOf( n.id || i ) > -1 ) {
				n.open = true;
			}
		} );
		( function again() {
			numbered( fields(), function ( n, id ) {
				if ( id in all.fields ) {
					put( n, all.fields[ id ] );
					delete all.fields[ id ];
				}
			} );
			if ( Object.keys( all.fields ).length && ( preparing() || Date.now() < stop ) ) {
				w.setTimeout( again, 300 );
			}
		}() );
	}

	/* ------------------------------------------------------------ what is said */

	function say( form, text, kind, lang ) {
		var box = form.closest( '.nsat-speak' ) || form;
		var line = box.querySelector( '.nsat-speak__told' );
		if ( ! line ) {
			line = d.createElement( 'p' );
			line.className = 'nsat-speak__told';
			box.appendChild( line );
		}
		line.className = 'nsat-speak__told' + ( kind ? ' is-' + kind : '' );
		line.setAttribute( 'role', 'bad' === kind ? 'alert' : 'status' );
		line.setAttribute( 'dir', 'auto' );
		if ( lang ) {
			line.lang = lang;
		}
		line.textContent = text;
		return line;
	}

	/* ------------------------------------------------------------ the press */

	function go( form, button, code ) {
		var send = new w.FormData( form );
		send.set( 'language', code );
		send.set( 'script', '1' );
		button.setAttribute( 'aria-busy', 'true' );
		form.nsatSends = true;
		function no( why ) {
			form.nsatSends = false;
			button.removeAttribute( 'aria-busy' );
			say( form, button.getAttribute( 'data-' + why ) || button.getAttribute( 'data-failed' ), 'bad', root.lang );
		}
		w.fetch( form.getAttribute( 'action' ), { method: 'POST', body: send, credentials: 'same-origin' } ).then( function ( r ) {
			return r.ok ? r.json() : null;
		} ).then( function ( r ) {
			if ( ! r || ! r.success ) {
				no( r && r.data && r.data.why );
				return;
			}
			try {
				keep( { from: root.getAttribute( 'data-nsat-speak' ), name: root.getAttribute( 'data-speaks' ), set: !! form.closest( '.nsat-speak-set' ), top: form.getBoundingClientRect().top } );
			} catch ( e ) {} // looked at before the press: nothing typed is lost here
			var url = w.location.href.split( '#' )[ 0 ];
			if ( w.location.hash ) {
				w.history.replaceState( null, '', url );
			}
			w.location.replace( url );
		} ).catch( function () {
			no( 'failed' );
		} );
	}
	/** Can this browser put something aside at all? */
	function store() {
		try {
			w.sessionStorage.setItem( KEY + '-try', '1' );
			w.sessionStorage.removeItem( KEY + '-try' );
			return true;
		} catch ( e ) {
			return false;
		}
	}
	/** Where the words for this form stand: at the language that is on, or at its button. */
	function voice( form ) {
		return form.querySelector( '[aria-current]' ) || form.querySelector( 'button' );
	}
	function press( form, button, code ) {
		code = String( code );
		if ( form.nsatSends ) {
			return;
		}
		if ( waits ) {
			w.clearInterval( waits );
			waits = null;
		}
		if ( ( secret() || ( ! store() && fields().some( changed ) ) ) && button.nsatTold !== code ) {
			button.nsatTold = code;
			say( form, button.getAttribute( 'data-typed' ), 'wait', button.lang );
			return;
		}
		if ( d.querySelector( BUSY ) ) {
			say( form, button.getAttribute( 'data-wait' ), 'wait', button.lang );
			waits = w.setInterval( function () {
				if ( ! d.querySelector( BUSY ) ) {
					w.clearInterval( waits );
					waits = null;
					go( form, button, code );
				}
			}, 400 );
			return;
		}
		go( form, button, code );
	}
	d.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! root || ! form.matches( '[data-nsat-speak-form]' ) || ! w.fetch ) {
			return;
		}
		var button = e.submitter || form.querySelector( 'button' );
		e.preventDefault();
		e.stopPropagation();
		press( form, button, button.value || form.elements.language.value );
	}, true );

	/* ------------------------------------------------------------ after the change */

	function told( all ) {
		var globe = root.querySelector( '.nsat-speak' );
		var set = root.querySelector( '.nsat-speak-set__form' );
		var at = all.set && set ? set : globe;
		if ( ! at ) {
			return;
		}
		var line = say( at, root.getAttribute( 'data-spoke' ), '', '' );
		var back = globe && globe.querySelector( '.nsat-speak__globe button[value="' + all.from + '"]' );
		var form = d.querySelector( '[data-nsat-speak-form]' );
		if ( all.from !== root.getAttribute( 'data-nsat-speak' ) && form && ( all.set || ! back ) ) { // the language he came from, one press away
			var b = d.createElement( 'button' );
			b.type = 'button';
			b.textContent = '\u2190 ' + all.name;
			[ 'data-failed', 'data-old', 'data-out', 'data-wait', 'data-typed' ].forEach( function ( x ) {
				b.setAttribute( x, voice( form ).getAttribute( x ) );
			} );
			b.addEventListener( 'click', function () {
				press( all.set && set ? set : form, b, all.from );
			} );
			line.appendChild( b );
		}
		if ( all.set && set ) {
			w.scrollBy( 0, set.getBoundingClientRect().top - all.top );
		}
		line.tabIndex = -1;
		line.focus( { preventScroll: true } );
	}
	function start() {
		root = d.querySelector( '[data-nsat-speak]' );
		var all = null;
		try {
			all = JSON.parse( w.sessionStorage.getItem( KEY ) || 'null' );
			w.sessionStorage.removeItem( KEY );
		} catch ( e ) {}
		if ( ! root ) {
			return;
		}
		if ( /[?&]nsat-spoke=/.test( w.location.search ) ) { // said once
			var url = new URL( w.location.href );
			url.searchParams.delete( 'nsat-spoke' );
			w.history.replaceState( w.history.state, '', url.href );
		}
		if ( all && Date.now() - all.at < 120000 ) {
			w.setTimeout( function () { // the other scripts of the screen have drawn their part
				restore( all );
				if ( all.set ) { // the setting may stand in the part that is still being prepared
					shown( function () {
						told( all );
					} );
				} else {
					told( all );
				}
			}, 0 );
		}
	}
	w.NsatSpeak = {
		to: function ( code ) {
			var form = d.querySelector( '[data-nsat-speak-form]' );
			if ( root && form ) {
				press( form, voice( form ), code );
			}
		},
		version: '1.0.6'
	};
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}( window, document ) );
