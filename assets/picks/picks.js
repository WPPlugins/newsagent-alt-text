/**
 * List with ticks 1.3.1: things the plugin made, to look through, take away and bring back.
 *
 * Printed by picks.php: <?php nsat_picks( array( … ) ); ?>, see there. The rows come from the plugin's own ajax action, with «op»:
 *   list    q, by, from, size   → { rows: [ row ], total, counts: { all, … }, notes: [ { text, url, to } ] }
 *   ids     q, by               → { ids: [ … ] }: all that fit, the ones not shown too («Tick all»)
 *   remove  ids                 → { done: [ ids ] }: what is really gone, read back
 *   back    ids                 → { done: [ ids ] }
 * A row: { id, words, facts: [ [ label, text, address ] ], note, pic, told, gone }. A filter called «gone» in «by» = what was removed
 * and can be brought back; its rows come with gone: true, also after a reload. Every text is put in as text, never as markup.
 *
 * remove and back may also answer { kept: [ { id, told } ] }: not touched on purpose (a person has changed it meanwhile). That is no failure: the row
 * says so and the rest goes on.
 *
 * 1.2.0, all of it optional for the plugin:
 *   row.mark, ids → { marks: [ … ] }, back → { marks: [ … ] }: a mark of the words he sees (not the words). remove gets «marks» beside «ids» and «age»,
 *   the seconds since the press: so what somebody has changed meanwhile is never removed, whatever windows are open.
 *   list → «can»: how many «Tick all» takes; ids → «left»: how many it leaves alone (word «spared»); such a row has spare: true, it is ticked by hand.
 *   list → «whole»: how many there are without the search: the number in the heading.
 *   words «long», «togo» (200 forms, minutes): said before and during a work longer than a minute.
 *   «Change» may give a row with another id: another thing stands there now.
 *   Every refusal says its true cause and stays: «refused» the database, «cut» no answer, «old» the page is too old, «out» signed out;
 *   remove and back may name another one: { why: key of a word }.
 *
 * 1.3.0: «Remove» or «Bring back» of one row refused → its button stays, the cause stands in this very row and goes when it is done. Pressed while the
 * site still answers another press → done right after it. «Removed» has no empty strip: what cannot be used there takes no room.
 *
 * A row keeps its height and its place: pressed → «Removing…» → green, with «Bring back». Nothing around it moves. Many rows go by portions;
 * a cut in the middle loses nothing: what is not taken away yet stays ticked.
 *   event «nsat-picks-count» on the block, detail { total }     the number in the heading
 *   event «nsat-picks-done» on the block, detail { op: remove | back, ids, words }     these are gone or back: the rest of the screen follows
 *   NsatPicks.get( node ).change = function ( row, node, over ) the plugin's own «Change»: it draws into the row, over() puts the row back
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatPicks ) {
		return;
	}
	function el( tag, cls, text ) {
		var n = d.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( undefined !== text && null !== text ) {
			n.textContent = text;
		}
		return n;
	}
	function button( cls, text ) {
		var n = el( 'button', cls, text );
		n.type = 'button';
		return n;
	}
	function bars() {
		var s = el( 'span', 'nsat-picks__bars' );
		s.setAttribute( 'aria-hidden', 'true' );
		for ( var i = 0; i < 4; i++ ) {
			s.appendChild( el( 'i' ) );
		}
		return s;
	}

	function start( root ) {
		if ( root.nsatPicks ) {
			return root.nsatPicks;
		}
		var o = JSON.parse( root.getAttribute( 'data-nsat-picks' ) );
		var forms = new Intl.PluralRules( o.lang );
		var num = new Intl.NumberFormat( o.lang );
		/** A text of the plugin. With a number it has 200 forms (the forms of a number repeat by its last two digits). */
		function say( key, n, x ) {
			var t = o.words[ key ];
			if ( Array.isArray( t ) ) {
				t = t[ n < 200 ? n : 100 + n % 100 ];
			}
			t = String( t ).replace( '%s', num.format( n || 0 ) );
			Object.keys( x || {} ).forEach( function ( k ) {
				t = t.replace( '{' + k + '}', function () {
					return x[ k ];
				} );
			} );
			return t;
		}
		var size = o.size || 50;
		var part = o.part || 50;
		var q = '';
		var by = o.by && o.by.length ? o.by[ 0 ][ 0 ] : 'all';
		var total = 0;
		var shown = 0;
		var turn = 0;
		var busy = false;
		var waiting = []; // presses made meanwhile: done one after another
		var broken = false;
		var picked = new Set();
		var gone = new Map();
		var rows = new Map();
		var marks = new Map(); // id => mark of the words he saw
		var can = 0; // so many «Tick all» takes
		var pace = 0.1; // seconds for one, until the site has worked here
		var began = 0; // the press
		var about = ''; // what the green line speaks of: take | bring
		var last = [];
		var kinds = {};
		var me = { change: null, picked: picked };

		function ask( op, more ) {
			var body = new w.FormData();
			body.append( 'action', o.action );
			body.append( 'nonce', o.nonce );
			body.append( 'op', op );
			Object.keys( o.extra || {} ).forEach( function ( k ) {
				body.append( k, o.extra[ k ] );
			} );
			Object.keys( more || {} ).forEach( function ( k ) {
				body.append( k, more[ k ] );
			} );
			return w.fetch( o.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
				return r.text();
			} ).then( function ( t ) {
				var a = null;
				try {
					a = JSON.parse( t );
				} catch ( x ) {} // not an answer of the plugin
				if ( ! a || ! a.success ) { // «-1»: the page is too old, «0»: nobody is signed in
					throw { why: '-1' === t.trim() ? 'old' : ( '0' === t.trim() ? 'out' : ( a && a.data && a.data.why ) || '' ) };
				}
				return a.data;
			} );
		}
		/** The word for a true cause, or this one when nothing more is known. */
		function cause( e, usual ) {
			return e && e.why && 'string' === typeof o.words[ e.why ] ? e.why : usual;
		}
		/** How long so many take; less than a minute is not worth a word. */
		function lasts( key, n ) {
			var m = n * pace / 60;
			return m < 0.75 || ! o.words[ key ] ? '' : say( key, Math.round( m ) );
		}
		/** «Tick all» of everything leaves this one alone. */
		function spare( id ) {
			var r = rows.get( id );
			return !! ( r && r.data.spare && o.by && o.by[ 0 ][ 0 ] === by );
		}

		/* ---- the parts that never move ---- */

		var prep = root.querySelector( '.nsat-picks__prep' ) || el( 'p' );
		root.textContent = '';
		root.classList.add( 'nsat-picks' );
		var id = root.id || 'nsat-picks';
		var find = el( 'label', 'nsat-picks__find', say( 'find' ) );
		var field = el( 'div', 'nsat-field' );
		var search = el( 'input' );
		var who = el( 'div', 'nsat-picks__by' );
		var bar = el( 'div', 'nsat-picks__bar' );
		var allBox = el( 'label', 'nsat-picks__all' );
		var all = el( 'input' );
		var allText = el( 'span' );
		var many = el( 'span', 'nsat-picks__many' );
		var go = button( 'nsat-picks__go' );
		var line = el( 'p', 'nsat-picks__say' );
		var back = button( 'nsat-picks__back' );
		var list = el( 'ul', 'nsat-picks__rows' );
		var none = el( 'p', 'nsat-picks__none' );
		var more = button( 'nsat-picks__more' );
		search.type = 'text';
		search.id = id + '-search';
		search.placeholder = say( 'example' );
		find.htmlFor = search.id;
		field.setAttribute( 'data-nsat-field', '' );
		field.setAttribute( 'data-keep', '0' );
		field.setAttribute( 'data-lang', o.lang );
		Object.keys( o.field || {} ).forEach( function ( k ) {
			field.setAttribute( 'data-label-' + k, o.field[ k ] );
		} );
		field.appendChild( search );
		who.setAttribute( 'role', 'group' );
		who.setAttribute( 'aria-label', say( 'by' ) );
		all.type = 'checkbox';
		allBox.appendChild( all );
		allBox.appendChild( allText );
		allBox.appendChild( many );
		line.setAttribute( 'role', 'status' );
		back.hidden = true;
		none.hidden = true;
		more.hidden = true;
		[ allBox, go, line, back ].forEach( function ( n ) {
			bar.appendChild( n );
		} );
		var notes = el( 'div', 'nsat-picks__notes' ); // one cause for many rows is said once, above them
		[ find, field, who, notes, bar, list, none, prep, more ].forEach( function ( n ) {
			root.appendChild( n );
		} );
		bar.hidden = true; // until the rows are here

		function tell( text, kind ) {
			line.textContent = text;
			line.className = 'nsat-picks__say' + ( kind ? ' is-' + kind : '' );
		}
		function count() {
			root.dispatchEvent( new CustomEvent( 'nsat-picks-count', { bubbles: true, detail: { total: allTotal, can: can, by: by } } ) );
		}
		var allTotal = 0;

		function draw() {
			var n = picked.size;
			var most = 0; // of those «Tick all» takes, so many are ticked
			picked.forEach( function ( i ) {
				most += spare( i ) ? 0 : 1;
			} );
			go.disabled = ! n;
			bar.classList.toggle( 'is-needed', n > 0 );
			if ( ! busy && 'true' !== go.getAttribute( 'aria-disabled' ) ) {
				go.textContent = n ? say( 'remove', n ) : say( 'first' );
			}
			all.checked = can > 0 && most >= can;
			all.indeterminate = most > 0 && most < can;
			all.disabled = busy || ! can;
			allText.parentNode.hidden = ! can && ! busy; // nothing it could tick
			go.hidden = ! total && ! busy;
			allText.textContent = all.checked ? say( 'untick' ) : say( 'all', can );
			many.textContent = n ? say( 'picked', n ) : '';
			rows.forEach( function ( r ) {
				if ( r.tick ) {
					r.tick.checked = picked.has( r.id );
					r.node.classList.toggle( 'is-picked', r.tick.checked );
				}
			} );
		}

		/* ---- a row ---- */

		function facts( x ) {
			var dl = el( 'dl', 'nsat-picks__facts' );
			x.facts.forEach( function ( f, i ) {
				var box = el( 'div' );
				var dd = el( 'dd' );
				box.appendChild( el( 'dt', '', f[ 0 ] ) );
				if ( f[ 2 ] ) {
					var a = el( 'a', '', f[ 1 ] );
					a.href = f[ 2 ];
					a.target = '_blank';
					a.rel = 'noopener';
					box.className = 'is-link';
					dd.appendChild( a );
				} else {
					dd.appendChild( el( 0 === i ? 'strong' : 'span', '', f[ 1 ] ) );
				}
				box.appendChild( dd );
				dl.appendChild( box );
			} );
			return dl;
		}
		/** The row as it is while the thing stands. */
		function plain( r ) {
			var x = r.data;
			var n = r.node;
			marks.set( r.id, x.mark );
			var t = el( 'label', 'nsat-picks__tick' );
			var mid = el( 'div', 'nsat-picks__mid' );
			var text = el( 'div' );
			var act = el( 'div', 'nsat-picks__do' );
			n.className = 'nsat-picks__row' + ( x.pic ? ' has-pic' : '' );
			n.textContent = '';
			r.tick = el( 'input' );
			r.tick.type = 'checkbox';
			r.tick.setAttribute( 'aria-label', say( 'tick', 0, { w: x.words } ) );
			t.appendChild( r.tick );
			if ( x.pic ) {
				var img = el( 'img', 'nsat-picks__pic' );
				img.src = x.pic;
				img.alt = '';
				img.loading = 'lazy';
				mid.appendChild( img );
			}
			text.appendChild( facts( x ) );
			if ( x.note ) {
				text.appendChild( el( 'p', 'nsat-picks__note', x.note ) );
			}
			mid.appendChild( text );
			r.one = button( 'nsat-picks__one', say( 'one' ) );
			act.appendChild( r.one );
			r.shut = null;
			if ( o.words.change && ! x.fixed ) {
				var c = button( 'nsat-picks__change', say( 'change' ) );
				act.appendChild( c );
				c.addEventListener( 'click', function () {
					if ( 'true' === r.one.getAttribute( 'aria-disabled' ) ) { // it is being removed: not done → then he may change it
						waiting.push( function () {
							if ( r.tick && c.isConnected ) {
								c.click();
							}
							after();
						} );
						return;
					}
					if ( me.change ) {
						var step = null;
						var over = function ( now ) {
							if ( step ) {
								step.over();
								step = null;
							}
							if ( now ) {
								if ( now.id !== r.id ) { // another thing stands in this row now: «Remove» has to remove that one
									rows.delete( r.id );
									if ( picked.delete( r.id ) ) {
										picked.add( now.id );
									}
									r.id = now.id;
									rows.set( r.id, r );
								}
								r.data = now;
								r.left = r.left || ( 'all' !== by && now.by !== by ); // it belongs to another filter now
							}
							plain( r );
							draw();
							if ( now ) {
								recount(); // the numbers of the filters go with it
							}
							n.querySelector( '.nsat-picks__change' ).focus( { preventScroll: true } );
						};
						r.tick = null;
						n.style.height = '';
						me.change( x, n, over );
						step = way( function () {
							step = null;
							over();
						} );
					}
				} );
			}
			[ t, mid, act ].forEach( function ( y ) {
				n.appendChild( y );
			} );
			r.tick.addEventListener( 'change', function () {
				picked[ r.tick.checked ? 'add' : 'delete' ]( r.id );
				draw();
			} );
			r.one.addEventListener( 'click', function () {
				if ( 'true' === r.one.getAttribute( 'aria-disabled' ) ) {
					return;
				}
				if ( busy ) {
					works( r.one, say( 'taking' ) );
					waiting.push( function () {
						take( [ r.id ], r, true );
					} );
					return;
				}
				take( [ r.id ], r );
			} );
		}
		/** Gone: the same place, the same height. */
		function green( r, focus ) {
			var x = r.data;
			var n = r.node;
			var tall = n.getBoundingClientRect().height;
			var m = el( 'span', 'nsat-picks__mark', '\u2713' );
			var t = el( 'p', 'nsat-picks__told' );
			var act = el( 'div', 'nsat-picks__do' );
			var b = button( 'nsat-picks__one', say( 'back' ) );
			r.tick = null;
			n.className = 'nsat-picks__row is-gone';
			n.textContent = '';
			if ( tall > 1 ) {
				n.style.height = tall + 'px';
			}
			m.setAttribute( 'aria-hidden', 'true' );
			t.appendChild( el( 'strong', '', say( 'gone' ) ) );
			t.appendChild( d.createTextNode( x.told ) );
			act.appendChild( b );
			b.addEventListener( 'click', function () {
				bring( [ r.id ], b );
			} );
			[ m, t, act ].forEach( function ( y ) {
				n.appendChild( y );
			} );
			if ( focus ) {
				b.focus( { preventScroll: true } );
			}
		}
		/** Not touched on purpose: said in the place of the row. */
		function stays( r, k ) {
			var n = r.node;
			var t = el( 'p', 'nsat-picks__told is-kept' );
			r.tick = null;
			n.style.minHeight = n.getBoundingClientRect().height + 'px';
			n.className = 'nsat-picks__row is-kept';
			n.textContent = '';
			t.appendChild( el( 'strong', '', say( 'stays' ) ) );
			t.appendChild( d.createTextNode( k.told || '' ) );
			n.appendChild( t );
		}
		function way( back ) {
			return w.NsatStay && w.NsatStay.way ? w.NsatStay.way( back ) : { over: function () {} };
		}
		function guard( node ) {
			if ( w.NsatStay && w.NsatStay.guard ) {
				w.NsatStay.guard( node );
			}
		}
		function tellAll( op, ids, words ) {
			root.dispatchEvent( new CustomEvent( 'nsat-picks-done', { bubbles: true, detail: { op: op, ids: ids, words: words } } ) );
		}
		/** The press after this one. */
		function after() {
			var job = busy ? null : waiting.shift();
			if ( job ) {
				job();
			}
		}
		/** What was refused for this row stands in it, inside the window; no text = it goes. */
		function rowSays( r, text ) {
			var p = r.node.querySelector( '.nsat-picks__sorry' );
			var at;
			if ( p ) {
				p.remove();
			}
			if ( ! text ) {
				return;
			}
			p = el( 'p', 'nsat-picks__sorry', text );
			p.setAttribute( 'role', 'alert' );
			r.node.style.height = '';
			r.node.appendChild( p );
			at = p.getBoundingClientRect();
			if ( at.bottom > w.innerHeight || at.top < 0 ) {
				p.scrollIntoView( { block: 'nearest' } );
			}
		}
		/** The same cause for one thing, without «the rest». */
		function ofOne( cut ) {
			return { refused: 'refusedOne', refusedBack: 'refusedOne', cut: 'cutOne', cutBack: 'cutOne' }[ cut ] || cut;
		}
		function works( b, text ) {
			b.textContent = '';
			b.appendChild( bars() );
			b.appendChild( d.createTextNode( text ) );
			b.setAttribute( 'aria-disabled', 'true' );
		}

		/* ---- taking away ---- */

		/** waited: he pressed before he could read what was said of the press before. */
		function take( ids, single, waited ) {
			var before = waited && line.classList.contains( 'is-bad' ) ? line.textContent + ' ' : '';
			ids = ids.filter( function ( i ) {
				return ! gone.has( i );
			} );
			if ( ! ids.length ) {
				go.removeAttribute( 'aria-disabled' );
				draw();
				after();
				return;
			}
			busy = true;
			if ( single ) {
				rowSays( single, '' );
				if ( ! waited && line.classList.contains( 'is-bad' ) ) {
					tell( say( 'calm' ) ); // it was about the press before
				}
			}
			if ( ! broken || single ) {
				began = Date.now(); // a cut work that goes on is still the same press
			}
			var every = ids.length;
			var done = 0; // looked at: gone or left on purpose
			var went = [];
			var kept = [];
			if ( single ) {
				works( single.one, say( 'taking' ) );
			} else {
				works( go, say( 'takingN', every, { d: num.format( 0 ) } ) );
				if ( ! broken ) {
					last = []; // after a cut the same work goes on: «bring all back» means all of it
				}
			}
			function end( cut ) {
				busy = false;
				go.removeAttribute( 'aria-disabled' );
				var whole = broken && ! cut && ! single ? last.length : went.length;
				var left = kept.length ? say( 'kept', kept.length ) : '';
				var good = whole ? say( 'done', whole ) : '';
				about = 'take';
				if ( single ) {
					last = [ single.id ].concat( last.filter( function ( i ) {
						return i !== single.id && gone.has( i );
					} ) );
					if ( cut ) {
						single.one.removeAttribute( 'aria-disabled' );
						single.one.textContent = say( 'one' );
					}
				} else {
					broken = !! cut;
				}
				if ( cut && single ) {
					rowSays( single, say( ofOne( cut ) ) );
				} else if ( cut ) {
					tell( before + say( cut, went.length ) + ( left ? ' ' + left : '' ), 'bad' );
				} else if ( ! single || kept.length ) {
					tell( good + ( good && left ? ( /[.!?\u3002\u0964\u06D4]$/.test( good ) ? ' ' : '. ' ) : '' ) + left, whole ? 'good' : '' );
				}
				ways();
				draw();
				recount();
				if ( went.length ) {
					tellAll( 'remove', went );
				}
				guard( single ? single.node : bar );
				after();
			}
			( function next() {
				var now = ids.slice( done, done + part );
				if ( ! now.length ) {
					end();
					return;
				}
				var from = Date.now();
				if ( ! single ) {
					tell( lasts( done ? 'togo' : 'long', every - done ) || say( 'calm' ) );
				}
				ask( 'remove', { ids: now.join( ',' ), marks: now.map( function ( i ) {
					return marks.get( i ) || '';
				} ).join( ',' ), age: Math.ceil( ( Date.now() - began ) / 1000 ) } ).then( function ( r ) {
					pace = ( Date.now() - from ) / 1000 / now.length;
					r.done.forEach( function ( i ) {
						picked.delete( i );
						gone.set( i, 1 );
						last.push( i );
						var x = rows.get( i );
						if ( x && x.tick ) {
							green( x, !! single );
						}
					} );
					( r.kept || [] ).forEach( function ( k ) {
						picked.delete( k.id );
						kept.push( k.id );
						if ( rows.get( k.id ) ) {
							stays( rows.get( k.id ), k );
						}
					} );
					went = went.concat( r.done );
					var seen = r.done.length + ( r.kept || [] ).length;
					done += seen;
					total -= r.done.length;
					allTotal -= r.done.length;
					can = Math.max( 0, can - r.done.filter( function ( i ) {
						return ! spare( i );
					} ).length );
					count();
					if ( seen < now.length ) {
						end( cause( r, 'refused' ) );
						return;
					}
					if ( ! single ) {
						works( go, say( 'takingN', every, { d: num.format( done ) } ) );
					}
					next();
				} ).catch( function ( e ) {
					end( cause( e, 'cut' ) );
				} );
			}() );
		}
		function ways() {
			var n = last.filter( function ( i ) {
				return gone.has( i );
			} ).length;
			back.hidden = n < 2;
			if ( 'true' !== back.getAttribute( 'aria-disabled' ) ) {
				back.textContent = say( 'backN', n );
			}
			if ( ! n && 'take' === about && line.classList.contains( 'is-good' ) ) {
				tell( say( 'calm' ) );
			}
		}
		function bring( ids, b, waited ) {
			var was = b.textContent;
			var before = waited && line.classList.contains( 'is-bad' ) ? line.textContent + ' ' : '';
			var row = b === back ? null : rows.get( ids[ 0 ] );
			if ( 'true' === b.getAttribute( 'aria-disabled' ) ) {
				return;
			}
			if ( busy ) {
				works( b, say( 'bringing' ) );
				waiting.push( function () {
					b.textContent = was;
					b.removeAttribute( 'aria-disabled' );
					bring( ids.filter( function ( i ) {
						return gone.has( i );
					} ), b, true );
				} );
				return;
			}
			if ( ! ids.length ) {
				ways();
				after();
				return;
			}
			busy = true;
			if ( row ) {
				rowSays( row, '' );
			}
			var every = ids.length;
			var came = [];
			var words = [];
			var kept = 0;
			works( b, every > part ? say( 'backing', every, { d: num.format( 0 ) } ) : say( 'bringing' ) );
			function over( cut ) {
				busy = false;
				about = 'bring';
				b.removeAttribute( 'aria-disabled' );
				if ( cut && row ) {
					rowSays( row, say( ofOne( cut ) ) );
					b.textContent = was;
				} else if ( cut ) {
					tell( before + say( cut, came.length ), 'bad' );
					b.textContent = was;
				} else if ( every > 1 || kept ) {
					tell( ( came.length ? say( 'backDone', came.length ) : '' ) + ( kept ? ' ' + say( 'backKept', kept ) : '' ), came.length ? 'good' : '' );
				}
				ways();
				draw();
				recount();
				if ( came.length ) {
					tellAll( 'back', came, words );
				}
				guard( 1 === every && rows.get( ids[ 0 ] ) ? rows.get( ids[ 0 ] ).node : bar );
				if ( ! cut && 1 === every && rows.get( ids[ 0 ] ) && rows.get( ids[ 0 ] ).tick ) {
					rows.get( ids[ 0 ] ).one.focus( { preventScroll: true } );
				}
				after();
			}
			( function next( at ) {
				var now = ids.slice( at, at + part );
				if ( ! now.length ) {
					over();
					return;
				}
				var from = Date.now();
				if ( ! row && ! before ) {
					tell( lasts( at ? 'togo' : 'long', every - at ) || say( 'calm' ) );
				} else if ( row && ! waited && line.classList.contains( 'is-bad' ) ) {
					tell( say( 'calm' ) );
				}
				ask( 'back', { ids: now.join( ',' ) } ).then( function ( r ) {
					pace = ( Date.now() - from ) / 1000 / now.length;
					r.done.forEach( function ( i, k ) {
						gone.delete( i );
						marks.set( i, ( r.marks || [] )[ k ] );
						var x = rows.get( i );
						if ( x ) {
							x.data.mark = marks.get( i );
							x.node.style.height = '';
							plain( x );
						}
					} );
					( r.kept || [] ).forEach( function ( k ) {
						gone.delete( k.id );
						kept++;
						if ( rows.get( k.id ) ) {
							stays( rows.get( k.id ), k );
						}
					} );
					came = came.concat( r.done );
					words = words.concat( r.words || [] );
					total += r.done.length;
					allTotal += r.done.length;
					count();
					if ( r.done.length + ( r.kept || [] ).length < now.length ) {
						over( cause( r, 'refusedBack' ) );
						return;
					}
					if ( every > part ) {
						works( b, say( 'backing', every, { d: num.format( came.length ) } ) );
					}
					next( at + part );
				} ).catch( function ( e ) {
					over( cause( e, 'cutBack' ) );
				} );
			}( 0 ) );
		}

		/* ---- what is shown ---- */

		/** Who made them and how many: the numbers follow every press, the buttons stay the same ones. */
		function makers( n ) {
			( o.by || [] ).forEach( function ( k, i ) {
				var b = kinds[ k[ 0 ] ];
				if ( ! b ) {
					if ( i && ! n[ k[ 0 ] ] ) {
						return;
					}
					b = kinds[ k[ 0 ] ] = button( '' );
					b.addEventListener( 'click', function () {
						var top = b.getBoundingClientRect().top;
						var before = by;
						if ( by === k[ 0 ] || 'true' === b.getAttribute( 'aria-disabled' ) ) {
							return;
						}
						if ( busy ) { // shown as soon as the work of the press before is done
							works( b, b.textContent );
							waiting.push( function () {
								b.removeAttribute( 'aria-disabled' );
								b.click();
								after();
							} );
							return;
						}
						by = k[ 0 ];
						way( function () { // the Back arrow of the browser: what was shown before
							by = before;
							picked.clear();
							load( true );
						} );
						picked.clear();
						root.style.minHeight = root.offsetHeight + 'px';
						load( true ).then( function () {
							root.style.minHeight = '';
							var gone = Math.round( b.getBoundingClientRect().top - top );
							if ( gone > 1 ) { // the page has become too short to stay where it was
								root.style.minHeight = root.offsetHeight + gone + 'px';
								w.scrollBy( 0, gone );
							}
						} );
					} );
					var after = o.by.slice( i + 1 ).map( function ( x ) { // in their order, also one that comes later
						return kinds[ x[ 0 ] ];
					} ).filter( Boolean )[ 0 ];
					who.insertBefore( b, after || null );
				}
				if ( 'true' === b.getAttribute( 'aria-disabled' ) ) {
					return; // pressed, waits for its turn
				}
				b.textContent = k[ 1 ] + ': ' + num.format( n[ k[ 0 ] ] || 0 );
				b.setAttribute( 'aria-pressed', String( by === k[ 0 ] ) );
			} );
			who.hidden = ! o.by || o.by.length < 2;
		}
		function heard( r ) {
			total = r.total;
			can = undefined === r.can ? r.total : r.can;
			allTotal = undefined !== r.whole ? r.whole : ( undefined === r.counts.all ? r.total : r.counts.all );
			makers( r.counts );
			count();
			draw();
		}
		/** How many are not on the screen yet: after every deed, not only after a new list. */
		function rest() {
			var here = shown - gonePast();
			var left = Math.max( 0, total - here );
			more.hidden = ! left;
			more.textContent = say( 'more', Math.min( size, left ), { s: num.format( here ), t: num.format( total ) } ) + ' \u25BC';
		}
		function recount() {
			ask( 'list', { q: q, by: by, from: 0, size: 0 } ).then( function ( r ) {
				var at = root.contains( d.activeElement ) ? d.activeElement : list;
				var top = at.getBoundingClientRect().top;
				d.body.style.overflowAnchor = 'none'; // the browser's own holding of the place, where it has one, would move it twice
				heard( r );
				rest();
				w.scrollBy( 0, at.getBoundingClientRect().top - top );
				w.requestAnimationFrame( function () {
					w.requestAnimationFrame( function () {
						d.body.style.overflowAnchor = '';
					} );
				} );
			} ).catch( function () {} );
		}
		function load( fresh ) {
			var mine = ++turn;
			return ask( 'list', { q: q, by: by, from: fresh ? 0 : shown - gonePast(), size: size } ).then( function ( r ) {
				if ( mine !== turn ) {
					return;
				}
				if ( fresh ) {
					list.textContent = '';
					rows.clear();
					shown = 0;
				}
				if ( fresh ) {
					notes.textContent = '';
					( r.notes || [] ).forEach( function ( x ) {
						var p = el( 'p', '', x.text );
						notes.appendChild( p );
						if ( x.url ) {
							var a = el( 'a', '', x.to );
							a.href = x.url;
							notes.appendChild( a );
						}
					} );
				}
				r.rows.forEach( function ( x ) {
					if ( rows.has( x.id ) ) {
						return;
					}
					var row = { id: x.id, data: x, node: el( 'li' ) };
					rows.set( x.id, row );
					gone.delete( x.id ); // as the site has it now
					if ( x.gone ) {
						gone.set( x.id, 1 );
						green( row );
					} else {
						plain( row );
					}
					list.appendChild( row.node );
					shown++;
				} );
				heard( r );
				if ( 'gone' === by && fresh ) { // all of them come back with one press
					ask( 'ids', { q: q, by: by } ).then( function ( all ) {
						if ( 'gone' === by ) {
							all.ids.forEach( function ( i ) {
								gone.set( i, 1 );
							} );
							last = all.ids;
							ways();
						}
					} ).catch( function () {} );
				}
				bar.classList.toggle( 'is-gone', 'gone' === by );
				none.hidden = r.total > 0 || rows.size > 0;
				none.textContent = say( q ? 'none' : 'empty' );
				list.hidden = ! rows.size;
				bar.hidden = ! rows.size;
				rest();
				prep.remove();
			} ).catch( function ( e ) {
				prep.remove();
				if ( mine === turn ) {
					none.hidden = false;
					none.textContent = say( cause( e, 'silent' ) );
				}
			} );
		}
		/** Rows on the screen that are green now: the site does not count them any more. */
		function gonePast() {
			var n = 0;
			if ( 'gone' === by ) {
				return 0;
			}
			rows.forEach( function ( r ) {
				n += r.left || ( ! r.tick && gone.has( r.id ) ) ? 1 : 0;
			} );
			return n;
		}

		var timer = 0;
		var asked = null; // the step of the browser for a search
		search.addEventListener( 'input', function () {
			w.clearTimeout( timer );
			timer = w.setTimeout( function () {
				if ( q !== search.value.trim() ) {
					q = search.value.trim();
					picked.clear();
					load( true );
					if ( q && ! asked ) {
						asked = way( function () {
							asked = null;
							search.value = '';
							search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
						} );
					} else if ( ! q && asked ) {
						asked.over();
						asked = null;
					}
				}
			}, 300 );
		} );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault(); // not a form around it
			}
		} );
		all.addEventListener( 'change', function () {
			if ( ! all.checked ) {
				picked.clear();
				draw();
				return;
			}
			all.disabled = true;
			ask( 'ids', { q: q, by: by } ).then( function ( r ) {
				r.ids.forEach( function ( i, k ) {
					picked.add( i );
					if ( ! rows.has( i ) ) { // one he sees keeps the mark of the words he sees
						marks.set( i, ( r.marks || [] )[ k ] );
					}
				} );
				can = r.ids.length;
				about = '';
				tell( r.left && o.words.spared ? say( 'spared', r.left ) : lasts( 'long', r.ids.length ) || say( 'calm' ) );
				rows.forEach( function ( x ) { // it is not in the list of the site any more
					if ( x.tick && ! x.left && ! spare( x.id ) && ! picked.has( x.id ) ) {
						stays( x, { told: say( 'elsewhere' ) } );
					}
				} );
				draw();
			} ).catch( function ( e ) {
				tell( say( cause( e, 'silent' ) ), 'bad' );
				draw();
			} );
		} );
		go.addEventListener( 'click', function () {
			var ids = Array.from( picked );
			if ( 'true' === go.getAttribute( 'aria-disabled' ) ) {
				return;
			}
			if ( busy ) {
				works( go, say( 'takingN', ids.length, { d: num.format( 0 ) } ) );
				waiting.push( function () {
					take( ids, null, true );
				} );
				return;
			}
			take( ids );
		} );
		back.addEventListener( 'click', function () {
			bring( last.filter( function ( i ) {
				return gone.has( i );
			} ), back );
		} );
		more.addEventListener( 'click', function () {
			var last_ = list.lastElementChild;
			load( false );
			guard( last_ );
		} );
		tell( say( 'calm' ) );
		draw();
		if ( w.NsatField ) {
			w.NsatField.start( root );
		}
		me.load = function () {
			return load( true );
		};
		me.show = function ( k ) { // a filter chosen by the plugin
			by = k;
			picked.clear();
			return load( true );
		};
		me.pickAll = function () {
			all.checked = true;
			all.dispatchEvent( new Event( 'change' ) );
		};
		me.ask = ask;
		root.nsatPicks = me;
		var first = load( true );
		if ( w.NsatStay && w.NsatStay.until ) { // the screen is shown with its list, not before it
			w.NsatStay.until( first );
		}
		return me;
	}

	function startAll() {
		Array.prototype.forEach.call( d.querySelectorAll( '[data-nsat-picks]' ), function ( n ) {
			var shut = n.closest( 'details:not([open])' );
			if ( ! shut ) {
				start( n );
			} else if ( ! shut.nsatWaits ) { // in a closed list: when it is opened
				shut.nsatWaits = true;
				shut.addEventListener( 'toggle', startAll );
			}
		} );
	}
	w.NsatPicks = { start: startAll, get: start, version: '1.3.1' };
	d.addEventListener( 'nsat-stay', startAll );
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', startAll );
	} else {
		startAll();
	}
}( window, document ) );
