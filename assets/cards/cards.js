/**
 * Cards block 1.0.1: what a card says follows every deed; a card that carries him down can be taken back.
 *
 *   NsatCards.set( 'describe', { state: 'All pictures have a description', tone: 'good' } )    after a work done by a script. tone: work | good | ''
 *
 * With the stay block of the same plugin nothing else is needed: it goes down, puts «↑ Back» there and brings the new state after every form.
 * Without it this file does the way down and back itself.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatCards ) {
		return;
	}
	function set( id, o ) {
		Array.prototype.forEach.call( d.querySelectorAll( '[data-nsat-card]' ), function ( card ) {
			if ( card.getAttribute( 'data-nsat-card' ) !== id ) {
				return;
			}
			if ( undefined !== o.state ) {
				card.querySelector( '.nsat-card__state' ).textContent = o.state;
			}
			if ( undefined !== o.tone ) {
				card.classList.toggle( 'is-work', 'work' === o.tone );
				card.classList.toggle( 'is-good', 'good' === o.tone );
			}
		} );
	}

	var now = null; // where he has been carried: { over() }

	function show( card, at ) {
		var y = w.scrollY;
		var part = at.matches( 'section, details' ) ? at : at.closest( 'section' ) || at;
		var head = part.querySelector( 'h2, h3' );
		var button = d.createElement( 'button' );
		var spent = false;
		for ( var box = at.closest( 'details' ); box; box = box.parentNode.closest( 'details' ) ) {
			box.open = true;
		}
		if ( now ) {
			now.over();
		}
		button.type = 'button';
		button.className = 'nsat-cards-back';
		button.textContent = '\u2191 ' + card.closest( '.nsat-cards' ).getAttribute( 'data-label-back' );
		if ( head ) {
			head.insertAdjacentElement( 'beforebegin', button );
		} else {
			part.insertBefore( button, part.firstChild );
		}
		part.scrollIntoView( { block: 'start' } );
		var bar = d.getElementById( 'wpadminbar' );
		if ( bar && 'fixed' === w.getComputedStyle( bar ).position ) {
			w.scrollBy( 0, Math.min( 0, button.getBoundingClientRect().top - bar.offsetHeight - 12 ) );
		}
		at.tabIndex = at.tabIndex < 0 ? -1 : at.tabIndex;
		at.focus( { preventScroll: true } );
		w.history.scrollRestoration = 'manual';
		w.history.pushState( Object.assign( {}, w.history.state, { nsatCards: 1 } ), '' );
		function gone() {
			spent = true;
			now = null;
			button.remove();
			w.removeEventListener( 'popstate', back );
		}
		function back( e ) {
			if ( spent || ( e && 'popstate' === e.type && e.state && e.state.nsatCards ) ) {
				return; // a step above this one was taken back, not this one
			}
			gone();
			if ( ! e || 'popstate' !== e.type ) {
				w.history.back();
			}
			w.scrollTo( 0, y );
			card.focus( { preventScroll: true } );
		}
		button.addEventListener( 'click', back );
		w.addEventListener( 'popstate', back );
		now = {
			over: function () {
				gone();
				w.history.replaceState( Object.assign( {}, w.history.state, { nsatCards: 0 } ), '' );
			}
		};
	}
	d.addEventListener( 'click', function ( e ) {
		var card = e.target.closest ? e.target.closest( '[data-nsat-card]' ) : null;
		var to = card ? card.getAttribute( 'href' ) : '';
		var at = '#' === to.charAt( 0 ) ? d.getElementById( to.slice( 1 ) ) : null;
		if ( ! at || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ) {
			return;
		}
		e.preventDefault();
		if ( w.NsatStay && w.NsatStay.show && card.closest( '[data-nsat-stay]' ) ) {
			w.NsatStay.show( at, card );
		} else {
			show( card, at );
		}
	} );
	w.addEventListener( 'pagehide', function () {
		w.history.scrollRestoration = 'auto';
	} );
	w.NsatCards = { set: set, version: '1.0.1' };
}( window, document ) );
