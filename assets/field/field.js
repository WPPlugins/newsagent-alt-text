/**
 * Text field block 1.1.0: type into it, dictate into it, clear it, get it back, save it.
 *
 * What stands in the field belongs to the person. It can be corrected at any moment: while the microphone listens, in the middle of a
 * phrase, after the microphone is off, after saving. The block remembers only WHERE the phrase being spoken stands, never the text, so
 * nothing the person did can be written over; no word is lost and none is doubled. Nothing is saved until the person saves it.
 * The voice goes to the speech recognition of the browser, never to the plugin.
 *
 * field.php prints it: <?php nsat_field( array( 'id' => 'my-text', 'name' => 'my_text', 'value' => $text, 'placeholder' => '…', 'max' => 500 ) ); ?>
 *   data-lang="uk"        language of the voice = language of the screen
 *   data-max="500"        how many characters fit (none = no limit)
 *   data-keep="card-12"   a name for the unsaved text, so that a reload does not eat it; one per thing that is edited, "0" = do not keep
 *   data-first="our text"  a request made by us stands in the field: after any change «Bring back the first text» puts ours in again, and the
 *                         person's own text waits under «Bring the text back»
 *   data-saved="1"        this page answers a save that worked: the kept unsaved text is forgotten and «Saved» is shown
 *
 *   var f = NsatField.get( element );             the element, the field in it, or its id
 *   f.onSave( function ( text ) { return fetch( … ).then( … ); } );      adds «Save»; resolve = saved, reject( 'words for the person' ) = refused
 *   f.finish().then( function ( text ) { … } );  microphone off, the last words are in, here is the text: use it before your own save
 *   f.saved( text );                             your own save worked with this text
 *   f.text( 'new text' );                        put another text in; without an argument: read it
 *   NsatField.start( part );                      fields added to the page later
 * A form is sent only after the last spoken words are in the field. Every change sends the usual «input» event.
 */
