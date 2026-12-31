/**
 * Page block 1.0.4: what opens can be closed where it was opened.
 *
 * <details class="nsat-page__open"> printed by nsat_page_open(): the bar with the name stays seen while the inside is scrolled; the same bar once
 * more under a long inside. Closed → the eye is at the bar again. With the block `stay` the Back arrow of the browser closes it too.
 * Without this script the bar still opens and closes. The look needs no script at all.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatPage ) {
		return;
	}
	var OPEN = '.nsat-page__open';

	function bar( box ) {
		return box.querySelector( 'summary' );
	}
	function top( box ) {
		return parseInt( w.getComputedStyle( bar( box ) ).top, 10 ) || 0;
	}
	/** The bar under the inside is needed only when the first one is far away. */
	function measure( box ) {
		var end = Array.prototype.filter.call( box.children, function ( n ) {
			return n.matches( '.nsat-page__end' );
		} )[ 0 ];
		if ( end ) {
			end.hidden = ! box.open || box.querySelector( '.nsat-page__in' ).offsetHeight < w.innerHeight * 0.7;
		}
	}
	function shut( box ) {
		var way = box.nsatWay;
		var at;
		box.nsatWay = null;
		if ( way ) {
			way.over();
		}
		at = box.getBoundingClientRect().top;
		box.open = false;
		measure( box );
		if ( at < top( box ) || at > w.innerHeight - 60 ) {
			w.scrollTo( { top: w.scrollY + box.getBoundingClientRect().top - top( box ) - 14, behavior: 'instant' } );
		}
		bar( box ).focus( { preventScroll: true } );
	}
	d.addEventListener( 'toggle', function ( e ) {
		var box = e.target;
		if ( ! box.matches || ! box.matches( OPEN ) ) {
			return;
		}
		measure( box );
		if ( box.open && box.nsatPressed && w.NsatStay && w.NsatStay.way && ! box.nsatWay ) {
			box.nsatWay = w.NsatStay.way( function () {
				box.nsatWay = null;
				shut( box );
			} );
		}
		box.nsatPressed = false;
	}, true );
	d.addEventListener( 'click', function ( e ) {
		var end = e.target.closest ? e.target.closest( '.nsat-page__end' ) : null;
		var one = e.target.closest ? e.target.closest( OPEN + ' > summary' ) : null;
		if ( end ) {
			shut( end.closest( OPEN ) );
		} else if ( one && one.parentNode.open ) { // closed by us, so that the page does not run away with the inside
			e.preventDefault();
			shut( one.parentNode );
		} else if ( one ) {
			one.parentNode.nsatPressed = true;
		}
	} );
	function all() {
		Array.prototype.forEach.call( d.querySelectorAll( OPEN ), measure );
	}
	d.addEventListener( 'nsat-stay', all );
	w.addEventListener( 'resize', all );
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', all );
	} else {
		all();
	}
	w.NsatPage = { shut: shut, version: '1.0.4' };
}( window, document ) );
