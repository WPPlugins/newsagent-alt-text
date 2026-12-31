/**
 * Look block 1.4.0: what opens can be closed where it was opened.
 *
 * <details class="nsat-open"> printed by nsat_open(): the bar stands above the opened rows and stays seen while they are scrolled; the same
 * bar once more under the last row. The bar keeps its name, one frame stands round it and all it opened (1.2.0). Closed → the eye is at the bar again. More than 50 rows come by portions («Show 50 more»).
 * Without this script the bar still opens and closes.
 *
 * 1.1.0: a changed setting says beside itself that it is not saved yet and what to press.
 *   <form <?php nsat_save_attributes( $words_of_the_button ); ?>>   … <div data-nsat-set> tick or fields, <p data-nsat-now>what is true now</p> </div>
 * data-nsat-other on such a part: the site refused to save it, so what stands in the form is not what is stored.
 * What is true now is hidden while something else is ticked; the button beside it sends the same form. Saved → the line goes.
 *
 * 1.3.0: the button of the form (its words are those of nsat_save_attributes) does not move while he sees it. When it is in sight, the line
 * stands under it, once for the whole form and without a second button; when it is not, beside the setting, as before. Refused → only the answer.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatLook ) {
		return;
	}
	var PART = 50;

	function rowsOf( box ) {
		var list = box.querySelector( '[data-nsat-rows]' );
		return list ? Array.prototype.slice.call( ( 'TABLE' === list.tagName ? list.tBodies[ 0 ] : list ).children ) : [];
	}
	function top( box ) {
		return parseInt( w.getComputedStyle( box.querySelector( 'summary' ) ).top, 10 ) || 0;
	}
	function shut( box ) {
		var bar = box.querySelector( 'summary' );
		if ( box.nsatWay ) {
			var step = box.nsatWay;
			box.nsatWay = null;
			step.over();
		}
		box.open = false;
		if ( bar.getBoundingClientRect().top < top( box ) || bar.getBoundingClientRect().bottom > w.innerHeight ) {
			w.scrollTo( 0, w.scrollY + box.getBoundingClientRect().top - Math.max( 80, top( box ) + 8 ) );
		}
		bar.focus( { preventScroll: true } );
	}
	function dress( box ) {
		var rows = rowsOf( box );
		var more = box.querySelector( '.nsat-open-more' );
		var end = box.querySelector( '.nsat-open-end' );
		var text = box.getAttribute( 'data-more' ) || '';
		var shown = PART;
		if ( ! end && rows.length > 6 ) {
			end = d.createElement( 'button' );
			end.type = 'button';
			end.className = 'nsat-open-end';
			end.textContent = box.querySelector( '.nsat-shut' ).textContent;
			end.appendChild( d.createElement( 'span' ) ).textContent = '\u25B2';
			end.lastChild.setAttribute( 'aria-hidden', 'true' );
			box.appendChild( end );
			end.addEventListener( 'click', function () {
				shut( box );
			} );
		}
		if ( ! more && rows.length > PART + 10 && text ) {
			more = d.createElement( 'button' );
			more.type = 'button';
			more.className = 'nsat-open-more';
			box.insertBefore( more, end || null );
			var draw = function () {
				rows = rowsOf( box );
				rows.forEach( function ( r, i ) {
					r.hidden = i >= shown;
				} );
				more.hidden = shown >= rows.length;
				more.textContent = text.replace( '%1$s', Math.min( PART, rows.length - shown ).toLocaleString() ).replace( '%2$s', Math.min( shown, rows.length ).toLocaleString() ).replace( '%3$s', rows.length.toLocaleString() );
			};
			more.addEventListener( 'click', function () {
				shown += PART;
				draw();
			} );
			draw();
		}
	}
	d.addEventListener( 'toggle', function ( e ) {
		var box = e.target;
		if ( box.matches && box.matches( '.nsat-open' ) && box.open ) {
			dress( box );
			if ( box.nsatPressed && w.NsatStay && ! box.nsatWay ) { // the Back arrow of the browser closes it
				box.nsatWay = w.NsatStay.way( function () {
					box.nsatWay = null;
					shut( box );
				} );
			}
			box.nsatPressed = false;
		}
	}, true );
	// Pressed while it is open: closed by us, so that the page does not run away with the rows.
	d.addEventListener( 'click', function ( e ) {
		var bar = e.target.closest ? e.target.closest( '.nsat-open > summary' ) : null;
		if ( bar && bar.parentNode.open ) {
			e.preventDefault();
			shut( bar.parentNode );
		} else if ( bar ) {
			bar.parentNode.nsatPressed = true;
		}
	} );

	/* ---- a changed setting ---- */

	function other( n ) {
		if ( 'SELECT' === n.tagName ) {
			return Array.prototype.some.call( n.options, function ( o ) {
				return o.selected !== o.defaultSelected;
			} ) && Array.prototype.some.call( n.options, function ( o ) {
				return o.defaultSelected;
			} );
		}
		if ( 'checkbox' === n.type || 'radio' === n.type ) {
			return n.checked !== n.defaultChecked;
		}
		return 'hidden' !== n.type && 'button' !== n.type && 'submit' !== n.type && n.value !== n.defaultValue;
	}
	function each( list, f ) {
		Array.prototype.forEach.call( list, f );
	}
	function sight( n ) {
		var r = n.getBoundingClientRect();
		return n.getClientRects().length > 0 && r.bottom > 0 && r.top < w.innerHeight;
	}
	/** The button of the whole form, when he has it before his eyes: then it does not move by a pixel, whatever comes and goes above it. */
	function own( form ) {
		return Array.prototype.filter.call( form.querySelectorAll( 'button, input[type="submit"]' ), function ( b ) {
			return 'submit' === b.type && ( b.value || b.textContent ).trim() !== '' && [ b.value, b.textContent.trim() ].indexOf( form.getAttribute( 'data-nsat-save' ) ) > -1 && ! b.closest( '[data-nsat-set], [data-nsat-told]' ) && sight( b );
		} )[ 0 ] || null;
	}
	function above( n, button ) {
		return !! button && 4 === ( n.compareDocumentPosition( button ) & 4 );
	}
	/** Take it away. Above the button he sees it only goes out, and its room goes when he has scrolled on. */
	function drop( n, button, below ) {
		if ( below ? ! button : ! above( n, button ) ) {
			n.remove();
			return;
		}
		[ 'data-nsat-unsaved', 'data-nsat-told', 'role' ].forEach( function ( x ) {
			n.removeAttribute( x );
		} );
		n.setAttribute( 'data-nsat-mark', '' );
		n.setAttribute( 'data-nsat-spent', '' );
	}
	function sweep() {
		each( d.querySelectorAll( '[data-nsat-spent]' ), function ( n ) {
			if ( n.getBoundingClientRect().top > w.innerHeight || ! n.getClientRects().length ) { // below what he sees: nothing moves
				n.remove();
			}
		} );
	}
	/** The answer that already says «not saved, press again» about this form. */
	function refused( form ) {
		return form.querySelector( '[data-nsat-told].notice-error' );
	}
	function say( form, words ) {
		var note = d.createElement( 'div' );
		note.className = 'nsat-unsaved';
		note.setAttribute( 'data-nsat-unsaved', '' );
		note.setAttribute( 'data-nsat-mark', '' );
		note.setAttribute( 'role', 'status' );
		note.appendChild( d.createElement( 'p' ) ).textContent = words;
		return note;
	}
	/** One line for the whole form, right under its button; the button stands above it already, so there is no second one. */
	function under( form, button, held ) {
		var note = form.querySelector( '[data-nsat-under]' );
		var any = Array.prototype.some.call( form.querySelectorAll( '[data-nsat-set]' ), function ( s ) {
			s.nsatUnder = !! s.nsatUnder && !! differs( s ); // one that has just been saved must not call «not saved» from its memory while another is looked at (1.3.2)
			return s.nsatUnder;
		} );
		if ( note && refused( form ) ) {
			note.remove();
		} else if ( note && ! any ) {
			// At the very end of the page a shorter page would pull the button down: there the line only goes out.
			drop( note, ! held && w.scrollY + w.innerHeight + note.offsetHeight + 40 > d.documentElement.scrollHeight ? button : null, true );
			note.removeAttribute( 'data-nsat-under' );
		}
		if ( note || ! any || ! button || refused( form ) ) {
			return;
		}
		var tall = d.documentElement.scrollHeight;
		note = say( form, form.getAttribute( 'data-unsaved' ) );
		each( form.querySelectorAll( '[data-nsat-told], [data-nsat-spent]' ), function ( n ) {
			if ( ! above( n, button ) ) {
				n.remove(); // «Saved» was about the choice before
			}
		} );
		note.setAttribute( 'data-nsat-under', '' );
		var at = button.closest( 'p' ) || button;
		if ( /flex|grid/.test( w.getComputedStyle( at.parentNode ).display ) && at.parentNode !== form ) {
			at = at.parentNode;
		}
		at.insertAdjacentElement( 'afterend', note );
		tall -= d.documentElement.scrollHeight;
		if ( tall > 0 ) { // not lower than what stood there: at the very end of the page it would pull the button down
			note.style.minHeight = note.offsetHeight + tall + 'px';
		}
	}
	/**
	 * byHand: he has just changed it. held: the block stay is putting in an answer and holds the page itself, so nothing needs its room.
	 */
	function look( set, byHand, held ) {
		var form = set.closest( '[data-nsat-save]' );
		var note = set.querySelector( '[data-nsat-unsaved]' );
		var is = differs( set );
		var button = own( form );
		var keep = held ? null : button;
		var no = refused( form );
		var b;
		if ( held ) {
			each( set.querySelectorAll( '[data-nsat-spent]' ), function ( n ) {
				n.remove();
			} );
		}
		each( set.querySelectorAll( '[data-nsat-now]' ), function ( n ) {
			var room = is && ! n.hidden && above( n, keep );
			n.toggleAttribute( 'data-nsat-hush', room );
			n.hidden = is && ! room;
		} );
		if ( ! is ) {
			set.nsatUnder = false;
			if ( note ) {
				drop( note, keep );
			}
			under( form, button, held );
			return;
		}
		each( byHand ? set.querySelectorAll( '[data-nsat-told]' ) : [], function ( n ) {
			drop( n, keep ); // it was about the choice before
		} );
		if ( no && ! byHand ) { // the answer says it: one answer, and one button beside it
			if ( note && note.nextElementSibling === no ) {
				note.firstChild.hidden = true;
			} else if ( note ) {
				drop( note, keep );
			}
			under( form, button, held );
			return;
		}
		if ( note ) {
			note.firstChild.hidden = false;
			return;
		}
		if ( set.nsatUnder || button ) {
			set.nsatUnder = true;
			under( form, button, held );
			return;
		}
		note = set.querySelector( '[data-nsat-spent]' );
		if ( note ) {
			note.remove();
		}
		note = say( form, form.getAttribute( 'data-unsaved' ) );
		b = d.createElement( 'button' );
		b.type = 'submit';
		b.className = 'button button-primary';
		b.setAttribute( 'data-nsat-works', form.getAttribute( 'data-saving' ) );
		b.textContent = form.getAttribute( 'data-nsat-save' );
		note.appendChild( b );
		set.appendChild( note );
	}
	function differs( set ) {
		return set.nsatChanged || set.hasAttribute( 'data-nsat-other' ) || Array.prototype.some.call( set.querySelectorAll( 'input[name], select[name], textarea[name]' ), other );
	}
	function looks( e ) {
		each( d.querySelectorAll( '[data-nsat-save] [data-nsat-set]' ), function ( set ) {
			look( set, false, !! e && /-(stay|sorry)$/.test( e.type ) );
		} );
	}
	function touched( e ) {
		var set = e.target.closest ? e.target.closest( '[data-nsat-save] [data-nsat-set]' ) : null;
		if ( set ) {
			look( set, true );
		}
	}
	d.addEventListener( 'input', touched );
	d.addEventListener( 'change', touched );
	d.addEventListener( 'nsat-changed', function ( e ) { // a thing drawn by a script: detail = is it another one than what is stored
		var set = e.target.closest( '[data-nsat-save] [data-nsat-set]' );
		if ( set ) {
			set.nsatChanged = !! e.detail;
			look( set );
		}
	} );
	d.addEventListener( 'nsat-stay', looks );
	d.addEventListener( 'nsat-sorry', looks );
	w.addEventListener( 'scroll', sweep, { passive: true } );
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', looks ); // the browser kept a tick of before
	} else {
		looks();
	}
	// «Go to …» inside this page: a closed part it leads to is opened.
	d.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( '.nsat-look a[href^="#"]' ) : null;
		var at = a && a.getAttribute( 'href' ).length > 1 ? d.getElementById( a.getAttribute( 'href' ).slice( 1 ) ) : null;
		if ( ! at || e.defaultPrevented || ! w.NsatStay ) {
			return;
		}
		e.preventDefault();
		w.NsatStay.show( at, a );
	} );
	d.addEventListener( 'nsat-stay', function () {
		Array.prototype.forEach.call( d.querySelectorAll( '.nsat-open[open]' ), dress );
	} );
	w.NsatLook = { shut: shut, version: '1.4.0' };
}( window, document ) );