( function ( w, d ) {
	'use strict';
	if ( w.NsatField ) {
		return;
	}
	var VOICES = { uk: 'uk-UA', ru: 'ru-RU', en: 'en-US', pl: 'pl-PL', de: 'de-DE', es: 'es-ES', pt: 'pt-PT', fr: 'fr-FR', it: 'it-IT', zh: 'zh-CN', ja: 'ja-JP', ko: 'ko-KR', hi: 'hi-IN', he: 'he-IL', ar: 'ar-SA', id: 'id-ID' };
	var MIC = 'M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V22h2v-3.08A7 7 0 0 0 19 12h-2z';
	var BIN = 'M9 3h6l1 2h4v2H4V5h4l1-2zM6 9h12l-1 12H7L6 9zm4 2v8h1.5v-8H10zm2.5 0v8H14v-8h-1.5z';
	var CALL = 'text-field-listens'; // one microphone a page: every copy of this block, in any plugin, hears this
	var LAST_WORDS = 2500; // how long to wait for the last words after «stop»
	var IDLE = 1000; // after this pause in typing the cursor may move on with the spoken words

	var agent = navigator.userAgent;
	var phone = /Android|iPhone|iPad|Mobile/i.test( agent ) || ( /Mac/.test( agent ) && navigator.maxTouchPoints > 1 );
	var Voice = navigator.brave ? null : ( w.SpeechRecognition || w.webkitSpeechRecognition || null ); // Brave has the name, not the service

	/* ------------------------------------------------------------ words */

	var WORD = /[\p{L}\p{M}\p{N}'’ʼ_-]/u;
	var PACKED = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}ー]/u; // written without spaces
	var CLOSES = /[.,!?;:)\]}»”…%،؛؟。、！？]/;
	var OPENS = /[([{«„“¿¡#@/]/;
	var TOKEN = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}ー]|[^\s\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}ー]+/gu;

	function solid( c ) {
		return !! c && WORD.test( c ) && ! PACKED.test( c );
	}
	/** Is a space needed between these two characters? */
	function gap( a, b ) {
		return !! a && !! b && ! /\s/.test( a ) && ! /\s/.test( b ) && ! PACKED.test( a ) && ! PACKED.test( b ) && ! OPENS.test( a ) && ! CLOSES.test( b );
	}
	function join( a, b ) {
		return a + ( gap( a.slice( -1 ), b.charAt( 0 ) ) ? ' ' : '' ) + b;
	}
	function tidy( t ) {
		return t.replace( /\s+/g, ' ' ).trim();
	}
	function bare( t ) {
		return t.toLowerCase().replace( /[^\p{L}\p{M}\p{N}]/gu, '' );
	}
	/**
	 * The recognizer sends the whole phrase again and again and changes its mind on the way. `head` = the beginning of the phrase the
	 * person has already taken into their own hands. Returns what comes after it in the newest version of the phrase.
	 */
	function tail( head, phrase ) {
		var h = bare( head );
		if ( ! h ) {
			return phrase;
		}
		var row = [];
		var best = Infinity;
		var cut = 0;
		var m;
		for ( var i = 0; i <= h.length; i++ ) {
			row[ i ] = i;
		}
		TOKEN.lastIndex = 0;
		while ( ( m = TOKEN.exec( phrase ) ) ) {
			var near = Infinity; // the nearest the beginning comes to `head` inside this word: a word may be heard only in part yet
			var letters = bare( m[ 0 ] );
			for ( var c = 0; c < letters.length; c++ ) {
				var diag = row[ 0 ];
				row[ 0 ]++;
				for ( i = 1; i <= h.length; i++ ) {
					var up = row[ i ];
					row[ i ] = Math.min( up + 1, row[ i - 1 ] + 1, diag + ( letters[ c ] === h[ i - 1 ] ? 0 : 1 ) );
					diag = up;
				}
				near = Math.min( near, row[ h.length ] );
			}
			if ( near < best ) {
				best = near;
				cut = m.index + m[ 0 ].length;
			} else if ( ! letters && cut === m.index ) {
				cut += m[ 0 ].length;
			}
		}
		return phrase.slice( cut ).trim();
	}

	/* ------------------------------------------------------------ small things */

	function make( tag, cls, text ) {
		var node = d.createElement( tag );
		node.className = cls;
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}
	function button( cls, text ) {
		var node = make( 'button', cls, text );
		node.type = 'button';
		return node;
	}
	function icon( path ) {
		var svg = d.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		var line = d.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		line.setAttribute( 'd', path );
		svg.appendChild( line );
		return svg;
	}
	function voiceOf( lang ) {
		var m = /^([a-z]{2,3})(?:[-_]([A-Za-z]{2})(?![A-Za-z]))?/.exec( lang || '' );
		if ( m && m[ 2 ] ) {
			return m[ 1 ] + '-' + m[ 2 ].toUpperCase();
		}
		return m ? VOICES[ m[ 1 ] ] || m[ 1 ] : 'en-US';
	}

	/* ------------------------------------------------------------ one field */

	function build( root ) {
		if ( root.nsatField ) {
			return root.nsatField;
		}
		var box = root.querySelector( 'textarea, input[type=text], input[type=search], input:not([type])' );
		if ( ! box || box.readOnly || box.disabled ) {
			return null;
		}
		var tall = 'TEXTAREA' === box.tagName;
		var max = parseInt( root.getAttribute( 'data-max' ), 10 ) || ( box.maxLength > 0 ? box.maxLength : Infinity );
		var label = function ( k, fallback ) {
			return root.getAttribute( 'data-label-' + k ) || fallback;
		};

		var frame = make( 'div', 'nsat-field__frame' );
		var bar = make( 'div', 'nsat-field__bar' );
		var back = button( 'nsat-field__back', label( 'back', 'Bring the text back' ) );
		var mic = button( 'nsat-field__mic' );
		var bin = button( 'nsat-field__bin' );
		var waves = make( 'span', 'nsat-field__waves' );
		var hears = make( 'span', 'nsat-field__hears', label( 'listening', 'Listening' ) );
		var foot = make( 'div', 'nsat-field__foot' );
		var status = make( 'p', 'nsat-field__status' );
		var keep = null; // the «Save» button
		var ourText = root.getAttribute( 'data-first' ); // a ready request made by us
		var again = null; // «Bring back the first text»
		if ( null !== ourText ) {
			ourText = ourText.replace( /\r\n?/g, '\n' );
			again = button( 'nsat-field__back nsat-field__first', label( 'first', 'Bring back the first request' ) );
			foot.appendChild( again );
		}

		root.classList.add( tall ? 'is-tall' : 'is-line' );
		box.classList.add( 'nsat-field__text' );
		box.parentNode.insertBefore( frame, box );
		frame.appendChild( box );
		for ( var i = 0; i < 4; i++ ) {
			waves.appendChild( make( 'span', '' ) );
		}
		waves.setAttribute( 'aria-hidden', 'true' );
		mic.appendChild( icon( MIC ) );
		mic.appendChild( waves );
		mic.appendChild( hears );
		bin.appendChild( icon( BIN ) );
		bin.title = label( 'clear', 'Clear the field' );
		bin.setAttribute( 'aria-label', bin.title );
		status.setAttribute( 'role', 'status' );
		back.hidden = true;
		bar.appendChild( mic );
		bar.appendChild( bin );
		( tall ? bar : foot ).insertBefore( back, ( tall ? bar : foot ).firstChild );
		frame.appendChild( bar );
		foot.appendChild( status );
		root.appendChild( foot );

		var rec = null; // the recognizer we listen to; anything another one says is not ours
		var on = false; // the person wants to dictate
		var ending = false; // the microphone is off, the last words are on their way
		var waiting = []; // who waits for the end
		var timer = 0;
		var used = 0; // how many results of this session are finished with
		// Where the phrase being spoken stands: from `start` a space `lead`, the words `live`, a space `trail`. `head` = its first words, already
		// in the person's hands. `home` = the person was typing there when the words came: the cursor stays with them until they pause (-1: no).
		var spot = null;
		var resume = null; // { from, to }: the cursor was left at `from`, the talk goes on at `to`
		// A letter or a comma put right in the middle of the text is a correction, not a new place to speak: the talk goes on where it was.
		var mark = -1; // where the last spoken words end
		var fixed = -1; // where the cursor was left by a correction; -1: the cursor was put where it stands on purpose
		var mine = null; // { from, to }: what the person is typing now, letter after letter
		var last = box.value; // what the field held when we last looked
		var caret = last.length; // the cursor while the field has no focus
		var ours = false; // the event comes from this block
		var typed = 0; // when the person last changed the field
		var composing = false;
		var held = null; // spoken words that wait for the keyboard
		var gone = null; // what the bin took
		var tallWas = 0; // emptied by the bin, the field stays as tall as it was until something is written: the bin does not run away from the finger
		var savedText = null;
		var saving = false;
		var quick = 0; // sessions in a row that ended at once with nothing
		var began = 0;
		var base = box.defaultValue; // what the site had when this page was made
		var KEY = '';

		var name = root.getAttribute( 'data-keep' );
		if ( '0' !== name && ( name || box.id || box.name ) ) {
			KEY = 'nsat-field:' + ( name || location.pathname + location.search + '#' + ( box.id || box.name ) );
		}

		function say( text, kind ) {
			status.textContent = text || ( Voice ? '' : label( 'none', 'This browser cannot turn the voice into text.' ) + ' ' + keys() );
			status.className = 'nsat-field__status' + ( kind ? ' is-' + kind : '' );
		}
		function grow() {
			tallWas = box.value ? 0 : tallWas;
			if ( tall && box.clientWidth ) {
				var y = w.scrollY;
				box.style.height = 'auto';
				box.style.height = Math.max( tallWas, box.scrollHeight + box.offsetHeight - box.clientHeight ) + 'px';
				if ( w.scrollY !== y ) {
					w.scrollTo( w.scrollX, y );
				}
			}
		}
		function remember() {
			if ( ! KEY ) {
				return;
			}
			try {
				if ( ( box.value && box.value !== base ) || null !== gone ) {
					w.sessionStorage.setItem( KEY, JSON.stringify( { base: base, text: box.value, gone: gone } ) );
				} else {
					w.sessionStorage.removeItem( KEY );
				}
			} catch ( e ) {} // no storage: nothing to keep it in
		}
		function look() {
			var full = !! box.value;
			if ( bin.disabled === full ) {
				if ( ! full && d.activeElement === bin && ! back.hidden ) {
					back.focus();
				}
				bin.disabled = ! full;
			}
			if ( again ) {
				again.disabled = box.value === ourText;
			}
			if ( keep && ! saving ) {
				var same = null !== savedText && savedText === box.value;
				keep.textContent = same ? label( 'saved', 'Saved' ) : label( 'save', 'Save' );
				keep.classList.toggle( 'is-saved', same );
			}
		}
		/** The field has changed: by us or by the person. */
		function after() {
			last = box.value;
			look();
			grow();
			remember();
		}
		function tell( kind ) {
			ours = true;
			box.dispatchEvent( new Event( kind, { bubbles: true } ) );
			ours = false;
		}
		function focused() {
			return d.activeElement === box;
		}
		function cursor() {
			return focused() ? box.selectionEnd : caret;
		}
		/** A cursor inside a word means the end of that word: a word is never torn. */
		function whole( v, p ) {
			while ( solid( v.charAt( p - 1 ) ) && solid( v.charAt( p ) ) ) {
				p++;
			}
			return p;
		}

		/** Nothing stands before this place in its line: nobody is typing there, so no space is needed. */
		function first( v, p ) {
			return ! p || v.charAt( p - 1 ) === '\n';
		}

		/* ---------------- where the phrase stands ---------------- */

		function liveStart() {
			return spot.start + spot.lead.length;
		}
		function liveEnd() {
			return liveStart() + spot.live.length;
		}

		/** Write the newest version of the phrase over its older version, and touch nothing else. */
		function render( phrase ) {
			var v = box.value;
			var a = focused() ? box.selectionStart : caret;
			var b = cursor();
			var idle = Date.now() - typed > IDLE;
			if ( ! spot ) {
				// A new phrase begins where the cursor stands. A selection is not replaced: it begins after it.
				var at = whole( v, b );
				if ( resume && at === resume.from ) {
					at = resume.to;
				}
				if ( fixed >= 0 && fixed === b && mark > at ) {
					at = mark;
				}
				resume = null;
				spot = { start: at, lead: '', live: '', trail: '', head: '', home: idle || first( v, whole( v, b ) ) ? -1 : whole( v, b ) };
				if ( idle ) {
					a = b = at;
				}
			}
			var live = tail( spot.head, phrase );
			var from = spot.start;
			var oldEnd = liveEnd();
			var follow = a === b && ( spot.home < 0 ? b === oldEnd : idle && whole( v, b ) === spot.home );
			if ( follow ) {
				spot.home = -1;
			}
			var to = oldEnd + spot.trail.length;
			var before = v.slice( 0, from );
			var behind = v.slice( to );
			// While the person types right before the words, a space is kept between the two hands.
			var lead = live && ( gap( before.slice( -1 ), live.charAt( 0 ) ) || ( ! first( v, from ) && spot.home === from && solid( live.charAt( 0 ) ) ) ) ? ' ' : '';
			var full = false;
			var room = Math.max( 0, max - before.length - behind.length - lead.length - ( gap( live.slice( -1 ), behind.charAt( 0 ) ) ? 1 : 0 ) );
			if ( live.length > room ) {
				full = true;
				live = ( solid( live.charAt( room ) ) ? live.slice( 0, room ).replace( /\S*$/, '' ) : live.slice( 0, room ) ).trim(); // whole words only
				lead = live ? lead : '';
			}
			var trail = gap( ( before + lead + live ).slice( -1 ), behind.charAt( 0 ) ) ? ' ' : '';
			spot.lead = lead;
			spot.live = live;
			spot.trail = trail;
			var end = liveEnd();
			var shift = end + trail.length - to;
			var move = function ( p ) {
				return follow ? end : ( p <= from ? p : ( p >= to ? p + shift : Math.min( p, end ) ) );
			};
			var next = before + lead + live + trail + behind;
			if ( next !== v ) {
				var top = box.scrollTop;
				box.value = next;
				caret = move( b );
				fixed = fixed < 0 ? -1 : ( fixed === b ? caret : move( fixed ) );
				if ( focused() ) {
					box.setSelectionRange( move( a ), caret );
				}
				last = next;
				tell( 'input' );
				after();
				box.scrollTop = top;
				if ( ! tall && follow ) {
					box.scrollLeft = box.scrollWidth;
				}
			}
			if ( full ) {
				leave();
				say( label( 'full', 'The field is full. The words after this did not fit in.' ), 'bad' );
			}
		}

		/** The person changed the field. Find what they changed and keep the place of the phrase true. */
		function hand() {
			var o = last;
			var v = box.value;
			if ( o === v ) {
				return;
			}
			var tailLength = 0;
			var limit = Math.min( o.length, v.length );
			// The cursor stands at the end of what was typed: it tells which of two equal letters is the new one.
			var here = focused() && v.length > o.length ? box.selectionEnd : 0;
			while ( tailLength < limit && tailLength < v.length - here && o.charAt( o.length - 1 - tailLength ) === v.charAt( v.length - 1 - tailLength ) ) {
				tailLength++;
			}
			var p = 0;
			while ( p < limit - tailLength && o.charAt( p ) === v.charAt( p ) ) {
				p++;
			}
			var oldEnd = o.length - tailLength;
			var newEnd = v.length - tailLength;
			var shift = v.length - o.length;
			mark = oldEnd <= mark ? mark + shift : ( p < mark ? newEnd : mark );
			if ( mine && p === mine.to && p === oldEnd ) {
				mine.to = newEnd;
			} else if ( mine && oldEnd === mine.to && p >= mine.from ) {
				mine.to = newEnd;
			} else {
				mine = { from: p, to: newEnd };
			}
			var left = newEnd;
			var right = newEnd;
			while ( left > 0 && ! /\s/.test( v.charAt( left - 1 ) ) ) {
				left--;
			}
			while ( right < v.length && ! /\s/.test( v.charAt( right ) ) ) {
				right++;
			}
			fixed = left < newEnd && ( left < mine.from || right > mine.to ) ? cursor() : -1;
			if ( ! spot ) {
				resume = resume && oldEnd <= resume.from ? { from: resume.from + shift, to: resume.to + shift } : null;
				return;
			}
			var l0 = liveStart();
			var l1 = liveEnd();
			if ( oldEnd <= spot.start ) {
				spot.start += shift; // before the phrase
				spot.home = oldEnd <= spot.home ? spot.home + shift : ( newEnd > p && newEnd === spot.start ? newEnd : -1 );
				return;
			}
			if ( p > l1 || ( p === l1 && ! ( solid( o.charAt( l1 - 1 ) ) && ( solid( v.charAt( p ) ) || oldEnd > p ) ) ) ) {
				if ( p < l1 + spot.trail.length ) {
					spot.trail = '';
				}
				return; // after the phrase
			}
			// Inside the phrase: everything up to the end of the word that was touched is the person's now. What was heard after it
			// stays with the phrase, what is still to come goes on from there.
			var done = Math.max( 0, Math.min( oldEnd, l1 ) - l0 );
			var ahead = p === oldEnd && ! solid( spot.live.charAt( done - 1 ) ) && ! /\s/.test( spot.live.slice( done ) ); // before the last word, it is still being heard
			while ( ! ahead && done < spot.live.length && ( p === oldEnd || solid( spot.live.charAt( done - 1 ) ) ) && solid( spot.live.charAt( done ) ) ) {
				done++;
			}
			spot.head = join( spot.head, spot.live.slice( 0, done ) );
			var rest = spot.live.slice( done );
			var from = oldEnd >= l1 ? newEnd : l0 + done + shift;
			var lead = /^\s*/.exec( rest )[ 0 ];
			spot = { start: from, lead: lead, live: rest.slice( lead.length ), trail: oldEnd > l1 ? '' : spot.trail, head: spot.head, home: from };
		}
		/** The phrase is over; what is seen stays. */
		function settle() {
			if ( spot && spot.home >= 0 && whole( box.value, cursor() ) === spot.home ) {
				resume = { from: spot.home, to: liveEnd() };
			}
			mark = spot ? liveEnd() : mark;
			spot = null;
		}

		/* ---------------- listening ---------------- */

		function hear( results ) {
			var list = [];
			for ( var i = used; i < results.length; i++ ) {
				var t = String( results[ i ][ 0 ].transcript || '' ).trim();
				// Chrome on a phone sends the growing phrase as many «final» results without confidence: the longer one takes the
				// place of the shorter one.
				var weak = results[ i ].isFinal && ! ( results[ i ][ 0 ].confidence > 0 );
				var before = list[ list.length - 1 ];
				if ( t && weak && before && before.weak && 0 === bare( t ).indexOf( bare( before.text ) ) ) {
					before.text = t;
				} else {
					list.push( { text: t, weak: weak, sure: results[ i ].isFinal && ! weak } );
				}
			}
			// Finished phrases are let go one by one, so that the next one begins where the cursor stands now. When the person has
			// touched the phrase, it is kept whole to its end: only so is it known which words are theirs already.
			while ( list.length && list[ 0 ].sure && ! ( spot && spot.head ) ) {
				used++;
				if ( list[ 0 ].text ) {
					render( list[ 0 ].text );
				}
				settle();
				list.shift();
				if ( ! rec ) {
					return;
				}
			}
			var all = list.reduce( function ( text, x ) {
				return join( text, x.text );
			}, '' );
			if ( all ) {
				render( all );
			}
			if ( list.length && list.every( function ( x ) {
				return x.sure;
			} ) ) {
				used = results.length;
				settle();
			}
		}
		/** Words are not put under a finger that is typing: they wait for the end of the word or for a pause. */
		function later( job ) {
			held = job;
			w.clearTimeout( timer );
			var wait = composing ? typed + IDLE - Date.now() : 0;
			if ( wait <= 0 || ( ending && ! composing ) ) {
				flush();
			} else {
				timer = w.setTimeout( flush, wait );
			}
		}
		function flush( now ) {
			w.clearTimeout( timer );
			var job = held;
			if ( ! job || ( ! now && composing && /^(zh|ja|ko)/.test( rec.lang ) ) ) {
				return; // in these languages the letters are still being chosen: they are not touched
			}
			held = null;
			if ( job ) {
				check();
				job();
			}
		}
		/** The plugin may have changed the field without a word to us. */
		function check() {
			if ( box.value !== last ) {
				hand();
				after();
			}
		}

		function paint() {
			var text = on ? label( 'stop', 'Stop dictating' ) : label( 'mic', 'Dictate' );
			mic.title = text;
			mic.setAttribute( 'aria-label', text );
			root.classList.toggle( 'is-listening', on );
		}
		/** The recognizer has nothing more to say. */
		function over() {
			var who = waiting;
			var spoke = rec;
			w.clearTimeout( ending );
			flush( true );
			settle();
			rec = null;
			held = null;
			ending = false;
			waiting = [];
			if ( spoke ) {
				tell( 'change' );
			}
			who.forEach( function ( ready ) {
				ready( box.value );
			} );
		}
		/** Off at once, whatever is still on its way is not wanted. */
		function leave() {
			var r = rec;
			on = false;
			paint();
			held = null;
			over();
			if ( r ) {
				try {
					r.abort();
				} catch ( e ) {} // it was not running
			}
		}
		/** Off; the words said before the press still come in. The promise gives the text when they are there. */
		function finish() {
			return new Promise( function ( ready ) {
				if ( ! rec ) {
					on = false;
					paint();
					ready( box.value );
					return;
				}
				waiting.push( ready );
				if ( on ) {
					on = false;
					paint();
					say( '' );
				}
				if ( ! ending ) {
					ending = w.setTimeout( leave, LAST_WORDS );
					try {
						rec.stop();
					} catch ( e ) {
						leave();
					}
				}
			} );
		}
		function fail( text ) {
			leave();
			say( text, 'bad' );
		}
		function listen() {
			var r = new Voice();
			r.lang = voiceOf( root.getAttribute( 'data-lang' ) || d.documentElement.lang );
			r.interimResults = true;
			r.continuous = ! phone; // one long session has no gaps in which a word could be lost; phones cannot do it
			r.onresult = function ( e ) {
				if ( rec !== r ) {
					return;
				}
				if ( ! box.isConnected ) {
					leave();
					return;
				}
				quick = -1; // this session has heard something
				later( function () {
					hear( e.results );
				} );
			};
			r.onerror = function ( e ) {
				if ( rec !== r || 'no-speech' === e.error || 'aborted' === e.error ) {
					return; // silence is not a fault
				}
				if ( 'not-allowed' === e.error ) {
					fail( label( 'denied', 'The browser does not let this page use the microphone. Allow it next to the address of the page and press again.' ) );
				} else {
					fail( label( 'failed', 'The browser could not turn the voice into text.' ) + ' ' + keys() );
				}
			};
			r.onend = function () {
				if ( rec !== r ) {
					return;
				}
				if ( ! on ) {
					over();
					return;
				}
				flush( true );
				if ( rec !== r ) {
					return;
				}
				settle(); // a pause: the next phrase is a new one
				used = 0;
				ending = false;
				quick = quick >= 0 && Date.now() - began < 700 ? quick + 1 : 0;
				if ( quick > 4 ) {
					fail( label( 'failed', 'The browser could not turn the voice into text.' ) + ' ' + keys() );
					return;
				}
				w.setTimeout( function () {
					if ( on && rec === r ) {
						run( r );
					}
				}, quick > 1 ? 200 : 0 );
			};
			rec = r;
			used = 0;
			quick = 0;
			run( r );
		}
		function run( r ) {
			began = Date.now();
			try {
				r.start();
			} catch ( e ) {
				fail( label( 'failed', 'The browser could not turn the voice into text.' ) + ' ' + keys() );
			}
		}
		function start() {
			if ( ! Voice || on ) {
				return;
			}
			on = true;
			if ( ending ) { // pressed again before the last words came: go on in the same place
				w.clearTimeout( ending );
				ending = false;
				waiting.splice( 0 ).forEach( function ( ready ) {
					ready( box.value );
				} );
				paint();
				hint();
				return;
			}
			paint();
			hint();
			var others = [];
			d.dispatchEvent( new CustomEvent( CALL, { detail: { box: box, wait: others } } ) );
			if ( ! others.length ) {
				listen();
				return;
			}
			Promise.all( others ).then( function () {
				if ( on && ! rec ) {
					listen();
				}
			} );
		}
		function hint() {
			say( label( 'speak', 'Speak: the words appear in the field. Press again to stop.' ) + ' ' + label( 'where', 'The browser turns the voice into text; Chrome, for example, sends the sound to Google. The plugin does not get the sound.' ), 'on' );
		}
		function keys() {
			if ( phone ) {
				return label( 'keys-phone', 'You can dictate with the microphone on the keyboard of the phone.' );
			}
			if ( /Windows/.test( agent ) ) {
				return label( 'keys-win', 'In Windows, click in the field, press Win + H and speak.' );
			}
			if ( /Mac/.test( agent ) ) {
				return label( 'keys-mac', 'On a Mac, click in the field, open the Edit menu, choose Start Dictation and speak.' );
			}
			return '';
		}

		/* ---------------- bin, back, save ---------------- */

		function set( text ) {
			box.value = text;
			resume = null;
			mark = fixed = -1;
			mine = null;
			caret = text.length;
			if ( focused() ) {
				box.setSelectionRange( caret, caret );
			}
			last = text;
			tell( 'input' );
			tell( 'change' );
			after();
		}
		function clear() {
			var byKey = d.activeElement === bin;
			leave();
			if ( ! box.value ) {
				return;
			}
			gone = null === gone ? box.value : gone + '\n' + box.value;
			back.hidden = false;
			tallWas = tall ? box.offsetHeight : 0;
			set( '' );
			say( label( 'cleared', 'The field is empty.' ) );
			if ( byKey ) {
				back.focus( { preventScroll: true } );
			}
		}
		/** Our own text again. What the person wrote is not lost: «Bring the text back» puts it in instead of ours. */
		function original() {
			finish().then( function () {
				if ( box.value === ourText ) {
					return;
				}
				var theirs = box.value;
				if ( theirs ) {
					gone = null === gone ? theirs : gone + '\n' + theirs;
					back.hidden = false;
				}
				set( ourText );
				say( '' );
				box.focus( { preventScroll: true } );
			} );
		}
		function restore() {
			var text = gone;
			if ( null === text ) {
				return;
			}
			gone = null;
			finish().then( function () {
				set( box.value && box.value !== ourText ? text + '\n' + box.value : text );
				back.hidden = true;
				remember();
				say( '' );
				( tall && ! phone ? box : bin ).focus( { preventScroll: true } );
			} );
		}
		function saved( text ) {
			gone = null;
			back.hidden = true;
			savedText = undefined === text ? box.value : String( text );
			base = savedText;
			remember();
			look();
		}
		function save( job ) {
			if ( saving || ( null !== savedText && savedText === box.value && ! rec ) ) {
				return;
			}
			saving = true;
			keep.setAttribute( 'aria-disabled', 'true' );
			keep.textContent = label( 'saving', 'Saving…' );
			finish().then( function ( text ) {
				return Promise.resolve( job( text ) ).then( function () {
					saving = false;
					saved( text );
					say( box.value === text ? '' : label( 'newer', 'Saved. What you wrote after that is not saved yet.' ) );
				} );
			} ).catch( function ( e ) {
				saving = false;
				look();
				say( 'string' === typeof e && e ? e : label( 'refused', 'Not saved. Your text is still here, try again.' ), 'bad' );
			} ).then( function () {
				keep.removeAttribute( 'aria-disabled' );
			} );
		}

		/* ---------------- what the person does ---------------- */

		if ( Voice ) {
			// The cursor stays in the field where it stood.
			mic.addEventListener( 'mousedown', function ( e ) {
				if ( focused() ) {
					e.preventDefault();
				}
			} );
			mic.addEventListener( 'click', function () {
				if ( on ) {
					finish();
				} else {
					start();
				}
			} );
		} else {
			mic.hidden = true;
			say( '' );
		}
		bin.addEventListener( 'mousedown', function ( e ) {
			if ( focused() ) {
				e.preventDefault();
			}
		} );
		bin.addEventListener( 'click', clear );
		back.addEventListener( 'click', restore );
		if ( again ) {
			again.addEventListener( 'click', original );
		}
		root.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && on ) {
				e.preventDefault();
				e.stopPropagation(); // only the microphone goes off, a window around the field stays open
				finish();
			}
		} );
		// The cursor is put somewhere on purpose.
		[ 'pointerdown', 'keydown' ].forEach( function ( kind ) {
			box.addEventListener( kind, function ( e ) {
				if ( 'pointerdown' === kind || /^(Arrow|Home|End|Page)/.test( e.key ) ) {
					fixed = -1;
					mine = resume = null;
				}
			} );
		} );
		box.addEventListener( 'blur', function () {
			caret = box.selectionEnd;
		} );
		box.addEventListener( 'compositionstart', function () {
			composing = true;
			typed = Date.now();
		} );
		box.addEventListener( 'compositionend', function () {
			composing = false;
			w.setTimeout( flush, 0 ); // after the last «input» of the word
		} );
		box.addEventListener( 'input', function () {
			if ( ours ) {
				return;
			}
			typed = Date.now();
			hand();
			after();
			if ( ! on && status.classList.contains( 'is-bad' ) ) {
				say( '' );
			}
			if ( held && composing ) {
				later( held );
			}
		} );
		if ( box.form ) {
			box.form.addEventListener( 'submit', function ( e ) {
				if ( rec ) { // the last words first, then the form
					var form = box.form;
					var by = e.submitter;
					e.preventDefault();
					e.stopImmediatePropagation();
					finish().then( function () {
						if ( form.requestSubmit ) {
							form.requestSubmit( by );
						} else {
							form.submit();
						}
					} );
				}
			}, true );
			box.form.addEventListener( 'reset', function () {
				leave();
				w.setTimeout( function () {
					caret = box.value.length;
					after();
				}, 0 );
			} );
		}
		d.addEventListener( CALL, function ( e ) {
			if ( e.detail.box !== box && ( on || rec ) ) {
				e.detail.wait.push( finish() );
			}
		} );
		// Nobody is heard from a tab that is not seen.
		d.addEventListener( 'visibilitychange', function () {
			if ( d.hidden && on ) {
				finish();
			}
		} );
		if ( tall && w.ResizeObserver ) {
			var width = 0;
			new w.ResizeObserver( function () {
				if ( frame.clientWidth !== width ) {
					width = frame.clientWidth;
					grow();
				}
			} ).observe( frame );
		}

		/* ---------------- a text that was not saved before a reload ---------------- */

		if ( KEY ) {
			try {
				var old = JSON.parse( w.sessionStorage.getItem( KEY ) || 'null' );
				if ( old && ! root.hasAttribute( 'data-saved' ) ) {
					gone = old.gone;
					if ( old.text && old.base !== base && tidy( old.text ) !== tidy( base ) ) {
						// The site has another text now: neither is thrown away.
						gone = null === gone ? old.text : gone + '\n' + old.text;
					}
					back.hidden = null === gone;
				}
				if ( old && ! root.hasAttribute( 'data-saved' ) && old.base === base && old.text && old.text !== base ) {
					if ( box.value !== old.text ) {
						box.value = old.text;
						tell( 'input' );
					}
					caret = box.value.length;
					if ( Voice ) {
						say( label( 'kept', 'This text is not saved yet.' ) );
					}
				}
			} catch ( e ) {} // no storage
		}
		if ( root.hasAttribute( 'data-saved' ) ) {
			savedText = box.value;
			say( label( 'saved', 'Saved' ), 'good' );
		}
		paint();
		after();

		var me = {
			node: root,
			box: box,
			start: start,
			finish: finish,
			clear: clear,
			grow: grow,
			listening: function () {
				return on;
			},
			text: function ( text ) {
				if ( undefined !== text ) {
					leave();
					set( String( text ) );
				}
				return box.value;
			},
			saved: saved,
			onSave: function ( job ) {
				if ( ! keep ) {
					keep = button( 'nsat-field__save' );
					keep.setAttribute( 'aria-live', 'polite' );
					foot.insertBefore( keep, status );
					keep.addEventListener( 'click', function () {
						save( me.job );
					} );
				}
				me.job = job;
				look();
				return me;
			}
		};
		root.nsatField = me;
		return me;
	}

	function startAll( part ) {
		Array.prototype.forEach.call( ( part || d ).querySelectorAll( '[data-nsat-field]' ), build );
	}
	function get( what ) {
		var node = 'string' === typeof what ? d.getElementById( what ) : what;
		var root = node && ( node.closest( '[data-nsat-field]' ) || node.querySelector( '[data-nsat-field]' ) );
		return root ? build( root ) : null;
	}

	w.NsatField = { start: startAll, get: get, version: '1.1.0' };
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', function () {
			startAll();
		} );
	} else {
		startAll();
	}
}( window, document ) );
