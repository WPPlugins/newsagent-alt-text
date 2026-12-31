/**
 * Stay block 1.5.0: a press changes only its own card. The page, the place of the eye and WordPress's side menu do not move.
 *
 * A form (or a link to the same tab) inside [data-nsat-stay] is sent in the background. The site answers as it always did, with the whole
 * page; only what differs is put on the screen. Without this script everything works the old way, with a reload.
 *
 *   data-nsat-stay="tab"        the part of the screen; the value = name of the tab shown now
 *   data-nsat-told              the answer to the last deed, printed by the plugin anywhere on the page: it is put where the person pressed;
 *                              pressed in a row of a list → in the place of this row, as high as the row was.
 *                              Red or yellow (notice-error, notice-warning, is-bad, is-warn) = not done: what he typed stays in the form (1.3.0).
 *                              data-nsat-told="done": done, though the answer is yellow; data-nsat-told="not": not done, whatever its colour
 *   data-nsat-works="…"         words on the button while the site works (on the button, the form or a part around them)
 *   data-nsat-longer="…"       other words when the answer takes longer than six seconds
 *   data-nsat-away              this link or form goes the ordinary way
 *   data-nsat-keep              a thing drawn by a script of the plugin: never overwritten
 *   data-nsat-mine              a script of the plugin shows and hides it: whether it is seen is left as it is
 *   data-nsat-renew="value"     with data-nsat-keep: a new value from the site → the thing is put in anew
 *   data-nsat-from="address"    on <details>: its inside is fetched when it is opened (the element data-nsat-part of that page)
 *   data-nsat-live              a number or words that follow every deed, also in parts that are not redrawn
 *
 *   NsatStay.go( address, { method, body }, pressed )   do it from a script
 *   NsatStay.hold( job )                                put in something new without moving what the person looks at
 *   NsatStay.refresh( node )                            read the page again and put in what has changed. Nobody has pressed: every answer stays until his
 *                                                      next press (1.4.0); only one with data-nsat-passing (words about the work itself) goes
 *   event «nsat-stay» on the part of the screen         something was put in: scripts look at the page again. What they take away or put in at
 *                                                      once is counted: the pressed button stands where it stood (1.2.0)
 *                                                      detail = { told, good }: the answer; whether it was done
 *   event «nsat-sorry»                                  the site gave no answer, and that is said now
 *
 * 1.1.1
 *   data-nsat-row                a card of a list with buttons of its own (a list item without links inside needs nothing): the answer takes
 *                              its place; taken back → the card stands whole again, as before the press, as often as he likes
 *   data-nsat-key="…"            the name of a card: the page that comes back is matched by it, never by the place in the list
 *   data-nsat-wait               printed by nsat_stay_attributes(): until the scripts have drawn everything, «Preparing the screen…» stands there
 *   NsatStay.until( promise )    … also until this has come (at most 25 seconds)
 *   NsatStay.show( part, from )  go to a part of the page: «↑ Back» stands beside its heading, the Back arrow of the browser does the same
 *   NsatStay.way( back )         something was opened or changed on the screen: the Back arrow of the browser calls back(). Answers { over() }:
 *                              he has closed it himself
 *   NsatStay.guard( node )       something was written: the Back arrow does not leave the plugin and does not write; it brings him to node
 *
 * 1.4.0: «Bring back» not done → its button stays, whatever stands in the refusal (a link to the developer too). Pressed while the site still answers
 * another press → done right after it; both answers stay. A page read before a press never overwrites what the press brought.
 *
 * 1.5.0: the site has answered, but did not take the press → the true cause: signed out, the page is too old for WordPress, or the words the site
 * itself gives (403). «We do not know whether it is saved» only when there was no answer. What he typed stays.
 *
 * Nothing is ever sent twice by itself. No answer → the button is free again and the words say that it is not known what was saved.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatStay ) {
		return;
	}
	var ROW = 'li, tbody tr';
	var MARK = 'data-nsat-mark'; // a thing of this block itself: the page that comes from the site does not have it
	var last = null; // the thing pressed last

	/** The card of a list something was pressed in; a list of links inside a card is no card. */
	function rowOf( node ) {
		var row = node && node.closest ? node.closest( '[data-nsat-row]' ) : null;
		if ( row || ! node || ! node.closest ) {
			return row;
		}
		row = node.closest( ROW );
		while ( row && row.closest( '.nsat-go' ) ) {
			row = row.closest( '.nsat-go' ).parentNode.closest( ROW );
		}
		return row && ! row.closest( '[data-nsat-norow]' ) && ! Array.prototype.some.call( row.querySelectorAll( ROW ), function ( x ) {
			return ! x.closest( '.nsat-go' );
		} ) ? row : null;
	}

	function rootOf( node ) {
		return node && node.closest ? node.closest( '[data-nsat-stay]' ) : null;
	}
	function label( root, name, fallback ) {
		return root.getAttribute( 'data-label-' + name ) || fallback;
	}
	/** The same tab of the same screen? */
	function here( root, url ) {
		var a = new URL( url, w.location.href );
		var b = new URL( w.location.href );
		var tab = root.getAttribute( 'data-nsat-stay' );
		var first = root.getAttribute( 'data-first' ) || tab;
		return a.origin === b.origin && a.pathname === b.pathname && a.searchParams.get( 'page' ) === b.searchParams.get( 'page' ) && ( a.searchParams.get( 'tab' ) || first ) === tab;
	}
	function kept( n ) {
		return n.hasAttribute( 'data-nsat-keep' ) || n.hasAttribute( 'data-nsat-field' );
	}
	/** Something the person has typed or ticked and not sent yet. */
	function typed( n ) {
		if ( 'SELECT' === n.tagName ) {
			return Array.prototype.some.call( n.options, function ( o ) {
				return o.selected !== o.defaultSelected;
			} );
		}
		return /^(INPUT|TEXTAREA)$/.test( n.tagName ) && ( n.value !== n.defaultValue || n.checked !== n.defaultChecked );
	}

	/** Was it done? The colour says it, unless the plugin says it itself. */
	function done( told ) {
		var says = told.getAttribute( 'data-nsat-told' );
		return 'done' === says || ( 'not' !== says && ! told.matches( '.notice-error, .notice-warning, .error, .is-bad, .is-warn' ) );
	}

	/* ------------------------------------------------------------ putting in what differs */

	function sync( a, b, o ) {
		if ( a === o.skip || a.isEqualNode( b ) ) {
			return;
		}
		// Nobody has pressed, and the site has refused what he chose here: his choice and the refusal stand until he presses again.
		if ( o.calm && 1 === a.nodeType && ( ( a.hasAttribute( 'data-nsat-other' ) && ! b.hasAttribute( 'data-nsat-other' ) ) || ( 'FORM' === a.tagName && Array.prototype.some.call( a.querySelectorAll( '[data-nsat-told]' ), function ( x ) {
			return ! done( x );
		} ) ) ) ) {
			return;
		}
		if ( a.nsatWas ) { // an answer stood in this row, and the site shows a row here again
			a.parentNode.replaceChild( d.importNode( b, true ), a );
			return;
		}
		if ( 1 === a.nodeType && a.hasAttribute( 'data-nsat-renew' ) && a.getAttribute( 'data-nsat-renew' ) !== b.getAttribute( 'data-nsat-renew' ) ) {
			a.parentNode.replaceChild( d.importNode( b, true ), a ); // drawn by a script, and the site has something new for it
			return;
		}
		if ( 1 !== a.nodeType ) {
			if ( a.nodeValue !== b.nodeValue ) {
				a.nodeValue = b.nodeValue;
			}
			return;
		}
		if ( kept( a ) || ( /^(INPUT|TEXTAREA|SELECT)$/.test( a.tagName ) && ! o.form && typed( a ) ) || ( 'INPUT' === a.tagName && 'password' === a.type ) ) {
			return;
		}
		var mine = a.hasAttribute( 'data-nsat-mine' ); // a script of the screen decides whether it is seen
		Array.prototype.forEach.call( b.attributes, function ( x ) {
			if ( a.getAttribute( x.name ) !== x.value && ! ( mine && 'hidden' === x.name ) ) {
				a.setAttribute( x.name, x.value );
			}
		} );
		Array.prototype.slice.call( a.attributes ).forEach( function ( x ) {
			if ( ! b.hasAttribute( x.name ) && 'open' !== x.name && 'style' !== x.name && ! ( mine && 'hidden' === x.name ) ) {
				a.removeAttribute( x.name );
			}
		} );
		if ( a.hasAttribute( 'data-nsat-from' ) ) { // its inside was fetched by its own address
			sync( a.querySelector( 'summary' ), b.querySelector( 'summary' ), o );
			return;
		}
		if ( 'INPUT' === a.tagName ) {
			a.value = b.value;
			a.checked = b.checked;
			return;
		}
		children( a, b, o );
		if ( 'TEXTAREA' === a.tagName ) {
			a.value = b.value;
		}
	}
	var names = null; // while an answer is put in: names of things without one, the same for a thing here and on the new page
	/** The name of a thing: it is known again by it, wherever it stands now. */
	function key( n ) {
		return 1 === n.nodeType ? n.id || n.getAttribute( 'data-nsat-key' ) || ( names && names.get( n ) ) || '' : '';
	}
	function byId( box, id ) {
		return Array.prototype.filter.call( box.children, function ( x ) {
			return key( x ) === id;
		} )[ 0 ];
	}
	/**
	 * Something of others: WordPress moves the messages of all plugins into our page after it has come, and other plugins put their own
	 * things beside our parts. The page that comes as an answer does not have them there: they are passed over and stay.
	 */
	function theirs( x, b, o ) {
		if ( 1 !== x.nodeType ) {
			return false;
		}
		if ( o.stay.indexOf( x ) > -1 ) { // an answer with «Bring back» stands in it
			return true;
		}
		if ( x.hasAttribute( MARK ) || ( x.hasAttribute( 'data-nsat-keep' ) && key( x ) && ! byId( b, key( x ) ) ) ) {
			return true;
		}
		if ( x.matches( '.notice:not(.inline), .updated:not(.inline), .error:not(.inline), .update-nag' ) ) {
			return true;
		}
		return x.parentNode.hasAttribute( 'data-nsat-stay' ) && ! Array.prototype.some.call( b.children, function ( y ) {
			return y.tagName === x.tagName && y.id === x.id && ( y.classList[ 0 ] || '' ) === ( x.classList[ 0 ] || '' );
		} );
	}
	function holds( x, o ) {
		return 1 === x.nodeType && ( x.contains( o.hold ) || o.stay.some( function ( n ) {
			return x.contains( n );
		} ) );
	}
	/** Children are matched by id first, then by kind and place. */
	function children( a, b, o ) {
		var x = a.firstChild;
		var y = b.firstChild;
		var next;
		while ( x || y ) {
			if ( x && theirs( x, b, o ) && ! ( y && theirs( y, b, o ) ) ) {
				x = x.nextSibling;
				continue;
			}
			if ( ! y ) {
				next = x.nextSibling;
				if ( x !== o.skip && ! holds( x, o ) && ! ( 1 === x.nodeType && x.hasAttribute( 'data-nsat-keep' ) ) ) {
					a.removeChild( x );
				}
				x = next;
				continue;
			}
			if ( key( y ) && ( ! x || key( x ) !== key( y ) ) && byId( a, key( y ) ) ) { // the same thing stands lower: what is between is gone
				next = x && x.nextSibling;
				if ( x && ! ( key( x ) && byId( b, key( x ) ) ) && x !== o.skip && ! holds( x, o ) ) {
					a.removeChild( x );
					x = next;
				} else {
					a.insertBefore( byId( a, key( y ) ), x );
					x = byId( a, key( y ) );
				}
				continue;
			}
			if ( ! x || ( key( x ) && key( x ) !== key( y ) && byId( b, key( x ) ) ) ) { // something new before a thing that stays
				a.insertBefore( d.importNode( y, true ), x );
				y = y.nextSibling;
				continue;
			}
			next = x.nextSibling;
			if ( x.nodeType === y.nodeType && ( 1 !== x.nodeType || ( x.tagName === y.tagName && key( x ) === key( y ) ) ) ) {
				sync( x, y, o );
			} else if ( x !== o.skip && ! holds( x, o ) ) {
				a.replaceChild( d.importNode( y, true ), x );
			}
			x = next;
			y = y.nextSibling;
		}
	}

	/* ------------------------------------------------------------ answers of before: they stay, and their list is known again */

	function words( nodes ) {
		return Array.prototype.map.call( nodes, function ( x ) {
			return x.textContent;
		} ).join( ' ' ).replace( /\s+/g, ' ' ).trim();
	}
	/** What a row says, also when an answer stands in its place. */
	function says( row ) {
		return words( row.nsatWas ? row.nsatWas.nodes : row.childNodes );
	}
	/** The rows of a list. */
	function rows( list, row ) {
		return Array.prototype.filter.call( list.children, function ( x ) {
			return x.tagName === row.tagName;
		} );
	}
	/** The same row in the same list of the new page: by its name, else by its words, else by its place when no row has gone. */
	function alike( row, list ) {
		var here_ = rows( row.parentNode, row );
		var there = rows( list, row );
		var own = says( row );
		var at = there[ here_.indexOf( row ) ];
		if ( key( row ) ) {
			return byId( list, key( row ) ) || null;
		}
		return there.filter( function ( x ) {
			return own && own === says( x );
		} )[ 0 ] || ( at && here_.length === there.length && ! here_.some( function ( x ) {
			return says( x ) === says( at );
		} ) ? at : null );
	}
	/** Names, headings and rows inside a thing: two things that share them are the same one. */
	function marks( n ) {
		return Array.prototype.map.call( n.querySelectorAll( '[id], [data-nsat-key]' ), key ).concat( Array.prototype.map.call( n.querySelectorAll( 'h2, h3, summary, [data-nsat-row], ' + ROW ), says ) ).filter( Boolean );
	}
	/** The same thing among the children of b as c among the children of a; null: the new page does not have it. */
	function pair( c, a, b ) {
		function like( x ) {
			return x.tagName === c.tagName && ! key( x ) && ( x.classList[ 0 ] || '' ) === ( c.classList[ 0 ] || '' );
		}
		if ( key( c ) ) {
			return byId( b, key( c ) ) || null;
		}
		var here_ = Array.prototype.filter.call( a.children, like );
		var there = Array.prototype.filter.call( b.children, like );
		var mine = marks( c );
		var best = null;
		var most = 0;
		there.forEach( function ( x ) {
			var n = marks( x ).filter( function ( m ) {
				return mine.indexOf( m ) > -1;
			} ).length;
			if ( n > most ) {
				most = n;
				best = x;
			}
		} );
		return best || ( there.length >= here_.length ? there[ here_.indexOf( c ) ] : null );
	}
	/**
	 * From the part a down to a thing in it, step by step on the new page too. All is there → the thing of the new page; both get one name. Something
	 * on the way is not there (a list that has become empty) → null, and { gone } is what the new page does not have.
	 */
	function reachIn( a, b, node ) {
		var steps = [];
		var t;
		for ( var n = node; n && n !== a; n = n.parentNode ) {
			steps.unshift( n );
		}
		for ( var i = 0; i < steps.length; i++ ) {
			t = pair( steps[ i ], a, b );
			if ( ! t ) {
				return { gone: steps[ i ] };
			}
			if ( ! key( steps[ i ] ) ) {
				names.set( steps[ i ], 'nsat ' + ++count );
				names.set( t, 'nsat ' + count );
			}
			a = steps[ i ];
			b = t;
		}
		return { twin: b };
	}
	var count = 0;
	/** Has this row gone from the site? Only when its list has surely become shorter. */
	function lost( a, b, row ) {
		var at = reachIn( a, b, row.parentNode );
		return ! at.twin || ( ! alike( row, at.twin ) && rows( at.twin, row ).length < rows( row.parentNode, row ).filter( function ( x ) {
			return ! x.nsatWas;
		} ).length );
	}
	/**
	 * Rows an answer stands in. Nothing was done now → each of them stays. Something was done → it stays as long as the site does not show the
	 * row in the list again.
	 */
	function stand( a, b, o, good ) {
		var out = [];
		Array.prototype.forEach.call( a.querySelectorAll( '.nsat-stay-row' ), function ( row ) {
			if ( ! row.nsatWas || row.parentNode === o.skip ) {
				return;
			}
			var at = reachIn( a, b, row.parentNode );
			var same = at.twin ? alike( row, at.twin ) : null;
			if ( good && ( same || ( at.gone && at.gone.matches( 'section, [id]' ) ) ) ) {
				return;
			}
			if ( same ) {
				out.push( same );
			}
			o.stay.push( at.gone || row );
		} );
		out.forEach( function ( x ) {
			x.remove();
		} );
	}

	/* ------------------------------------------------------------ the button while the site works */

	function bars() {
		var s = d.createElement( 'span' );
		s.className = 'nsat-stay-bars';
		s.setAttribute( 'aria-hidden', 'true' );
		for ( var i = 0; i < 4; i++ ) {
			s.appendChild( d.createElement( 'i' ) );
		}
		return s;
	}
	/** The words change inside the button, its size does not get smaller; answers how to put it back. */
	function works( node, words ) {
		if ( ! node || ! /^(BUTTON|A|SUMMARY)$/.test( node.tagName ) ) {
			return function () {};
		}
		var was = Array.prototype.slice.call( node.childNodes );
		var box = node.getBoundingClientRect();
		var style = node.getAttribute( 'style' );
		node.style.minWidth = Math.ceil( box.width ) + 'px';
		node.style.minHeight = Math.ceil( box.height ) + 'px';
		node.setAttribute( 'aria-busy', 'true' );
		node.classList.add( 'nsat-stay-busy' );
		node.textContent = '';
		node.appendChild( bars() );
		node.appendChild( d.createTextNode( words ) );
		return function () {
			if ( ! node.classList.contains( 'nsat-stay-busy' ) ) {
				return;
			}
			node.textContent = '';
			was.forEach( function ( x ) {
				node.appendChild( x );
			} );
			if ( null === style ) {
				node.removeAttribute( 'style' );
			} else {
				node.setAttribute( 'style', style );
			}
			node.removeAttribute( 'aria-busy' );
			node.classList.remove( 'nsat-stay-busy' );
		};
	}

	/* ------------------------------------------------------------ the answer */

	function place( told, pressed, row, root, home ) {
		if ( row ) {
			var tall = row.getBoundingClientRect().height;
			var into = row;
			Array.prototype.forEach.call( row.querySelectorAll( '[data-nsat-told]' ), function ( x ) {
				x.remove();
			} );
			if ( ! row.nsatWas ) {
				row.nsatWas = { nodes: Array.prototype.slice.call( row.childNodes ), style: row.getAttribute( 'style' ) };
			}
			if ( 'TR' === row.tagName ) {
				into = d.createElement( 'td' );
				into.colSpan = row.children.length;
				into.style.height = Math.floor( tall ) + 'px';
				row.textContent = '';
				row.appendChild( into );
			} else {
				row.textContent = '';
				row.style.minHeight = tall + 'px';
			}
			row.classList.add( 'nsat-stay-row' );
			into.appendChild( told );
			return;
		}
		var note = pressed && root.contains( pressed ) ? pressed.closest( '[data-nsat-unsaved]' ) : null;
		if ( note ) { // saved beside the thing that was changed: the answer stands there too
			note.insertAdjacentElement( 'afterend', told );
			return;
		}
		var box = pressed && root.contains( pressed ) ? pressed.closest( 'form' ) || pressed.parentNode : null;
		var near = box ? pressed.closest( 'section' ) : null;
		if ( near && box !== near && box.contains( near ) ) { // a form of many sections: the answer stands in the one with the button
			box = near;
		}
		var line = box && pressed.closest( 'p' );
		if ( line && line.parentNode === box ) { // right under the button, above what may be written below it
			box.insertBefore( told, line.nextSibling );
		} else if ( box ) {
			box.appendChild( told );
		} else if ( home ) { // the card itself is another one now: the answer stands under its heading
			var head = home.querySelector( 'h2' );
			if ( head && head.parentNode === home ) {
				head.insertAdjacentElement( 'afterend', told );
			} else {
				home.insertBefore( told, home.firstChild );
			}
		} else {
			root.insertBefore( told, root.children[ 2 ] || null );
		}
	}

	/** Taken back: the card stands again exactly as it was before the press, and what is said stands in it. */
	function whole( row, told ) {
		var was = row.nsatWas;
		row.nsatWas = null;
		row.textContent = '';
		was.nodes.forEach( function ( x ) {
			row.appendChild( x );
		} );
		if ( null === was.style ) {
			row.removeAttribute( 'style' );
		} else {
			row.setAttribute( 'style', was.style );
		}
		row.classList.remove( 'nsat-stay-row' );
		( 'TR' === row.tagName ? row.lastElementChild || row : row ).appendChild( told );
	}

	/** What the person looks at when nothing is pressed: what was pressed last, or else what stands at the top of the window. */
	function eye( root ) {
		var at = d.activeElement;
		var box = at && at !== d.body && root.contains( at ) ? at.getBoundingClientRect() : null;
		if ( box && box.top > 0 && box.top < w.innerHeight ) {
			return at;
		}
		if ( w.scrollY < 1 ) {
			return null; // at the very top everything may grow
		}
		at = d.elementFromPoint( w.innerWidth / 2, 130 );
		return at && at !== root && root.contains( at ) ? at : null;
	}
	/** A script of the plugin puts in something new: what the person looks at stays where it is. */
	function steady( job ) {
		var root = d.querySelector( '[data-nsat-stay]' );
		var at = root ? eye( root ) : null;
		var top = at ? at.getBoundingClientRect().top : 0;
		job();
		var now = at && root.contains( at ) && at.getClientRects().length ? at.getBoundingClientRect().top - top : 0;
		if ( Math.abs( now ) >= 1 ) {
			w.scrollBy( 0, now );
		}
	}

	/** The refusal carries the same deed itself (its own «Bring back»): then it takes the place of the answer with the old button. */
	function carries( told, old ) {
		function deeds( n ) {
			return Array.prototype.map.call( n.querySelectorAll( 'form input[type=hidden][name="action"], form input[type=hidden][name="op"], form input[type=hidden][name="id"]' ), function ( x ) {
				return x.name + '=' + x.value;
			} ).sort().join();
		}
		return !! deeds( told ) && deeds( told ) === deeds( old );
	}
	/**
	 * deed: something was sent, or the page is only read again: answers of before stay. Without it he looks at another view.
	 * calm: nobody has pressed, or he pressed before he could read the answer of before: every answer stays.
	 */
	function answer( root, html, pressed, deed, calm ) {
		var fresh = new w.DOMParser().parseFromString( html, 'text/html' ).querySelector( '[data-nsat-stay]' );
		if ( ! fresh ) {
			return false;
		}
		fresh.removeAttribute( 'data-nsat-wait' );
		var told = fresh.querySelector( '[data-nsat-told]' );
		var good = !! told && done( told );
		var old = pressed && pressed.closest( '[data-nsat-told]' ); // «Bring back» pressed inside an answer
		var row = rowOf( pressed );
		var form = pressed && pressed.closest( 'form' );
		var note = pressed && pressed.closest( '[data-nsat-unsaved]' ); // «Not saved yet» beside a setting goes when it is saved: the setting stands
		var hold = row || ( note && note.closest( '[data-nsat-set]' ) ) || pressed || eye( root ); // what the eye is at
		var card = hold && hold.closest( 'section[id]' );
		var cardId = card ? card.id : '';
		var cardTop = card ? card.getBoundingClientRect().top : 0;
		var top = hold ? hold.getBoundingClientRect().top : 0;
		var from = pressed && pressed.closest( '[data-nsat-from]' );
		if ( row && ! root.contains( row ) ) {
			row = null;
		}
		if ( told ) {
			told.parentNode.removeChild( told );
			told = d.importNode( told, true );
		}
		var a = from ? from.querySelector( '[data-nsat-part]' ) : root;
		var b = from ? fresh.querySelector( '[data-nsat-part]' ) : fresh;
		var o = { skip: null, hold: null, form: !! from && ( ! form || good ), stay: [], calm: calm && ! pressed };
		names = new w.Map();
		// «Bring back» was not done: the answer with this button stays, the refusal stands under it.
		var again = !! ( told && ! good && old && ! carries( told, old ) );
		// Not done because the row is not there any more: the answer takes its place too, unless he has typed something in it.
		var into = !! ( told && row && good );
		if ( told && row && ! good && ! old && ! row.nsatWas && b && a.contains( row ) && lost( a, b, row ) ) {
			if ( Array.prototype.some.call( row.querySelectorAll( 'input, textarea, select' ), typed ) ) {
				o.stay.push( reachIn( a, b, row.parentNode ).gone || row );
			} else {
				into = ! told.classList.contains( 'notice-error' );
			}
		}
		var place_ = ( pressed && ( pressed.closest( 'form' ) || pressed.closest( 'section' ) ) ) || root;
		var others = [];
		// An answer of before stands only as long as nothing else is done in the same place.
		Array.prototype.forEach.call( root.querySelectorAll( '[data-nsat-told]' ), function ( x ) {
			var far = deed && told && ! good && ! x.nsatNot && ! place_.contains( x ) && x.querySelector( 'button' ); // nothing was done: «Bring back» of another place is still true
			var mine = !! told && ( x === old || ( form && x.closest( 'form' ) === form ) || ( row && row.contains( x ) ) );
			if ( ( far || ( calm && ! mine && ! x.hasAttribute( 'data-nsat-passing' ) ) ) && ! x.closest( '.nsat-stay-row' ) ) {
				others.push( x );
			} else if ( calm && ! mine && x.closest( '.nsat-stay-row' ) ) {
				return; // it stays with its row
			} else if ( x !== old && ( x.nsatNot || ( ! x.closest( '.nsat-stay-row' ) && ! ( row && row.contains( x ) ) ) ) ) {
				x.remove();
			}
		} );
		if ( told && row && good && row.nsatWas && old ) {
			whole( row, told );
			hold = row;
			top = row.getBoundingClientRect().top;
		} else if ( into ) {
			place( told, pressed, row, root );
		}
		var skip = into ? row.parentNode : null;
		o.skip = skip;
		o.hold = into ? row : null;
		if ( a && b ) {
			if ( skip && a.contains( skip ) ) { // a list that was empty meanwhile stands once
				o.stay.push( reachIn( a, b, skip ).gone );
			}
			if ( deed ) {
				stand( a, b, o, good || ! told );
			}
			if ( again && ! old.closest( '.nsat-stay-row' ) && a.contains( old ) ) {
				o.stay.push( reachIn( a, b, old.parentNode ).gone || old );
			}
			others.forEach( function ( x ) {
				if ( a.contains( x ) && x !== a ) {
					o.stay.push( reachIn( a, b, x.parentNode ).gone || x );
				}
			} );
			o.stay = o.stay.filter( Boolean );
		}
		if ( from ) {
			// Pressed inside a list that was fetched: this list by its own address, and the numbers around it.
			live( root, fresh );
			if ( a && b && ! skip ) {
				sync( a, b, o );
			} else if ( a && ! b && ! skip && ! a.querySelector( '.nsat-stay-row' ) ) {
				from.open = false;
			}
		} else {
			sync( root, fresh, o );
			if ( form && root.contains( form ) && good && ! row ) {
				fields( form, fresh );
			}
			if ( form && root.contains( form ) && ! row ) {
				settled( form, fresh, good );
			}
			live( root, fresh );
		}
		names = null;
		card = cardId ? d.getElementById( cardId ) : null;
		if ( again && old.isConnected ) {
			told.nsatNot = true;
			old.insertAdjacentElement( 'afterend', told );
		} else if ( told && ! into ) {
			place( told, old ? old.parentNode : ( pressed && root.contains( pressed ) ? pressed : form ), null, root, card );
			if ( old && old !== told ) {
				old.remove();
			}
		}
		root.dispatchEvent( new CustomEvent( 'nsat-stay', { bubbles: true, detail: { told: told, good: good } } ) );
		// What was pressed stays where it was; when it is gone, the answer stands where it was, or else its card.
		var now = hold && root.contains( hold ) && hold.getClientRects().length ? hold.getBoundingClientRect().top - top : ( told && hold ? told.getBoundingClientRect().top - top : ( card ? card.getBoundingClientRect().top - cardTop : 0 ) );
		if ( Math.abs( now ) >= 1 ) { // something above grew or shrank: the place of the eye stays
			w.scrollBy( 0, now );
		}
		if ( told ) {
			told.tabIndex = -1;
			told.focus( { preventScroll: true } );
			if ( good && pressed ) {
				guard( told );
			}
			var seen = told.getBoundingClientRect();
			if ( ( ! row || again ) && ( seen.top > w.innerHeight - 40 || seen.bottom < 60 ) ) {
				told.scrollIntoView( { block: 'nearest' } );
			}
		}
		return true;
	}
	/** After a deed that worked the form stands as the site has it now, its text fields too. */
	function fields( form, fresh ) {
		Array.prototype.forEach.call( form.querySelectorAll( '[data-nsat-field]' ), function ( f ) {
			var box = f.querySelector( 'textarea, input' );
			var now = box && box.id ? fresh.querySelector( '#' + w.CSS.escape( box.id ) ) : null;
			var it = w.NsatField && box ? w.NsatField.get( box ) : null;
			if ( now && it ) {
				it.text( now.value );
				if ( now.closest( '[data-saved]' ) ) {
					it.saved( now.value );
				}
			}
		} );
	}
	/**
	 * The same form on the page that came as an answer: known by its id, else by the hidden words it carries. Two forms of a screen often
	 * have fields of one name («action»), and the first one with this name may be a neighbour.
	 */
	function twin( form, fresh, whole ) {
		var best = null;
		var most = 0;
		var mine = form.id ? fresh.querySelector( 'form#' + w.CSS.escape( form.id ) ) : null;
		if ( mine ) {
			return mine;
		}
		function words( f ) {
			return Array.prototype.filter.call( f.querySelectorAll( 'input[type=hidden][name]' ), function ( x ) {
				return '_wp_http_referer' !== x.name;
			} ).map( function ( x ) {
				return x.name + '=' + x.getAttribute( 'value' );
			} );
		}
		mine = words( form );
		Array.prototype.forEach.call( fresh.querySelectorAll( 'form' ), function ( f ) {
			var n = words( f ).filter( function ( x ) {
				return mine.indexOf( x ) > -1;
			} ).length;
			if ( n > most ) {
				most = n;
				best = f;
			}
		} );
		return whole && most < mine.length ? null : best; // whole: not one hidden word may differ
	}
	/**
	 * What the site has stored now is what a field is compared with. good: all was kept, so the fields show it too. A form with the marks of the
	 * look block (nsat_save_seen) comes back with his choice and with what was changed in another tab meanwhile: it is shown as it came.
	 */
	function settled( form, fresh, good ) {
		var same = twin( form, fresh );
		good = good || !! ( same && same.querySelector( '[data-nsat-seen]' ) );
		same = same || fresh;
		Array.prototype.forEach.call( form.querySelectorAll( 'input[name], select[name], textarea[name]' ), function ( a ) {
			var many = 'checkbox' === a.type || 'radio' === a.type;
			// A hidden word has come with its own form already.
			var b = 'hidden' === a.type ? null : Array.prototype.filter.call( same.querySelectorAll( a.tagName + '[name]' ), function ( x ) {
				return x.name === a.name && x.type === a.type && ( ! many || x.value === a.value );
			} )[ 0 ];
			if ( ! b || kept( a ) || a.closest( '[data-nsat-keep], [data-nsat-field]' ) || 'password' === a.type ) {
				return;
			}
			var typed_ = a.value;
			if ( many ) {
				var on = a.checked;
				a.defaultChecked = b.defaultChecked;
				a.checked = good ? b.checked : on;
			} else if ( 'SELECT' === a.tagName ) {
				Array.prototype.forEach.call( a.options, function ( o, i ) {
					o.defaultSelected = !! b.options[ i ] && b.options[ i ].defaultSelected;
				} );
				a.value = good ? b.value : typed_;
			} else {
				a.defaultValue = b.defaultValue;
				a.value = good ? b.value : typed_;
			}
		} );
	}
	function live( root, fresh ) {
		Array.prototype.forEach.call( root.querySelectorAll( '[data-nsat-live]' ), function ( n ) {
			var y = fresh.querySelector( '[data-nsat-live="' + n.getAttribute( 'data-nsat-live' ) + '"]' );
			if ( y && n.textContent !== y.textContent ) {
				n.textContent = y.textContent;
			}
		} );
	}

	/* ------------------------------------------------------------ the press */

	/** Is this the page where one signs in? */
	function door( url ) {
		return /\/wp-login\.php$/.test( new URL( url, w.location.href ).pathname );
	}
	/**
	 * Why the site did not take the press: { why: 'out' | 'old' | '', text }. Asked is the site itself: this very page is opened anew in the background.
	 *
	 * @param {Object} e    { status, html, out }: what came instead of the page.
	 * @param {Object} init What was sent. Its nonce is not on the new page any more → the old page is the reason; it is still there → the words of the site.
	 */
	function cause( root, e, init ) {
		var none = { why: '' };
		if ( ! e || ( ! e.out && ! e.status ) ) { // no answer at all
			return Promise.resolve( none );
		}
		if ( e.out ) {
			return Promise.resolve( { why: 'out' } );
		}
		return w.fetch( root.nsatAt || w.location.href, { credentials: 'same-origin' } ).then( function ( r ) {
			var page = 403 === e.status ? new w.DOMParser().parseFromString( e.html || '', 'text/html' ).querySelector( '.wp-die-message, #error-page' ) : null;
			if ( door( r.url ) ) {
				return { why: 'out' };
			}
			if ( ! r.ok || ! page ) {
				return none;
			}
			return r.text().then( function ( html ) {
				var sent = [];
				if ( init && init.body instanceof w.FormData ) {
					init.body.forEach( function ( value, name ) {
						if ( /nonce/i.test( name ) && 'string' === typeof value ) {
							sent.push( value );
						}
					} );
				}
				return page.querySelector( 'a[href]' ) || ( sent.length && ! sent.some( function ( x ) {
					return html.indexOf( x ) > -1;
				} ) ) ? { why: 'old' } : { why: 'said', text: page.textContent.trim().slice( 0, 400 ) };
			} );
		} ).catch( function () {
			return none;
		} );
	}

	function sorry( root, pressed, sent, calm, is ) {
		var p = d.createElement( 'div' );
		var a = d.createElement( 'a' );
		var q = d.createElement( 'p' );
		p.className = 'notice inline notice-error';
		p.setAttribute( 'data-nsat-told', '' );
		p.setAttribute( 'role', 'alert' );
		p.nsatNot = true;
		q.textContent = is && is.text ? is.text : is && is.why ? label( root, is.why, 'Your site did not accept this press. Reload the page and press again.' ) : sent ? label( root, 'unknown', 'The site did not answer, so we do not know whether this was saved. Your text is still here.' ) : label( root, 'noanswer', 'The site did not answer. Check the internet and press again.' );
		p.appendChild( q );
		if ( ( sent || ( is && is.why ) ) && ! ( is && is.text ) ) {
			a.href = w.location.href;
			a.className = 'button';
			a.setAttribute( 'data-nsat-away', '' );
			a.textContent = label( root, 'look', 'Reload the page and look' );
			p.appendChild( a );
		}
		Array.prototype.forEach.call( root.querySelectorAll( '[data-nsat-told]' ), function ( x ) {
			if ( calm && ! ( pressed && pressed.closest( 'form' ) && x.closest( 'form' ) === pressed.closest( 'form' ) ) ) {
				return; // he has not read it yet
			}
			if ( x.nsatNot || ! ( x.closest( '.nsat-stay-row' ) || x.contains( pressed ) ) ) {
				x.remove();
			}
		} );
		var row = pressed && pressed.closest( 'td' );
		if ( row ) {
			row.appendChild( p );
		} else if ( pressed && root.contains( pressed ) ) { // where he pressed, not at the end of a long form
			place( p, pressed, null, root, null );
		} else {
			root.appendChild( p );
		}
		root.dispatchEvent( new CustomEvent( 'nsat-sorry', { bubbles: true } ) );
	}

	var line = []; // presses that wait until the site has answered the one before
	var deeds = 0; // how many times something was asked: a page read before the last of them is an old one

	function busyWords( root, pressed ) {
		var from = pressed && pressed.closest( '[data-nsat-works]' );
		return from && from.getAttribute( 'data-nsat-works' ) ? from.getAttribute( 'data-nsat-works' ) : label( root, 'works', 'One moment…' );
	}
	/** Pressed while the site still answers another press: the button works at once, the deed is done right after that one. */
	function wait( root, url, init, pressed ) {
		if ( pressed && ( pressed === root.nsatBusy || line.some( function ( x ) {
			return x.pressed === pressed;
		} ) ) ) {
			return Promise.resolve( false ); // the same button again: it is being done
		}
		return new Promise( function ( ok ) {
			line.push( { root: root, url: url, init: init, pressed: pressed, form: pressed && pressed.closest( 'form' ), ok: ok, free: works( pressed, busyWords( root, pressed ) ) } );
		} );
	}
	/** Before an answer is put in the waiting buttons stand as they are on the page, or they would be redrawn half. */
	function loose() {
		line.forEach( function ( x ) {
			x.free();
		} );
	}
	/** The next of the waiting ones; the others look busy again. */
	function next() {
		var one = line.shift();
		var now;
		if ( ! one ) {
			return;
		}
		if ( one.pressed && ! one.pressed.isConnected && one.form ) { // its row was drawn anew meanwhile: the same form there
			now = one.form.isConnected ? one.form : twin( one.form, one.root, true );
			one.pressed = now ? Array.prototype.filter.call( now.querySelectorAll( 'button, input[type=submit]' ), function ( b ) {
				return b.name === one.pressed.name && b.value === one.pressed.value;
			} )[ 0 ] || now.querySelector( 'button, input[type=submit]' ) : null;
		}
		now = one.pressed && one.pressed.closest( 'form' );
		if ( now && one.init && one.init.body instanceof w.FormData ) { // what he pressed, with the marks the site gave meanwhile
			Array.prototype.forEach.call( now.querySelectorAll( '[data-nsat-seen], input[type=hidden][name="_wpnonce"]' ), function ( x ) {
				if ( one.init.body.has( x.name ) ) {
					one.init.body.set( x.name, x.value );
				}
			} );
		}
		run( one.root, one.url, one.init, one.pressed, true ).then( one.ok );
		line.forEach( function ( x ) {
			if ( x.pressed && x.pressed.isConnected ) {
				x.free = works( x.pressed, busyWords( x.root, x.pressed ) );
			}
		} );
	}
	function go( url, init, pressed ) {
		var root = rootOf( pressed ) || d.querySelector( '[data-nsat-stay]' );
		if ( ! root ) {
			return Promise.resolve( false );
		}
		return root.nsatBusy ? wait( root, url, init, pressed ) : run( root, url, init, pressed, false );
	}
	/** calm: it has waited, so he has not read the answer of before yet. */
	function run( root, url, init, pressed, calm ) {
		var post = init && 'POST' === init.method;
		var from = pressed && pressed.closest( '[data-nsat-works]' );
		var free = works( pressed, busyWords( root, pressed ) );
		var longer = from && from.getAttribute( 'data-nsat-longer' );
		var late = longer ? w.setTimeout( function () {
			if ( pressed.lastChild && root.nsatBusy ) {
				pressed.lastChild.nodeValue = longer;
			}
		}, 6000 ) : 0;
		root.nsatBusy = pressed || true;
		deeds++;
		return w.fetch( url, Object.assign( { credentials: 'same-origin' }, init || {} ) ).then( function ( r ) {
			if ( door( r.url ) ) {
				throw { out: true };
			}
			if ( ! r.ok ) {
				return r.text().then( function ( html ) {
					throw { status: r.status, html: html };
				} );
			}
			if ( ! here( root, r.url ) ) { // the deed ends on another screen: go there
				w.location.href = r.url;
				return new Promise( function () {} );
			}
			return r.text();
		} ).then( function ( html ) {
			root.nsatBusy = false;
			w.clearTimeout( late );
			free();
			loose();
			if ( ! answer( root, html, pressed, post, calm ) ) {
				throw new Error( 'page' );
			}
			return true;
		} ).catch( function ( e ) {
			return cause( root, e, init ).then( function ( is ) {
				root.nsatBusy = false;
				w.clearTimeout( late );
				free();
				loose();
				sorry( root, pressed, post, calm, is );
				return false;
			} );
		} ).then( function ( ok ) {
			next();
			return ok;
		} );
	}

	d.addEventListener( 'click', function ( e ) {
		var it = e.target.closest ? e.target.closest( 'button, a[href], summary, label' ) : null;
		if ( it && rootOf( it ) ) {
			last = it;
		}
	}, true );

	w.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		var root = rootOf( form );
		var by = e.submitter || form.querySelector( '[type=submit], button:not([type])' );
		if ( e.defaultPrevented || ! root || form.closest( '[data-nsat-away]' ) || 'post' !== String( form.getAttribute( 'method' ) ).toLowerCase() || ! w.fetch || ! w.DOMParser ) {
			return;
		}
		var to = new URL( form.getAttribute( 'action' ) || w.location.href, w.location.href );
		if ( to.origin !== w.location.origin || ! ( here( root, to.href ) || /\/(admin-post|options)\.php$/.test( to.pathname ) ) ) {
			return;
		}
		e.preventDefault();
		go( to.href, { method: 'POST', body: new w.FormData( form, e.submitter ) }, by );
	} );

	w.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
		var root = rootOf( a );
		if ( e.defaultPrevented || ! root || a.target || a.closest( '.nav-tab-wrapper, [data-nsat-away]' ) || '#' === a.getAttribute( 'href' ).charAt( 0 ) || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || ! here( root, a.href ) || ! w.fetch ) {
			return;
		}
		var to = new URL( a.href );
		var at = to.hash ? d.getElementById( to.hash.slice( 1 ) ) : null;
		var from = a.closest( '[data-nsat-from]' );
		if ( at && ! from && [ 'page', 'tab' ].concat( Array.from( to.searchParams.keys() ) ).every( function ( k ) {
			return 'page' === k || 'tab' === k;
		} ) ) { // a part of this very page: go to it, open it
			e.preventDefault();
			show( at, a );
			return;
		}
		if ( ! from && ! a.hasAttribute( 'data-nsat-here' ) ) {
			return; // a view of its own: the ordinary way
		}
		e.preventDefault();
		turn( root, a.href, a, from );
	} );

	/** Another portion of a list, or another view of it, in the place of the old one. */
	function turn( root, url, a, from ) {
		var holder = from || root;
		var before = holder.nsatAt || ( from ? from.getAttribute( 'data-nsat-from' ) : w.location.href );
		var y = w.scrollY;
		go( url, {}, a ).then( function ( ok ) {
			var hash = new URL( url, w.location.href ).hash;
			var list = from && root.contains( from ) ? from : ( hash ? d.getElementById( hash.slice( 1 ) ) : null );
			if ( ! ok ) {
				return;
			}
			holder.nsatAt = url;
			if ( list ) { // it begins at its top
				w.scrollTo( 0, w.scrollY + list.getBoundingClientRect().top - 60 );
			}
			way( function () {
				go( before, {}, from ? from.querySelector( '[data-nsat-part]' ) : null ).then( function ( ok ) {
					if ( ok ) {
						holder.nsatAt = before;
						w.scrollTo( 0, y );
					}
				} );
			} );
		} );
	}

	/* ------------------------------------------------------------ the way back from every press */

	var ways = []; // what the Back arrow of the browser takes back, the newest last: { at, back, spent, guard }
	var here_ = ( w.history.state && w.history.state.nsatStay ) || 0; // which step of this page the browser stands at
	var quiet = 0; // steps back made by ourselves
	var later = []; // steps that wait until those are over

	function push( one ) {
		if ( quiet ) {
			later.push( one );
			return;
		}
		one.at = ++here_;
		ways.push( one );
		w.history.scrollRestoration = 'manual'; // the place of the eye is ours: the browser would jump to another one
		w.history.pushState( { nsatStay: here_ }, '' );
	}
	/** Steps he has taken back himself are taken out of the browser too, so that its arrow never does nothing. */
	function settle() {
		var to = here_;
		if ( quiet ) { // the browser is still on its way back: the rest when it has come, else both ways are added up and he is thrown off the page
			return;
		}
		while ( ways.length && ways[ ways.length - 1 ].spent ) {
			to = ways.pop().at - 1;
		}
		if ( to < here_ ) {
			quiet++;
			w.history.go( to - here_ );
		}
	}
	w.addEventListener( 'pagehide', function () {
		w.history.scrollRestoration = 'auto'; // he comes back from another page to where he was
	} );
	w.addEventListener( 'popstate', function ( e ) {
		var now = ( e.state && e.state.nsatStay ) || 0;
		var mine = quiet > 0;
		var was = here_;
		here_ = now;
		if ( mine ) {
			quiet--;
			settle();
		} else if ( now < was ) {
			while ( ways.length && ways[ ways.length - 1 ].at > now ) {
				var one = ways.pop();
				if ( ! one.spent ) {
					one.spent = true;
					one.back();
				}
			}
			settle();
		}
		while ( ! quiet && later.length ) {
			one = later.shift();
			if ( ! one.spent ) {
				push( one );
			}
		}
	} );
	function way( back ) {
		var one = { back: back, spent: false };
		push( one );
		return {
			over: function () {
				if ( ! one.spent ) {
					one.spent = true;
					settle();
				}
			}
		};
	}
	/** Something was written on the site. The arrow never writes by itself: it brings him to the place, where the button that takes it back is. */
	function guard( node ) {
		var one = ways[ ways.length - 1 ];
		function back() {
			var at = node.isConnected && node.getClientRects().length ? node : null;
			if ( ! at ) {
				return;
			}
			var r = at.getBoundingClientRect();
			if ( r.top < 60 || r.bottom > w.innerHeight ) {
				at.scrollIntoView( { block: 'center' } );
			}
			( at.querySelector( 'button, a[href]' ) || at ).focus( { preventScroll: true } );
		}
		if ( one && one.guard && ! one.spent ) {
			one.back = back; // one step for all that was written one after another
			return;
		}
		push( { back: back, spent: false, guard: true } );
	}

	/** Go to a part of this page. from: what was pressed, he comes back to exactly this place. */
	function show( at, from ) {
		from = from || last;
		var y = w.scrollY;
		var top = from && from.isConnected ? from.getBoundingClientRect().top : 0;
		var part = at.matches( 'section, details' ) ? at : at.closest( 'section' ) || at;
		var head = part.querySelector( 'h2, h3, summary' );
		var root = rootOf( at );
		var up = null;
		var step = null;
		reach( at );
		if ( ! root || ! from || ! w.history.pushState ) {
			return;
		}
		if ( part.nsatUp ) { // he came here before by another button
			part.nsatUp();
		}
		up = d.createElement( 'button' );
		up.type = 'button';
		up.className = 'nsat-stay-up';
		up.setAttribute( MARK, '' );
		up.textContent = '\u2191 ' + label( root, 'up', 'Back' );
		if ( head && 'SUMMARY' !== head.tagName ) {
			head.insertAdjacentElement( 'beforebegin', up );
		} else {
			part.parentNode.insertBefore( up, part );
			up.scrollIntoView( { block: 'start' } );
		}
		function gone() {
			up.remove();
			part.nsatUp = null;
			if ( step ) {
				step.over();
			}
		}
		function back() {
			gone();
			if ( from.isConnected && from.getClientRects().length ) {
				w.scrollBy( 0, from.getBoundingClientRect().top - top );
				from.focus( { preventScroll: true } );
			} else {
				w.scrollTo( 0, y );
			}
		}
		part.nsatUp = gone;
		up.addEventListener( 'click', back );
		step = way( back );
	}
	function reach( at ) {
		var box = at.closest( 'details' );
		while ( box ) {
			box.open = true;
			box = box.parentNode.closest( 'details' );
		}
		if ( 'DETAILS' === at.tagName ) {
			at.open = true;
		}
		at.scrollIntoView( { block: 'start' } );
		at.tabIndex = at.tabIndex < 0 ? -1 : at.tabIndex;
		at.focus( { preventScroll: true } );
	}

	/* ------------------------------------------------------------ a list that is fetched when it is opened */

	d.addEventListener( 'toggle', function ( e ) {
		var box = e.target;
		var root = rootOf( box );
		if ( ! root || ! box.open || ! box.hasAttribute( 'data-nsat-from' ) || box.querySelector( '[data-nsat-part]' ) || box.nsatBusy ) {
			return;
		}
		var wait = d.createElement( 'p' );
		wait.className = 'nsat-stay-wait';
		wait.setAttribute( 'role', 'status' );
		wait.appendChild( bars() );
		wait.appendChild( d.createTextNode( label( root, 'opens', 'Opening the list…' ) ) );
		box.querySelector( 'summary' ).insertAdjacentElement( 'afterend', wait );
		box.nsatBusy = true;
		w.fetch( box.getAttribute( 'data-nsat-from' ), { credentials: 'same-origin' } ).then( function ( r ) {
			return r.ok ? r.text() : Promise.reject();
		} ).then( function ( html ) {
			var part = new w.DOMParser().parseFromString( html, 'text/html' ).querySelector( '[data-nsat-part]' );
			if ( ! part ) {
				return Promise.reject();
			}
			wait.replaceWith( d.importNode( part, true ) );
			root.dispatchEvent( new CustomEvent( 'nsat-stay', { bubbles: true, detail: {} } ) );
		} ).catch( function () {
			wait.textContent = label( root, 'noanswer', 'The site did not answer. Check the internet and press again.' );
			box.addEventListener( 'toggle', function gone() {
				wait.remove();
				box.removeEventListener( 'toggle', gone );
			} );
		} ).then( function () {
			box.nsatBusy = false;
		} );
	}, true );

	/* ------------------------------------------------------------ the screen is shown when it is finished */

	var pending = 1;
	function drawn() {
		if ( --pending ) {
			return;
		}
		var root = d.querySelector( '[data-nsat-wait]' );
		var aim = w.location.hash.length > 1 ? d.getElementById( w.location.hash.slice( 1 ) ) : null;
		if ( ! root ) {
			return;
		}
		root.removeAttribute( 'data-nsat-wait' );
		if ( aim && root.contains( aim ) ) {
			reach( aim );
		}
	}
	function until( promise ) {
		var over = false;
		function end() {
			if ( ! over ) {
				over = true;
				drawn();
			}
		}
		pending++;
		w.setTimeout( end, 25000 );
		promise.then( end, end );
		return promise;
	}
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', function () {
			w.setTimeout( drawn, 0 );
		} );
	} else {
		w.setTimeout( drawn, 0 );
	}

	/** Nobody has pressed: the page takes what is new. He pressed meanwhile → this page is an old one, it is read again after his press. */
	function refresh() {
		var root = d.querySelector( '[data-nsat-stay]' );
		var url = new URL( root.nsatAt || w.location.href, w.location.href );
		var before = deeds;
		if ( root.nsatBusy ) {
			return new Promise( function ( ok ) {
				w.setTimeout( ok, 200 );
			} ).then( refresh );
		}
		return w.fetch( url.href, { credentials: 'same-origin' } ).then( function ( r ) {
			return r.text();
		} ).then( function ( html ) {
			return before === deeds && ! root.nsatBusy ? answer( root, html, null, true, true ) : refresh();
		} );
	}

	w.NsatStay = {
		go: go,
		hold: steady,
		show: show,
		way: way,
		guard: guard,
		until: until,
		refresh: refresh,
		bars: bars,
		works: works,
		version: '1.5.0'
	};
}( window, document ) );
