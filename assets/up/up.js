/**
 * Up block 1.0.4: a big button «Up» at the lower right of every page that can be scrolled.
 *
 *   It comes as soon as the tabs have gone off the screen (no tabs: the heading). One press: the top of the page. There the same button says «Back» and brings
 *   him to the very place he came from; the Back arrow of the browser does the same. It goes away when he scrolls on by himself.
 *
 *   Nothing that can be pressed, no answer and no words lie under it, however wide they are.
 *   On a phone a page is one column from edge to edge, there is no free place for it: it has a place of its own, a strip across the
 *   bottom of the screen; the page ends above the strip and has as much more room at its end. On a wide screen it stands low at the
 *   edge, a little higher or beside a column of buttons; no room → it waits until he scrolls on, for less than a screen and never at
 *   the end of the page: then it gets the strip there too. A bar of the plugin's own at the bottom stays free, the strip stands
 *   above it. While he types on a phone it is hidden.
 *
 *   data-nsat-cover    on a thing of the plugin's own that must stay free too (a picture, a sum)
 *   data-nsat-tabs     on the tabs, when they are neither .nav-tab-wrapper of WordPress nor role="tablist"
 *
 * Works together with the stay block of the same plugin (its way back), and without it.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatUp ) {
		return;
	}
	var DOES = 'a[href], button, input:not([type="hidden"]), select, textarea, summary, label, iframe, [role="button"], [role="tab"], [role="textbox"], [contenteditable="true"], [data-nsat-cover]';
	var PRESS = DOES + ', [tabindex]:not([tabindex="-1"])';
	var ANSWER = '.notice, .updated, .error, [role="alert"], [role="status"], [data-nsat-told]';
	var FIELD = 'input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"]):not([type="range"]), textarea, [contenteditable="true"]';
	var ARROW = 'M12 4.5 22 19H2z';
	var EDGE = 16; // how far it stands from the edge
	var LOW = 24; // how much higher than the bottom it may stand
	var AIR = 6; // nothing that can be pressed is nearer than this; in a crowded list 2
	var WAIT = 0.8; // so many screens it may wait for a free place, then it gets a place of its own
	var button = null;
	var strip = null; // its own place at the bottom of the screen
	var spare = null; // as much more room at the end of the page
	var own = false; // it stands in the strip now
	var last = 0; // where the page stood when it was seen last
	var root = null;
	var from = null; // where he was when he pressed: { y, node, top, focus }
	var lift = 0; // how far it was moved up …
	var aside = 0; // … and to the middle
	var timer = 0;
	var step = null; // the step in the history of the browser
	var moving = false; // we scroll now, not he

	function calm() {
		return w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}
	function draw( back ) {
		var svg = d.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		var path = d.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		path.setAttribute( 'd', ARROW );
		svg.appendChild( path );
		button.textContent = '';
		button.appendChild( svg );
		button.appendChild( d.createTextNode( button.getAttribute( back ? 'data-label-back' : 'data-label-up' ) ) );
		button.classList.toggle( 'is-back', back );
	}

	/* ------------------------------------------------------------ a free place */

	function pushed( list, r ) {
		if ( r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < w.innerHeight && r.right > 0 && r.left < w.innerWidth ) {
			list.push( r );
		}
	}
	/** Only the words and pictures of a thing, without its empty end. */
	function inked( list, node ) {
		var walk = d.createTreeWalker( node, w.NodeFilter.SHOW_TEXT | w.NodeFilter.SHOW_ELEMENT );
		var range = d.createRange();
		var x;
		while ( ( x = walk.nextNode() ) ) {
			if ( 3 === x.nodeType ) {
				if ( x.nodeValue.trim() ) {
					range.selectNodeContents( x );
					Array.prototype.forEach.call( range.getClientRects(), pushed.bind( null, list ) );
				}
			} else if ( /^(IMG|SVG|INPUT|SELECT|TEXTAREA|BUTTON|VIDEO|CANVAS)$/i.test( x.tagName ) ) {
				pushed( list, x.getBoundingClientRect() );
			}
		}
	}
	/** The tabs have gone off the screen? Tabs that never go (they stand still at the edge): more than one screen down. The very end of a short page counts too. */
	function gone() {
		if ( w.scrollY < 1 ) {
			return false;
		}
		if ( w.scrollY > w.innerHeight || ( w.scrollY > w.innerHeight / 4 && w.scrollY >= d.documentElement.scrollHeight - w.innerHeight - 2 ) ) {
			return true;
		}
		var bar = d.getElementById( 'wpadminbar' );
		var edge = bar && 'fixed' === w.getComputedStyle( bar ).position ? bar.getBoundingClientRect().bottom : 0;
		var tabs = [ '[data-nsat-tabs]', '.nav-tab-wrapper', '[role="tablist"]', 'h1' ].map( function ( name ) {
			return Array.prototype.filter.call( root.querySelectorAll( name ), function ( n ) {
				return n.getClientRects().length;
			} )[ 0 ];
		} ).filter( Boolean )[ 0 ];
		return !! tabs && tabs.getBoundingClientRect().bottom <= edge;
	}
	/** What stands on the screen now: a thing that can be pressed as a whole, an answer as wide as the page only by its words. */
	function things() {
		var list = [];
		Array.prototype.forEach.call( d.querySelectorAll( PRESS + ', ' + ANSWER ), function ( n ) {
			if ( n.checkVisibility && ! n.checkVisibility() ) {
				return; // inside a closed opener
			}
			if ( n === button || n === root || n.contains( button ) || ( n.closest( '#adminmenumain, #wpadminbar' ) && ! w.matchMedia( '(max-width: 782px)' ).matches ) ) {
				return;
			}
			var r = n.getBoundingClientRect();
			if ( r.bottom <= 0 || r.top >= w.innerHeight || ! r.width || ! r.height || 'hidden' === w.getComputedStyle( n ).visibility ) {
				return;
			}
			var answer = n.matches( ANSWER );
			if ( answer && ! n.matches( PRESS ) && r.height > w.innerHeight * 0.6 ) {
				return; // a part of the screen that only carries the name of an answer
			}
			if ( ! n.matches( DOES ) && ( answer ? r.width > w.innerWidth * 0.55 : r.height > w.innerHeight * 0.6 ) ) {
				inked( list, n ); // an answer, or a large box that only scrolls: what is in it counts by itself
				return;
			}
			pushed( list, r );
		} );
		var foot = d.getElementById( 'wpfooter' ); // «Version 7.2» of WordPress at the foot of the page
		if ( foot ) {
			inked( list, foot );
		}
		return list;
	}
	/** Words and pictures of the screen near the bottom: a price or a reason is as much in the way as a button. */
	function words( node, zone, list ) {
		Array.prototype.forEach.call( node.childNodes, function ( x ) {
			if ( 3 === x.nodeType ) {
				if ( x.nodeValue.trim() ) {
					var range = d.createRange();
					range.selectNodeContents( x );
					Array.prototype.forEach.call( range.getClientRects(), pushed.bind( null, list ) );
				}
				return;
			}
			if ( 1 !== x.nodeType || x === button || x.hidden ) {
				return;
			}
			if ( 'DETAILS' === node.tagName && ! node.open && 'SUMMARY' !== x.tagName ) {
				return; // inside a closed opener: it has places on paper, but nobody sees it
			}
			var r = x.getBoundingClientRect();
			if ( r.height && ( r.bottom < zone || r.top > w.innerHeight ) ) {
				return; // far above or below the place of the button
			}
			if ( 'hidden' === w.getComputedStyle( x ).visibility ) {
				return;
			}
			if ( /^(img|svg|video|canvas|input|select|textarea)$/i.test( x.tagName ) ) {
				pushed( list, r );
				return;
			}
			words( x, zone, list );
		} );
	}
	/** Bars that stand still at the edge of the window are passed over as a whole. */
	function bars() {
		var list = [];
		var box = button.getBoundingClientRect();
		[ box.left + 4, ( box.left + box.right ) / 2, box.right - 4 ].forEach( function ( x ) {
			for ( var y = w.innerHeight - EDGE; y > w.innerHeight * 0.4; y -= 24 ) {
				d.elementsFromPoint( Math.max( 1, Math.min( w.innerWidth - 2, x ) ), y ).forEach( function ( n ) {
					for ( var k = 0; n && n !== d.body && k < 6; k++, n = n.parentElement ) {
						var pos = n === button ? '' : w.getComputedStyle( n ).position;
						var r = 'fixed' === pos || 'sticky' === pos ? n.getBoundingClientRect() : null;
						if ( r && r.height < w.innerHeight * 0.5 && list.indexOf( r ) < 0 ) {
							if ( 'fixed' === pos || Math.abs( w.innerHeight - r.bottom ) < 3 ) {
								list.push( r );
							}
						}
						if ( pos && 'static' !== pos && 'relative' !== pos ) {
							break;
						}
					}
				} );
			}
		} );
		return list;
	}
	function free( list, size, side, at, limit, air ) {
		for ( var n = 0; n < 200 && at <= limit; n++ ) {
			var top = w.innerHeight - EDGE - at - size.height - air;
			var bottom = w.innerHeight - EDGE - at + air;
			var hit = null;
			for ( var i = 0; i < list.length; i++ ) {
				if ( list[ i ].left < side.right + air && list[ i ].right > side.left - air && list[ i ].top < bottom && list[ i ].bottom > top && ( ! hit || list[ i ].top < hit.top ) ) {
					hit = list[ i ];
				}
			}
			if ( ! hit ) {
				return at;
			}
			at = Math.ceil( w.innerHeight - EDGE - hit.top + air + 1 );
		}
		return -1;
	}
	/* ------------------------------------------------------------ a place of its own */

	function phone() {
		return w.matchMedia( '(max-width: 782px)' ).matches;
	}
	/** How high a bar of somebody else stands that is fixed to the bottom of the window: nothing of it may be covered. */
	function under( left, right ) {
		var high = 0;
		[ left + 8, ( left + right ) / 2, right - 8 ].forEach( function ( x ) {
			d.elementsFromPoint( x, w.innerHeight - 2 ).forEach( function ( n ) {
				for ( var k = 0; n && n !== d.body && n !== strip && k < 6; k++, n = n.parentElement ) {
					var css = w.getComputedStyle( n );
					if ( 'fixed' === css.position || ( 'sticky' === css.position && 'auto' !== css.bottom ) ) {
						var r = n.getBoundingClientRect();
						if ( r.height < w.innerHeight * 0.5 && Math.abs( w.innerHeight - r.bottom ) < 3 ) {
							high = Math.max( high, w.innerHeight - r.top );
						}
						break;
					}
					if ( 'absolute' === css.position ) {
						break;
					}
				}
			} );
		} );
		return Math.ceil( high );
	}
	function lay() {
		var page = phone() ? null : d.getElementById( 'wpcontent' );
		var r = page ? page.getBoundingClientRect() : { left: 0, right: d.documentElement.clientWidth };
		strip.style.left = Math.max( 0, r.left ) + 'px';
		strip.style.right = Math.max( 0, d.documentElement.clientWidth - r.right ) + 'px';
		strip.style.bottom = under( Math.max( 0, r.left ), r.right ) + 'px';
	}
	/** The last thing of the page can be scrolled out above the strip. A page that is not scrolled stays as it is. */
	function room() {
		spare.hidden = ! own || d.documentElement.scrollHeight - spare.offsetHeight <= w.innerHeight;
	}
	function dock( yes ) {
		own = yes;
		strip.classList.toggle( 'is-own', yes );
		d.documentElement.classList.toggle( 'nsat-up-own', yes ); // the keyboard does not lead him under the strip
		strip.removeAttribute( 'style' );
		if ( yes ) {
			lift = aside = 0;
			button.style.visibility = '';
			button.style.removeProperty( '--nsat-up-aside' );
			button.style.removeProperty( '--nsat-up-lift' );
			lay();
		}
		room();
	}
	function show( yes ) {
		button.hidden = ! yes;
		strip.hidden = ! yes;
		last = w.scrollY;
	}
	function settle() {
		if ( button.hidden ) {
			return;
		}
		if ( own ) {
			lay();
			return;
		}
		var box = button.getBoundingClientRect();
		var size = { height: box.height };
		var side = { left: box.left, right: box.right };
		var still = bars();
		var sign = 'rtl' === button.dir ? 1 : -1;
		side.left -= sign * aside; // where it stands when nothing pushes it to the side
		side.right -= sign * aside;
		// It stands low: above a bar that stands still at the bottom, a little higher at most. It never jumps up the screen.
		var low = Math.max( 0, free( still, size, side, 0, w.innerHeight * 0.45, 0 ) ) + LOW;
		var list = things().concat( still );
		words( root, w.innerHeight - EDGE - low - size.height - 2 * AIR, list );
		var air = AIR;
		function where( by ) {
			return free( list, size, { left: side.left + sign * by, right: side.right + sign * by }, 0, low, air );
		}
		var by = 0;
		var at = where( 0 );
		if ( at < 0 ) {
			air = 2;
			at = where( 0 );
		}
		if ( at < 0 ) { // a column of buttons at the very edge: beside it
			for ( by = 80; at < 0 && by <= w.innerWidth * 0.35; by += 40 ) {
				at = where( by );
			}
			by = at < 0 ? 0 : by - 40;
		}
		if ( at < 0 && ( Math.abs( w.scrollY - last ) > w.innerHeight * WAIT || w.scrollY >= d.documentElement.scrollHeight - w.innerHeight - 2 ) ) {
			dock( true ); // it has waited long enough
			return;
		}
		button.style.visibility = at < 0 ? 'hidden' : ''; // no room low down: it waits until he scrolls on
		if ( at >= 0 ) {
			last = w.scrollY;
		}
		if ( at >= 0 && ( at !== lift || by !== aside ) ) {
			lift = at;
			aside = by;
			button.style.setProperty( '--nsat-up-aside', sign * by + 'px' );
			button.style.setProperty( '--nsat-up-lift', -at + 'px' );
			button.classList.remove( 'is-moved' );
			void button.offsetWidth;
			button.classList.add( 'is-moved' );
		}
	}

	/* ------------------------------------------------------------ comes and goes */

	function typing() {
		var a = d.activeElement;
		return !! a && a.matches( FIELD ) && w.matchMedia( '(pointer: coarse)' ).matches;
	}
	function look() {
		if ( from && ! moving && w.scrollY > 40 ) { // he went on by himself
			over();
		}
		var seen = ( !! from || gone() ) && ! typing();
		if ( seen === ! button.hidden ) {
			return;
		}
		if ( seen ) {
			draw( !! from );
		}
		show( seen );
	}
	function later( ms ) {
		w.clearTimeout( timer );
		timer = w.setTimeout( function () {
			room();
			look();
			settle();
			button.classList.remove( 'is-going' );
		}, ms || 120 );
	}
	function over() {
		from = null;
		draw( false );
		if ( step ) {
			var it = step;
			step = null;
			it.over();
		}
	}
	/** The Back arrow of the browser brings him back, too. */
	function way( back ) {
		if ( w.NsatStay && w.NsatStay.way && d.querySelector( '[data-nsat-stay]' ) ) {
			return w.NsatStay.way( back );
		}
		var spent = false;
		function pop() {
			if ( ! spent ) {
				spent = true;
				w.removeEventListener( 'popstate', pop );
				back();
			}
		}
		w.history.scrollRestoration = 'manual';
		w.addEventListener( 'pagehide', function () {
			w.history.scrollRestoration = 'auto'; // he comes back from another page to where he was
		} );
		w.history.pushState( Object.assign( {}, w.history.state, { nsatUp: 1 } ), '' );
		w.addEventListener( 'popstate', pop );
		return {
			over: function () {
				if ( ! spent ) {
					spent = true;
					w.removeEventListener( 'popstate', pop );
					if ( w.history.state && w.history.state.nsatUp ) {
						w.history.back();
					}
				}
			}
		};
	}
	function run( to, then ) {
		var quick = calm();
		var stop = Date.now() + 1500;
		var far = w.innerHeight * 1.2; // the drive is seen, but it is short on a long page too
		moving = true;
		if ( ! quick && Math.abs( w.scrollY - to() ) > far ) {
			w.scrollTo( { top: to() + ( w.scrollY > to() ? far : -far ), behavior: 'instant' } );
		}
		w.scrollTo( { top: to(), behavior: quick ? 'instant' : 'smooth' } );
		( function wait() {
			if ( Math.abs( w.scrollY - to() ) > 1 && Date.now() < stop ) {
				w.setTimeout( wait, 40 );
				return;
			}
			if ( Math.abs( w.scrollY - to() ) > 1 ) {
				w.scrollTo( { top: to(), behavior: 'instant' } );
			}
			w.setTimeout( function () {
				moving = false;
				then();
				later( 60 );
			}, 60 );
		}() );
	}
	function up() {
		var node = d.elementsFromPoint( w.innerWidth / 2, w.innerHeight / 2 ).filter( function ( n ) {
			return root.contains( n ) && n !== root;
		} )[ 0 ] || null;
		var place = { y: w.scrollY, node: node, top: node ? node.getBoundingClientRect().top : 0 };
		run( function () {
			return 0;
		}, function () {
			from = place;
			draw( true );
			step = way( back );
			root.tabIndex = root.tabIndex < 0 ? -1 : root.tabIndex;
			root.focus( { preventScroll: true } );
		} );
	}
	function back() {
		var place = from;
		if ( ! place ) {
			return;
		}
		over();
		run( function () {
			var most = d.documentElement.scrollHeight - w.innerHeight;
			var y = place.node && place.node.isConnected && place.node.getClientRects().length ? w.scrollY + place.node.getBoundingClientRect().top - place.top : place.y;
			return Math.round( Math.max( 0, Math.min( most, y ) ) );
		}, function () {
			button.focus( { preventScroll: true } );
		} );
	}

	function start() {
		var place = d.querySelector( '[data-nsat-up]' );
		if ( ! place || d.querySelector( '[data-newsagent-up]' ) ) {
			return; // another plugin's one stands on this screen already
		}
		root = place.closest( '.wrap' ) || place.parentNode;
		button = d.createElement( 'button' );
		button.type = 'button';
		button.className = 'nsat-up';
		button.hidden = true;
		button.setAttribute( 'data-newsagent-up', '' );
		button.setAttribute( 'data-label-up', place.getAttribute( 'data-label-up' ) );
		button.setAttribute( 'data-label-back', place.getAttribute( 'data-label-back' ) );
		var home = root.closest( '[dir]' );
		button.dir = home ? home.dir : d.documentElement.dir || 'ltr';
		button.lang = ( root.closest( '[lang]' ) || d.documentElement ).lang;
		button.style.fontFamily = w.getComputedStyle( root ).fontFamily;
		strip = d.createElement( 'div' );
		strip.className = 'nsat-up-place';
		strip.hidden = true;
		strip.dir = button.dir;
		strip.appendChild( button );
		spare = d.createElement( 'div' );
		spare.className = 'nsat-up-spare';
		spare.hidden = true;
		d.body.appendChild( spare );
		d.body.appendChild( strip ); // a part of the screen that is redrawn does not take it away, and its place in the page is left as it came
		draw( false );
		dock( phone() );
		button.addEventListener( 'click', function () {
			( from ? back : up )();
		} );
		w.addEventListener( 'scroll', function () {
			var was = button.hidden;
			if ( ! moving ) {
				look();
			}
			if ( ( was && ! button.hidden ) || own || ( ! moving && 'hidden' === button.style.visibility && Math.abs( w.scrollY - last ) > w.innerHeight * WAIT ) ) {
				settle(); // it never comes on top of something and never waits long
			}
			button.classList.add( 'is-going' ); // the page still runs under it: a press meant for the page goes to the page
			later();
		}, { passive: true } );
		var narrow = phone();
		var wide = w.innerWidth;
		w.addEventListener( 'resize', function () {
			if ( phone() !== narrow || w.innerWidth !== wide ) {
				narrow = phone();
				wide = w.innerWidth;
				dock( narrow );
			}
			later();
		} );
		[ 'focusin', 'focusout', 'click', 'toggle', 'input', 'nsat-stay' ].forEach( function ( name ) {
			d.addEventListener( name, function () {
				later( 60 );
			}, true );
		} );
		if ( w.ResizeObserver ) { // rows that came or went by themselves
			new w.ResizeObserver( function () {
				later();
			} ).observe( root );
		}
		w.setInterval( function () { // an answer that was put in the place of something as high as it
			if ( ! button.hidden && ! d.hidden && ! moving ) {
				settle();
			}
		}, 1500 );
		later();
	}
	w.NsatUp = { look: later, version: '1.0.4' };
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}( window, document ) );
