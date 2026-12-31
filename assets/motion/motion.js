/**
 * Motion block 1.0.0: everything that works, moves.
 *
 * Short: a press inside [data-nsat-motion] answers at once, the pressed thing itself moves (0.4 s).
 * Small: bars with words beside a button, while a form is being sent or a request is being answered.
 * Large: a dark panel with a running equalizer. Lit bars = the real share of the work that is done, the others dance.
 *
 * It moves only while real work goes on: the plugin starts it, tells it the news and ends it. All words come from the page.
 *
 *   var p = NsatMotion.panel( host, { who: 'The plugin is working', line: 'Reading the article «…»', count: '37 of 86 articles',
 *                                    done: 37, total: 86, found: 'Broken links found: 0', bad: false, note: '' } );
 *   p.set( { line: '…', count: '…', done: 38, total: 86 } );
 *   p.done( '86 articles read' );      green, «Done», the result large
 *   p.fail( 'The site did not answer. 37 articles are read.' );      stands still, says what happened
 *   p.remove();
 *   var b = NsatMotion.beside( button, 'Removing 27 links' );  b.say( '…' );  b.done( '…' );  b.fail( '…' );  b.remove();
 *
 * In the page:
 *   data-nsat-motion                 the part of the screen where presses move
 *   data-nsat-works="Saving…"        on a button, a form or the part itself: words while the form is being sent (no words = no sign)
 *   data-nsat-still                  this thing does not move when pressed
 *   data-label-done / -stopped / -silent      words of the panel (motion.php prints them)
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatMotion ) {
		return;
	}
	var BARS = 32;
	var SILENT_AFTER = 180; // seconds without news: the bars stand still and the panel says so
	var SPEAK_EVERY = 5000; // a screen reader hears the news no more often than this
	var PARTS = [ 'who', 'line', 'count', 'found', 'note' ];

	function make( tag, cls, text ) {
		var node = d.createElement( tag );
		node.className = cls;
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function rail( tag, bars ) {
		var box = make( tag, 'nsat-motion__rail' );
		box.setAttribute( 'aria-hidden', 'true' );
		for ( var i = 0; i < bars; i++ ) {
			var bar = make( 'span', 'nsat-motion__bar' );
			bar.style.setProperty( '--i', String( i ) );
			box.appendChild( bar );
		}
		return box;
	}

	function label( node, name, fallback ) {
		var root = node.closest( '[data-label-' + name + ']' );
		return ( root && root.getAttribute( 'data-label-' + name ) ) || fallback;
	}

	/** A line only screen readers get: at once when it matters, otherwise not more often than SPEAK_EVERY. */
	function speaker( box ) {
		var node = make( 'span', 'nsat-motion__voice' );
		var last = 0;
		var timer = 0;
		var next = '';
		node.setAttribute( 'role', 'status' );
		box.appendChild( node );
		function say() {
			timer = 0;
			last = Date.now();
			if ( node.textContent !== next ) {
				node.textContent = next;
			}
		}
		return function ( text, now ) {
			next = text;
			if ( now ) {
				w.clearTimeout( timer );
				say();
			} else if ( ! timer ) {
				timer = w.setTimeout( say, Math.max( 100, last + SPEAK_EVERY - Date.now() ) );
			}
		};
	}

	function panel( host, options ) {
		var box = host.classList.contains( 'nsat-motion' ) ? host : host.querySelector( ':scope > .nsat-motion' );
		if ( box && box.nsatMotion ) {
			return box.nsatMotion.set( options );
		}
		if ( ! box ) {
			box = host.appendChild( make( 'div', 'nsat-motion' ) );
		}
		var part = {};
		PARTS.forEach( function ( k ) {
			part[ k ] = box.querySelector( '.nsat-motion__' + k ) || make( 'p', 'nsat-motion__' + k );
		} );
		var bars = rail( 'div', BARS );
		var old = box.querySelector( '.nsat-motion__rail' );
		if ( old ) {
			old.remove();
		}
		[ part.who, part.line, part.count, bars, part.found, part.note ].forEach( function ( node ) {
			box.appendChild( node );
		} );
		var speak = speaker( box );
		var silence = 0;
		var limit = SILENT_AFTER;
		var told = false; // the note about silence stands in the panel
		var over = false;

		function state( name ) {
			box.classList.remove( 'is-running', 'is-done', 'is-stopped', 'is-silent' );
			box.classList.add( name );
		}
		function write( k, text ) {
			text = null === text ? '' : String( text );
			if ( part[ k ].textContent !== text ) {
				part[ k ].textContent = text;
			}
		}
		function light( share ) {
			Array.prototype.forEach.call( bars.children, function ( bar, i ) {
				bar.classList.toggle( 'is-lit', i < share );
			} );
		}
		function watch() {
			w.clearTimeout( silence );
			if ( limit > 0 && ! over ) {
				silence = w.setTimeout( function () {
					state( 'is-silent' );
					told = ! part.note.textContent;
					if ( told ) {
						write( 'note', label( box, 'silent', 'There has been no answer for a while. You can wait longer or reload the page.' ) );
					}
					speak( part.note.textContent, true );
				}, limit * 1000 );
			}
		}
		function end( name, who, text ) {
			over = true;
			w.clearTimeout( silence );
			state( name );
			write( 'who', who );
			if ( undefined !== text ) {
				write( 'line', text );
			}
			write( 'count', '' );
			if ( told ) {
				write( 'note', '' );
				told = false;
			}
			speak( who + '. ' + part.line.textContent, true );
			return me;
		}

		var me = {
			node: box,
			set: function ( o ) {
				o = o || {};
				over = false;
				state( 'is-running' );
				if ( told ) {
					write( 'note', '' );
					told = false;
				}
				if ( undefined !== o.silentAfter ) {
					limit = Number( o.silentAfter ) || 0;
				}
				PARTS.forEach( function ( k ) {
					if ( undefined !== o[ k ] ) {
						write( k, o[ k ] );
					}
				} );
				if ( undefined !== o.bad ) {
					part.found.classList.toggle( 'is-bad', !! o.bad );
				}
				if ( o.total > 0 && o.done >= 0 ) {
					light( Math.min( BARS, Math.floor( BARS * o.done / o.total ) ) );
				}
				speak( [ part.line.textContent, part.count.textContent ].filter( Boolean ).join( '. ' ), false );
				watch();
				return me;
			},
			done: function ( text ) {
				light( BARS );
				return end( 'is-done', label( box, 'done', 'Done' ), text );
			},
			fail: function ( text ) {
				return end( 'is-stopped', label( box, 'stopped', 'Stopped' ), text );
			},
			remove: function () {
				w.clearTimeout( silence );
				box.remove();
			}
		};
		box.nsatMotion = me;
		return me.set( options );
	}

	/** Small bars with words beside a button. The button cannot be pressed again until the end. */
	function beside( button, words ) {
		if ( button.nsatBeside ) {
			button.nsatBeside.remove();
		}
		var sign = make( 'span', 'nsat-motion-small is-running' );
		var text = make( 'span', 'nsat-motion-small__text', words );
		var was = button.disabled;
		sign.setAttribute( 'role', 'status' );
		sign.appendChild( rail( 'span', 8 ) );
		sign.appendChild( text );
		button.insertAdjacentElement( 'afterend', sign );
		button.classList.add( 'nsat-motion-busy' );
		button.setAttribute( 'aria-busy', 'true' );
		// After the browser has taken the button's own value into the form.
		var lock = w.setTimeout( function () {
			button.disabled = true;
		}, 0 );
		function free() {
			w.clearTimeout( lock );
			button.disabled = was;
			button.classList.remove( 'nsat-motion-busy' );
			button.removeAttribute( 'aria-busy' );
		}
		var me = {
			node: sign,
			say: function ( t ) {
				text.textContent = t;
				return me;
			},
			done: function ( t ) {
				free();
				sign.className = 'nsat-motion-small is-done';
				return me.say( t || label( button, 'done', 'Done' ) );
			},
			fail: function ( t ) {
				free();
				sign.className = 'nsat-motion-small is-stopped';
				return me.say( t || label( button, 'stopped', 'Stopped' ) );
			},
			remove: function () {
				free();
				sign.remove();
				button.nsatBeside = null;
			}
		};
		button.nsatBeside = me;
		return me;
	}

	function press( node ) {
		// A link inside a sentence only glows: scaling it would tear the line.
		var cls = 'inline' === w.getComputedStyle( node ).display ? 'nsat-motion-glow' : 'nsat-motion-press';
		node.classList.remove( cls );
		void node.offsetWidth; // so that a second press moves again
		node.classList.add( cls );
		w.setTimeout( function () {
			node.classList.remove( cls );
		}, 450 );
	}

	d.addEventListener( 'click', function ( e ) {
		var node = e.target.closest ? e.target.closest( 'button, a[href], summary, input[type=submit], input[type=button], [role=button]' ) : null;
		if ( node && ! node.disabled && 'true' !== node.getAttribute( 'aria-disabled' ) && node.closest( '[data-nsat-motion]' ) && ! node.closest( '[data-nsat-still]' ) ) {
			press( node );
		}
	}, true );

	d.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! form.closest || ! form.closest( '[data-nsat-motion]' ) ) {
			return;
		}
		var button = e.submitter || form.querySelector( '[type=submit], button:not([type])' );
		var target = ( button && button.getAttribute( 'formtarget' ) ) || form.getAttribute( 'target' ) || '';
		var from = button && button.hasAttribute( 'data-nsat-works' ) ? button : form.closest( '[data-nsat-works]' );
		var words = from ? from.getAttribute( 'data-nsat-works' ) : '';
		if ( ! button || ! words || ( target && '_self' !== target ) || 'dialog' === form.getAttribute( 'method' ) ) {
			return;
		}
		// After the plugin's own handlers: a form they stopped is not being sent.
		w.setTimeout( function () {
			if ( ! e.defaultPrevented ) {
				beside( button, words );
			}
		}, 0 );
	} );

	// The «back» of the browser shows the page as it was left: nothing works there any more.
	w.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) {
			Array.prototype.forEach.call( d.querySelectorAll( '.nsat-motion-busy' ), function ( button ) {
				if ( button.nsatBeside ) {
					button.nsatBeside.remove();
				}
			} );
		}
	} );

	w.NsatMotion = { panel: panel, beside: beside, press: press, version: '1.0.0' };
}( window, document ) );
