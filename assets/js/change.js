/**
 * Newsagent Alt Text - «Change» in a list with ticks: the text is edited in the row itself, in our one text field.
 *
 * nsatChange( node of the list, words, asked )      asked( { id, text, mark } ) = promise of { success, data: { row | why, text, mark } }
 */
( function ( w, d ) {
	'use strict';
	w.nsatChange = function ( root, t, asked ) {
		w.NsatPicks.get( root ).change = function ( row, node, over ) {
			var box = d.createElement( 'div' );
			var label = d.createElement( 'label' );
			var other = d.createElement( 'p' );
			var note = d.createElement( 'div' );
			var acts = d.createElement( 'div' );
			var save = d.createElement( 'button' );
			var cancel = d.createElement( 'button' );
			var field = d.getElementById( 'nsat-field' ).content.firstElementChild.cloneNode( true );
			var area = field.querySelector( 'textarea' );
			var mark = row.mark;
			var img;
			box.className = 'nsat-change';
			if ( row.pic ) {
				img = d.createElement( 'img' );
				img.src = row.pic;
				img.alt = '';
				box.appendChild( img );
			}
			area.id = 'nsat-c-' + row.id;
			area.defaultValue = area.value = row.words; // what the site has: the field keeps only what he types himself
			field.setAttribute( 'data-keep', 'alt-' + row.id );
			label.htmlFor = area.id;
			label.textContent = t.ask;
			other.hidden = true;
			other.className = 'nsat-text';
			note.className = 'nsat-note';
			note.setAttribute( 'role', 'status' );
			acts.className = 'nsat-row';
			save.type = cancel.type = 'button';
			save.className = 'button button-primary';
			cancel.className = 'button';
			save.textContent = t.save;
			cancel.textContent = t.cancel;
			acts.appendChild( save );
			acts.appendChild( cancel );
			[ other, label, field, acts, note ].forEach( function ( n ) {
				box.appendChild( n );
			} );
			node.textContent = '';
			node.appendChild( box );
			w.NsatField.start( box );
			area.focus( { preventScroll: true } );
			cancel.addEventListener( 'click', function () {
				over();
			} );
			save.addEventListener( 'click', function () {
				if ( 'true' === save.getAttribute( 'aria-busy' ) ) {
					return;
				}
				// First the microphone off and the last spoken words in, then the text is taken.
				w.NsatField.get( field ).finish().then( function ( all ) {
					var text = all.trim();
					if ( ! text ) {
						note.textContent = t.empty;
						area.focus();
						return;
					}
					var free = w.NsatStay.works( save, t.busy );
					asked( { id: row.id, text: text, mark: mark } ).then( function ( r ) {
						free();
						if ( r.success ) {
							w.NsatField.get( field ).saved( all );
							over( r.data.row );
							return;
						}
						if ( 'changed' === r.data.why ) {
							mark = r.data.mark;
							other.textContent = r.data.text;
							other.hidden = false;
							note.textContent = t.changed;
							return;
						}
						note.textContent = r.data.said || t[ { code: 'code', right: 'right', empty: 'empty' }[ r.data.why ] || 'nosave' ];
					} ).catch( function ( e ) {
						free();
						note.textContent = t[ e && e.why ] || t.nosave;
					} );
				} );
			} );
		};
	};
}( window, document ) );
