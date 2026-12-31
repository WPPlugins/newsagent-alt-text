/**
 * Newsagent Alt Text - the list of pictures without a description: tick all, the button that says how many, work in parts.
 * Without JavaScript the same form saves the ticked pictures of one page.
 *
 * What is ticked is what is described: every picture sent comes back with what happened to it, and the screen says the sum.
 */
( function () {
	'use strict';
	var cfg = window.nsatLibrary;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	var t = cfg.t;
	var PART = parseInt( t.part, 10 ) || 25; // WordPress hands numbers over as text
	var num = new Intl.NumberFormat( cfg.lang );
	var form = null;
	var chosen = {}; // id => true
	var all = false; // «Tick all»: also the pictures that are not on this screen yet
	var busy = false;
	var asks = {}; // group => words of its search field
	var add = null;
	var undo = null;
	var line = null;
	var every = null;
	var his = {}; // id => true: described by him in the card while the plugin is at work; what the site says of it is older
	var last = null; // what the last press did: { ids, gone }
	var whole = { named: 0, blank: 0 }; // pictures of each group on the whole site

	function each( list, act ) {
		Array.prototype.forEach.call( list, act );
	}
	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		node.className = cls || '';
		if ( undefined !== text ) {
			node.textContent = text;
		}
		return node;
	}

	// The button whose press is being answered: while the site works, bars run in it.
	var pressed = null;

	function press( node, act ) {
		pressed = node;
		act();
		pressed = null;
	}

	function send( action, data ) {
		var body = new URLSearchParams( data || {} );
		var over = pressed ? window.NsatStay.works( pressed, t.busy ) : function () {};
		body.set( 'action', 'nsat_' + action );
		body.set( 'nonce', cfg.nonce );
		return fetch( cfg.url, { method: 'POST', credentials: 'same-origin', body: body } ).then( window.nsatAnswer ).then( function ( json ) {
			over();
			return json;
		} ).catch( function ( e ) {
			over();
			throw e;
		} );
	}

	/** The true cause in words, or these words when nothing more is known. */
	function cause( why, usual ) {
		if ( why && why.said ) { // the site has named the letters it cannot keep
			return why.said;
		}
		why = why && why.why ? why.why : why;
		return -1 !== [ 'old', 'out', 'right', 'code', 'empty' ].indexOf( why ) ? t[ why ] : usual;
	}

	// Seconds for one picture: a careful guess, and once the site has worked here, its own measure.
	var pace = 0.1;

	/** How long a work with so many pictures takes; less than a minute is not worth a word. */
	function lasts( forms, n ) {
		var m = n * pace / 60;
		return m < 0.75 ? '' : ' ' + of( forms, Math.round( m ) );
	}

	function fill( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var next = 0;
		return text.replace( /%(?:(\d+)\$)?s/g, function ( m, n ) {
			return num.format( args[ n ? n - 1 : next++ ] );
		} );
	}
	// A text with a number has 200 forms: they repeat by the last two digits.
	function of( forms, n ) {
		return fill( forms[ n < 200 ? n : 100 + n % 100 ], n );
	}

	/* ---- choosing ---- */

	function tickOf( card ) {
		return card.querySelector( 'input[name="ids[]"]' );
	}
	function waits() {
		return form.querySelectorAll( '.nsat-item:not([data-done])' );
	}
	/** Pictures on this screen that are not ticked: one being written by hand is not ticked either. */
	function not() {
		var out = {};
		each( waits(), function ( card ) {
			var tick = tickOf( card );
			if ( ! tick || tick.disabled || ! tick.checked ) {
				out[ card.getAttribute( 'data-id' ) ] = true;
			}
		} );
		return out;
	}
	function total() {
		return Number( form.getAttribute( 'data-total' ) );
	}
	function count() {
		return all ? Math.max( 0, total() - Object.keys( not() ).length ) : Object.keys( chosen ).length;
	}

	/** What the bar says when it has nothing newer to say. */
	function say( text, kind, more ) {
		line.textContent = '';
		line.className = 'nsat-line' + ( kind ? ' is-' + kind : '' );
		var words = el( 'span', '' );
		[].concat( text ).forEach( function ( one, i, every_ ) { // a sum of several numbers: each on its own line
			words.appendChild( el( 'span', every_.length > 1 ? 'nsat-each' : '', one ) );
		} );
		line.appendChild( words );
		if ( more ) {
			line.appendChild( more );
		}
		line.nsatKind = kind || '';
		strip();
	}
	/** The bar under the list: with no button and no word in it, it is not there. */
	function strip() {
		line.closest( '.nsat-act' ).hidden = ! busy && add.hidden && undo.hidden && ! line.textContent.trim();
	}

	function draw() {
		if ( ! form ) {
			return;
		}
		var n = count();
		var of_ = total();
		var box = every.closest( 'label' );
		box.hidden = ! of_;
		every.disabled = busy;
		every.checked = n > 0 && n >= of_;
		every.indeterminate = n > 0 && n < of_;
		box.children[ 1 ].textContent = every.checked ? t.untick : of( t.every, of_ );
		box.children[ 2 ].textContent = n ? fill( t.chosen, n ) : '';
		if ( busy ) {
			return;
		}
		form.classList.toggle( 'is-over', ! of_ && ! asks.named );
		add.hidden = ! of_;
		add.disabled = ! n; // one thing ticks all, above the list; this one describes what is ticked
		box.classList.toggle( 'is-next', ! n );
		add.textContent = n ? of( t.many, n ) : t.first;
		if ( ! line.nsatKind ) { // an answer stays until he does something else
			say( n ? fill( t.chosen, n ) + lasts( t.long, n ).replace( /^ /, ' · ' ) : ( of_ ? t.none : ( asks.named ? '' : t.left ) ) );
		}
		undo.hidden = ! last || ! last.ids.length;
		if ( last ) {
			undo.textContent = of( last.gone ? t.bring : t.undo, last.ids.length );
		}
		strip();
	}

	function pick( on ) {
		all = on;
		chosen = {};
		each( waits(), function ( card ) {
			var tick = tickOf( card );
			if ( tick && ! tick.disabled ) {
				tick.checked = on;
				if ( on ) {
					chosen[ tick.value ] = true;
				}
			}
		} );
		line.nsatKind = '';
		draw();
	}

	/** How many pictures of a group are still without a description: the number in the heading follows every press. */
	function less( group, by ) {
		var more = document.querySelector( '[data-more="' + group + '"]' );
		whole[ group ] = Math.max( 0, whole[ group ] + by );
		if ( 'named' === group && form ) {
			form.setAttribute( 'data-total', Math.max( 0, total() + by ) );
		}
		if ( more ) {
			more.setAttribute( 'data-total', Math.max( 0, Number( more.getAttribute( 'data-total' ) ) + by ) );
		}
		numbers();
	}
	function numbers() {
		each( document.querySelectorAll( '[data-nsat-live="named"]' ), function ( n ) {
			n.textContent = num.format( whole.named );
			n.nextElementSibling.textContent = of( t.heads, whole.named );
		} );
		each( document.querySelectorAll( '[data-nsat-live="blank"]' ), function ( n ) {
			n.textContent = whole.blank ? num.format( whole.blank ) : '';
			n.nextElementSibling.textContent = whole.blank ? of( t.waits, whole.blank ) : t.left;
		} );
		window.NsatCards.set( 'nsat-named-part', { state: of( t.cardA, whole.named ), tone: whole.named ? 'work' : 'good' } );
		window.NsatCards.set( 'nsat-blank-part', { state: of( t.cardB, whole.blank ), tone: whole.blank ? 'work' : 'good' } );
	}

	/* ---- adding, part by part ---- */

	/** The button says how far the work is; it does not get smaller. */
	function bars( node, words ) {
		node.style.minWidth = node.style.minWidth || Math.ceil( node.getBoundingClientRect().width ) + 'px';
		node.textContent = '';
		node.appendChild( window.NsatStay.bars() );
		node.appendChild( document.createTextNode( words ) );
		node.setAttribute( 'aria-busy', 'true' );
	}
	function rest( node ) {
		node.removeAttribute( 'aria-busy' );
		node.style.minWidth = '';
	}

	function work( ids ) {
		var at = 0;
		var good = [];
		var had = 0;
		var cannot = 0;
		// sure: the site has said what became of every picture sent, so the rest is known to have none
		function over( text, sure ) {
			var said = [];
			var none = ids.length - good.length - had - cannot;
			busy = false;
			rest( add );
			if ( ! text ) {
				all = false;
				chosen = {};
			} else if ( all ) { // the rest stays ticked: what he sees is what goes on
				all = Object.keys( not() ).length < total();
			}
			last = { ids: good, gone: false };
			if ( good.length || ! text ) {
				said.push( fill( t.saved_n, good.length ) );
			}
			if ( had ) {
				said.push( fill( t.had, had ) );
			}
			if ( cannot ) {
				said.push( fill( t.cannot, cannot ) );
			}
			if ( text && sure && none > 0 ) {
				said.push( fill( t.unadded, none ) );
			}
			if ( text ) {
				said.push( text );
			}
			say( said, text ? 'bad' : 'good', good.length ? way( t.show, cfg.names ) : null );
			draw();
			again();
			window.NsatStay.guard( line.closest( '.nsat-act' ) );
		}
		( function part() {
			if ( at >= ids.length ) {
				over( '' );
				return;
			}
			var began = Date.now();
			bars( add, fill( t.adding, at, ids.length ) );
			say( t.stay + lasts( at ? t.togo : t.long, ids.length - at ) );
			send( 'fill_part', { ids: ids.slice( at, at + PART ).join( ',' ) } ).then( function ( r ) {
				function done( x, note ) {
					var card = document.querySelector( '#nsat-named .nsat-item[data-id="' + x[ 0 ] + '"]' );
					delete chosen[ x[ 0 ] ];
					if ( his[ x[ 0 ] ] ) {
						had++; // his own words stand there, and the card shows them already
						return false;
					}
					if ( card ) {
						written( card, x[ 1 ], NONE, true, note );
					} else {
						less( 'named', -1 );
					}
					return true;
				}
				( r.data.ids || [] ).forEach( function ( x ) {
					if ( done( x, t.met ) ) {
						good.push( x[ 0 ] );
					}
				} );
				( r.data.had || [] ).forEach( function ( x ) {
					if ( done( x, t.changed ) ) {
						had++;
					}
				} );
				cannot += ( r.data.not || [] ).length;
				if ( ! r.success ) {
					over( cause( r.data.why, t.refused ), true );
					return;
				}
				pace = ( Date.now() - began ) / 1000 / Math.min( PART, ids.length - at );
				at += PART;
				part();
			} ).catch( function ( e ) {
				over( cause( e, t.lost ), !! ( e && e.why ) ); // no answer at all: a part may be added, so no number is said
			} );
		}() );
	}

	function begin() {
		var n = count();
		if ( busy || ! n ) {
			return;
		}
		busy = true;
		his = {};
		undo.hidden = true;
		bars( add, fill( t.adding, 0, n ) );
		say( t.stay );
		if ( ! all ) {
			work( Object.keys( chosen ) );
			return;
		}
		var no = not();
		function stop( text ) {
			busy = false;
			rest( add );
			say( text, 'bad' );
			draw();
		}
		send( 'ids', { q: asks.named || '' } ).then( function ( r ) {
			var ids = r.success ? r.data.ids : [];
			if ( ! r.success ) {
				stop( cause( r.data.why, t.lost ) );
				return;
			}
			if ( ids.length !== total() ) { // the number he saw on the button is not true any more
				less( 'named', ids.length - total() );
				stop( t.numbers );
				return;
			}
			work( ids.filter( function ( id ) {
				return ! no[ id ];
			} ) );
		}, function ( e ) {
			stop( cause( e, t.lost ) );
		} );
	}

	/** «Put it back as it was» beside the result, and «Bring back» after it: all that this press did, part by part. */
	function turn() {
		var op = last.gone ? 'back' : 'remove';
		var ids = last.ids.slice();
		var words = last.gone ? t.giving : t.taking;
		var done = [];
		var texts = [];
		var kept = 0;
		var at = 0;
		if ( busy ) {
			return;
		}
		busy = true;
		add.disabled = true;
		say( t.stay );
		function over( cut ) {
			busy = false;
			add.disabled = false;
			rest( undo );
			if ( ! cut ) {
				last = { ids: done, gone: 'remove' === op };
			} else { // the rest can be pressed again
				last = { ids: ids.filter( function ( id ) {
					return -1 === done.indexOf( id );
				} ), gone: 'back' === op };
			}
			say( fill( 'remove' === op ? t.undone : t.brought, done.length ) + ( kept ? ' ' + fill( t.kept, kept ) : '' ) + ( cut ? ' ' + cut : '' ), cut ? 'bad' : 'good' );
			follow( op, done, texts );
			draw();
			again();
			undo.focus( { preventScroll: true } );
			window.NsatStay.guard( undo );
		}
		( function part() {
			var now = ids.slice( at, at + PART );
			if ( ! now.length ) {
				over( '' );
				return;
			}
			var began = Date.now();
			say( t.stay + lasts( at ? t.togo : t.long, ids.length - at ) );
			bars( undo, fill( words, at, ids.length ) );
			send( 'made', { op: op, ids: now.join( ',' ) } ).then( function ( r ) {
				if ( ! r.success ) {
					over( cause( r.data.why, t.norest ) );
					return;
				}
				done = done.concat( r.data.done );
				texts = texts.concat( r.data.words || [] );
				kept += r.data.kept.length;
				if ( r.data.left ) { // the database has refused so many
					over( t.norest );
					return;
				}
				pace = ( Date.now() - began ) / 1000 / now.length;
				at += now.length;
				part();
			} ).catch( function ( e ) {
				over( cause( e, t.cut ) );
			} );
		}() );
	}

	/** It leads to the tab with all descriptions. */
	function way( words, url ) {
		var a = el( 'a', '', words );
		a.href = url;
		return a;
	}

	/* ---- the number of all descriptions follows every press ---- */

	function again() {
		var body = new URLSearchParams( { action: 'nsat_all', nonce: cfg.nonce, op: 'list', by: 'all', from: 0, size: 0 } );
		fetch( cfg.url, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json();
		} ).then( function ( r ) {
			var n = r.success ? r.data.counts.all : null;
			if ( null === n ) {
				return;
			}
			window.NsatCards.set( 'all', { state: of( t.cardC, n ) } );
			each( document.querySelectorAll( '.nsat-go a[href^="' + cfg.all + '"]' ), function ( a ) {
				a.textContent = fill( t.every_n, n ) + ' \u2192';
			} );
		} ).catch( function () {} );
	}

	/** Removed or brought back beside the result: the cards and the numbers above say the same. */
	function follow( op, ids, words ) {
		var away = 0;
		ids.forEach( function ( id, i ) {
			var card = document.querySelector( '.nsat-item[data-id="' + id + '"]' );
			if ( ! card ) {
				away++;
			} else if ( 'remove' === op && card.hasAttribute( 'data-done' ) ) {
				entire( card, '', true );
			} else if ( 'back' === op && ! card.hasAttribute( 'data-done' ) ) {
				written( card, words[ i ], NONE, true, t.met );
			}
		} );
		if ( away ) {
			recount();
		}
	}
	/** The true numbers from the site; a part that was not here comes, one that is over goes. */
	function recount() {
		window.NsatStay.refresh().then( function () {
			each( [ 'named', 'blank' ], function ( group ) {
				var list = document.getElementById( 'nsat-' + group );
				if ( list && list.nsatFresh ) {
					list.nsatFresh();
				}
			} );
		} ).catch( function () {} );
	}

	/* ---- a person writes in the card itself ---- */

	// The words of a description as the site has them: { text, mark, seal }. The mark says whether they are still the same ones there;
	// with the seal the old words come back letter for letter.
	var NONE = { text: '', mark: '', seal: '' };

	function button( text, cls, on ) {
		var node = el( 'button', 'button ' + ( cls || '' ), text );
		node.type = 'button';
		node.addEventListener( 'click', function ( e ) {
			if ( 'true' === node.getAttribute( 'aria-busy' ) ) {
				return;
			}
			press( node, function () {
				on( e );
			} );
		} );
		return node;
	}

	// Our one text field: microphone, bin, «Bring the text back» (assets/field of the free part). What was typed survives a reload.
	function made( id ) {
		var root = document.getElementById( 'nsat-field' ).content.firstElementChild.cloneNode( true );
		root.querySelector( 'textarea' ).id = 'nsat-w-' + id;
		root.setAttribute( 'data-keep', 'alt-' + id );
		return root;
	}

	// open: the field stands there from the start; else it can be closed again.
	function field( card, text, base, open ) {
		var offer = card.querySelector( '.nsat-offer' );
		var tick = tickOf( card );
		var box = el( 'div', 'nsat-write' );
		var other = el( 'p', 'nsat-text' );
		var label = el( 'label', '', t.ask );
		var root = made( card.getAttribute( 'data-id' ) );
		var area = root.querySelector( 'textarea' );
		var note = el( 'p', 'nsat-note' );
		var row = el( 'p', 'nsat-row' );
		var step = null;
		label.htmlFor = area.id;
		area.defaultValue = area.value = text; // the field keeps for a reload only what he types himself
		note.setAttribute( 'role', 'status' );
		other.hidden = true;
		var save = button( t.save, open && form ? '' : 'button-primary', function () {
			// First the microphone off and the last spoken words in, then the text is taken.
			window.NsatField.get( root ).finish().then( function ( words ) {
				press( save, function () {
					keep( words );
				} );
			} );
		} );
		/** The field is not there any more, by whatever button. */
		card.nsatShut = function () {
			var now = tickOf( card ) || tick;
			card.nsatShut = null;
			card.nsatMet = null;
			box.remove();
			card.classList.remove( 'is-writing' );
			if ( now ) {
				now.disabled = false;
			}
			if ( step ) {
				step.over();
			}
			writing();
		};
		/** The description of the picture has changed under the open field: what is typed stays, the new words stand above it. */
		card.nsatMet = function ( now, why ) {
			base = now;
			other.textContent = now.text;
			other.hidden = ! now.text;
			note.textContent = why;
		};
		function keep( words ) {
			var sent = words.trim();
			if ( ! sent ) {
				note.textContent = t.empty;
				area.focus();
				return;
			}
			send( 'write', { id: card.getAttribute( 'data-id' ), text: sent, mark: base.mark } ).then( function ( r ) {
				if ( 'changed' === r.data.why ) {
					base = r.data;
					other.textContent = base.text;
					other.hidden = false;
					note.textContent = t.changed;
					return;
				}
				if ( ! r.success ) {
					note.textContent = cause( r.data, t.nosave );
					return;
				}
				if ( busy ) {
					his[ card.getAttribute( 'data-id' ) ] = true;
				}
				window.NsatField.get( root ).saved( words );
				if ( area.value.trim() !== sent ) {
					base = r.data; // written on while the first text was on its way: the field stays
					note.textContent = t.saved;
					return;
				}
				written( card, r.data, base );
				if ( last && r.data.text !== base.text ) { // his own words: the bar cannot take them back
					last.ids = last.ids.filter( function ( id ) {
						return String( id ) !== card.getAttribute( 'data-id' );
					} );
					draw();
				}
				again();
			} ).catch( function ( e ) {
				note.textContent = cause( e, t.nosave );
			} );
		}
		row.appendChild( save );
		if ( ! open ) {
			row.appendChild( button( t.cancel, '', function () {
				card.nsatShut();
				offer.hidden = false;
				offer.querySelector( 'a, button' ).focus( { preventScroll: true } );
				draw();
			} ) );
		}
		[ other, label, root, row, note ].forEach( function ( x ) {
			box.appendChild( x );
		} );
		if ( tick ) { // he writes it himself: the proposed description is not added
			tick.checked = false;
			tick.disabled = true;
			delete chosen[ tick.value ];
		}
		offer.hidden = true;
		card.querySelector( '.nsat-body' ).appendChild( box );
		window.NsatField.start( box );
		if ( ! open ) {
			card.classList.add( 'is-writing' );
			writing();
			area.focus( { preventScroll: true } );
			step = window.NsatStay.way( function () {
				if ( card.nsatShut ) {
					card.nsatShut();
					offer.hidden = false;
					draw();
				}
			} );
			draw();
		}
	}
	/** While a card is open for writing, the bar below does not lie over its buttons. */
	function writing() {
		if ( form ) {
			form.classList.toggle( 'is-writing', !! form.querySelector( '.nsat-item.is-writing' ) );
		}
	}

	function groupOf( card ) {
		return card.parentNode && 'nsat-named' === card.parentNode.id ? 'named' : 'blank';
	}

	/** The card as it came from the site: the proposal, «It fits» without a tick, «I will write it myself». calm: not by a press in this card. */
	function entire( card, said, calm ) {
		var offer = card.querySelector( '.nsat-offer' );
		var open = !! calm && !! card.nsatShut && ! card.nsatOpen; // he is writing in it: the field stays
		var tick;
		if ( card.nsatShut && ! open ) {
			card.nsatShut();
		}
		offer.textContent = '';
		card.nsatWas.forEach( function ( x ) {
			offer.appendChild( x );
		} );
		card.nsatWas = null;
		card.style.minHeight = '';
		if ( card.hasAttribute( 'data-done' ) ) {
			card.removeAttribute( 'data-done' );
			less( groupOf( card ), 1 );
		}
		tick = tickOf( card );
		if ( tick ) {
			tick.checked = false;
			tick.disabled = open;
		}
		offer.hidden = open;
		if ( open ) {
			card.nsatMet( NONE, said || t.gone );
			said = '';
		}
		if ( card.nsatOpen ) {
			field( card, '', NONE, true );
		}
		each( card.querySelectorAll( '.nsat-told' ), function ( x ) {
			x.remove();
		} );
		if ( said ) {
			said = el( 'p', 'nsat-ok nsat-told', said );
			said.setAttribute( 'role', 'status' );
			card.querySelector( '.nsat-body' ).appendChild( said );
		}
		draw();
	}

	// The card stays where it is, as high as it was, and shows what is stored; it no longer takes part in «Tick all».
	// calm: not by a press in this card. If he is writing in it, the field and his words stay open, and the note says what has happened.
	function written( card, now, before, calm, note ) {
		var text = now.text;
		var open = !! calm && !! card.nsatShut;
		var offer = card.querySelector( '.nsat-offer' );
		var tick = tickOf( card );
		var wrote = !! card.nsatShut; // the big field goes away: the card gets as low as what is in it
		var tall = wrote ? 0 : card.getBoundingClientRect().height;
		if ( ! text && card.nsatWas ) {
			entire( card, t.gone, calm );
			if ( ! calm ) {
				card.querySelector( '.nsat-body button, .nsat-body .nsat-row a, .nsat-body input' ).focus( { preventScroll: true } );
			}
			return;
		}
		if ( tick ) {
			tick.disabled = false;
			delete chosen[ tick.value ];
		}
		if ( card.nsatShut && ! open ) {
			card.nsatShut();
		}
		each( card.querySelectorAll( '.nsat-told' ), function ( x ) {
			x.remove();
		} );
		if ( ! card.nsatWas ) {
			card.nsatWas = Array.prototype.slice.call( offer.childNodes );
		}
		card.style.minHeight = tall ? tall + 'px' : '';
		if ( ! card.hasAttribute( 'data-done' ) ) {
			less( groupOf( card ), -1 );
			card.setAttribute( 'data-done', '' );
		}
		offer.textContent = '';
		var words = el( 'p', 'nsat-text', text );
		words.dir = 'auto';
		offer.appendChild( words );
		var said = el( 'p', 'nsat-ok', t.saved );
		offer.appendChild( said );
		function refuse( text ) {
			said.textContent = text;
			said.className = 'nsat-ok is-bad';
		}
		var row = el( 'p', 'nsat-row' );
		row.appendChild( button( t.change, '', function () {
			field( card, now.text, now, false );
		} ) );
		if ( before && before.text !== text ) {
			row.appendChild( button( t.aswas, '', function () {
				send( 'write', { id: card.getAttribute( 'data-id' ), text: before.text, seal: before.seal, mark: now.mark, back: 1 } ).then( function ( r ) {
					if ( ! r.success && 'changed' === r.data.why && r.data.text ) { // somebody has written another text: it stays, and it is shown
						written( card, r.data );
						return;
					}
					if ( ! r.success ) {
						refuse( cause( r.data.why, t.goneno ) );
						return;
					}
					written( card, r.data );
					if ( last ) { // it is not among those the bar can take back any more
						last.ids = last.ids.filter( function ( id ) {
							return String( id ) !== card.getAttribute( 'data-id' );
						} );
						draw();
					}
					again();
				} ).catch( function ( e ) {
					refuse( cause( e, t.goneno ) );
				} );
			} ) );
		}
		offer.appendChild( row );
		offer.hidden = open;
		if ( open ) {
			card.nsatMet( now, note );
		}
		if ( ! busy ) {
			draw();
		}
		if ( ! calm ) {
			row.querySelector( 'button' ).focus( { preventScroll: true } );
			if ( card.getBoundingClientRect().top < 60 ) { // its beginning is above the screen
				card.scrollIntoView( { block: 'center' } );
			}
			window.NsatStay.guard( card );
		}
	}

	function ready( card ) {
		var own = card.querySelector( '.nsat-self' );
		if ( card.nsatReady ) {
			return;
		}
		card.nsatReady = true;
		var text = own ? own.getAttribute( 'data-text' ) : '';
		if ( 'blank' === groupOf( card ) ) { // the plugin has nothing to offer: the field stands open
			card.nsatOpen = true;
			field( card, '', NONE, true );
			return;
		}
		if ( ! own ) {
			return;
		}
		own.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			field( card, text, NONE, false );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var zoom = e.target.closest ? e.target.closest( '.nsat-zoom' ) : null;
		if ( ! zoom || ! zoom.getAttribute( 'href' ) ) {
			return;
		}
		e.preventDefault();
		var card = zoom.closest( '.nsat-item' );
		var big = card.querySelector( '.nsat-bigger' );
		if ( big ) {
			big.nsatWay.over();
			big.remove();
			return;
		}
		big = el( 'img', 'nsat-bigger' );
		big.src = zoom.href;
		big.alt = '';
		big.nsatWay = window.NsatStay.way( function () {
			big.remove();
		} );
		card.querySelector( '.nsat-body' ).insertBefore( big, card.querySelector( '.nsat-body' ).firstChild );
	} );

	/* ---- more pictures on this screen, and the search among them ---- */

	function group( name ) {
		var list = document.getElementById( 'nsat-' + name );
		if ( ! list || list.nsatFresh ) {
			return;
		}
		var place = document.getElementById( 'nsat-search-' + name );
		var none = el( 'p', 'nsat-none', t.nothing );
		var p = list.parentNode.querySelector( '.nsat-more' );
		var b = p ? p.querySelector( 'button' ) : null;
		var turned = 0;
		var asked = null;
		each( list.querySelectorAll( '.nsat-item' ), ready );
		none.hidden = true;
		list.insertAdjacentElement( 'afterend', none );
		if ( ! b ) { // all of them are here; after «Put it back» or in another window there may be more
			p = el( 'p', 'nsat-more' );
			b = el( 'button', 'button', t.more );
			b.type = 'button';
			b.setAttribute( 'data-more', name );
			b.setAttribute( 'data-total', list.children.length );
			p.appendChild( b );
			none.insertAdjacentElement( 'afterend', p );
		}
		whole[ name ] = Number( b.getAttribute( 'data-total' ) );
		if ( p.nextElementSibling && p.nextElementSibling.classList.contains( 'nsat-pages' ) && ! /[?&]b?paged=/.test( window.location.search ) ) {
			p.nextElementSibling.hidden = true; // the pages are for browsers without this script
		}

		/** Cards on the screen the site still counts as pictures without a description. */
		function waiting() {
			return list.querySelectorAll( '.nsat-item:not([data-done])' ).length;
		}
		function left() {
			p.hidden = waiting() >= Number( b.getAttribute( 'data-total' ) );
		}
		/** The list could not be read: said where he looks, not passed over in silence. */
		function broken( e ) {
			none.textContent = cause( e, t.silent );
			none.hidden = false;
		}
		function load( from ) {
			var mine = ++turned;
			return send( 'rows', { group: name, from: 'more' === from ? waiting() : 0, q: asks[ name ] || '' } ).then( function ( r ) {
				if ( ! r.success ) {
					throw r.data;
				}
				if ( mine !== turned ) {
					return;
				}
				none.textContent = t.nothing;
				if ( 'new' === from ) {
					list.textContent = '';
				}
				var box = document.createElement( 'ul' );
				box.innerHTML = r.data.html; // cards made and escaped by the site itself
				each( Array.prototype.slice.call( box.children ), function ( li ) {
					if ( list.querySelector( '.nsat-item[data-id="' + li.getAttribute( 'data-id' ) + '"]' ) ) {
						return;
					}
					list.appendChild( li );
					if ( 'named' === name && all ) {
						tickOf( li ).checked = true;
						chosen[ li.getAttribute( 'data-id' ) ] = true;
					}
					ready( li );
				} );
				if ( 'site' === from ) {
					gone( Array.prototype.slice.call( list.children ), r.data );
				}
				b.setAttribute( 'data-total', r.data.total );
				if ( ! asks[ name ] ) {
					whole[ name ] = r.data.total;
				}
				if ( 'named' === name ) {
					form.setAttribute( 'data-total', r.data.total );
					draw();
				}
				if ( ! asks[ name ] ) {
					numbers();
				}
				none.hidden = r.data.total > 0 || list.children.length > 0;
				left();
			} );
		}
		/** Cards of pictures described meanwhile without this list go; the one he writes in, and those done here, stay. */
		function gone( cards, data ) {
			var here = {};
			var least = Infinity;
			data.html.replace( /class="nsat-item[^>]*?data-id="(\d+)"/g, function ( m, id ) {
				here[ id ] = true;
				least = Math.min( least, Number( id ) );
			} );
			cards.forEach( function ( li ) {
				var id = li.getAttribute( 'data-id' );
				var box = li.querySelector( 'textarea' );
				// The site sent the first part of its list, the newest first: about older pictures it said nothing.
				var told = Object.keys( here ).length >= data.total || Number( id ) > least;
				if ( ! told || here[ id ] || li.hasAttribute( 'data-done' ) || li.contains( document.activeElement ) || ( box && box.value.trim() ) ) {
					return;
				}
				delete chosen[ id ];
				li.remove();
			} );
		}
		/** Another part of the page has changed descriptions on the site. */
		list.nsatSite = function () {
			return load( 'site' ).catch( function () {} );
		};
		/** Something was brought back or removed elsewhere: cards that are here stay in their places. */
		list.nsatFresh = function () {
			return load( 'here' ).catch( function () {} );
		};
		left();
		b.addEventListener( 'click', function () {
			var end = list.lastElementChild;
			press( b, function () {
				load( 'more' ).then( function () {
					window.NsatStay.guard( end );
				} ).catch( broken );
			} );
		} );

		var root = document.createElement( 'div' );
		var label = el( 'label', '', t.find );
		var input = document.createElement( 'input' );
		var timer = 0;
		input.type = 'text';
		input.id = 'nsat-find-' + name;
		input.placeholder = t.example;
		label.htmlFor = input.id;
		root.className = 'nsat-field';
		root.setAttribute( 'data-nsat-field', '' );
		root.setAttribute( 'data-keep', '0' );
		root.setAttribute( 'data-lang', cfg.lang );
		Object.keys( cfg.field ).forEach( function ( k ) {
			root.setAttribute( 'data-label-' + k, cfg.field[ k ] );
		} );
		root.appendChild( input );
		place.appendChild( label );
		place.appendChild( root );
		window.NsatField.start( place );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault(); // the form around it is not to be sent
			}
		} );
		input.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( function look() {
				if ( ( asks[ name ] || '' ) === input.value.trim() ) {
					return;
				}
				if ( busy ) { // the work of the press before is not over: the search comes right after it
					timer = window.setTimeout( look, 300 );
					return;
				}
				asks[ name ] = input.value.trim();
				if ( asks[ name ] && ! asked ) {
					asked = window.NsatStay.way( function () {
						asked = null;
						input.value = '';
						input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
					} );
				} else if ( ! asks[ name ] && asked ) {
					asked.over();
					asked = null;
				}
				if ( 'named' === name ) {
					all = false;
					chosen = {};
				}
				load( 'new' ).catch( broken );
			}, 300 );
		} );
	}

	/* ---- the parts that are on the page; one may come later ---- */

	function start() {
		var now = document.getElementById( 'nsat-form' );
		if ( now && now !== form ) {
			form = now;
			chosen = {};
			all = false;
			add = document.getElementById( 'nsat-add' );
			undo = document.getElementById( 'nsat-undo' );
			line = document.getElementById( 'nsat-line' );
			every = document.getElementById( 'nsat-all' );
			form.addEventListener( 'change', function ( e ) {
				if ( e.target === every ) {
					pick( every.checked );
				}
				if ( 'ids[]' !== e.target.name ) {
					return;
				}
				if ( e.target.checked ) {
					chosen[ e.target.value ] = true;
				} else {
					delete chosen[ e.target.value ];
				}
				line.nsatKind = '';
				draw();
			} );
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				if ( count() ) {
					begin();
				}
			} );
			undo.addEventListener( 'click', turn );
			each( form.querySelectorAll( 'input[name="ids[]"]' ), function ( b ) {
				if ( b.checked ) {
					chosen[ b.value ] = true; // the browser kept the ticks of a reloaded page
				}
			} );
		} else if ( ! now ) {
			form = null;
		}
		group( 'named' );
		group( 'blank' );
		draw();
	}
	start();
	document.addEventListener( 'nsat-stay', start );
	// Said by a plugin that has this one inside and describes pictures on this page itself.
	document.addEventListener( 'nsat-site', function () {
		if ( busy ) {
			return;
		}
		each( [ 'named', 'blank' ], function ( name ) {
			var list = document.getElementById( 'nsat-' + name );
			if ( list && list.nsatSite ) {
				list.nsatSite();
			}
		} );
		again();
	} );
}() );
