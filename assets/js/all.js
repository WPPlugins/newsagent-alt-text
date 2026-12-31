/**
 * Newsagent Alt Text - «All descriptions»: the number in the heading, «Change», and the filter named in the address.
 */
( function ( w, d ) {
	'use strict';
	var cfg = w.nsatAll;
	var opened = false;
	if ( ! cfg || ! w.fetch ) {
		return;
	}
	function start() {
		var list = d.getElementById( 'nsat-every-list' );
		var me;
		if ( ! list || list.nsatHeard ) {
			return;
		}
		list.nsatHeard = true;
		var yours = ! d.getElementById( 'nsat-every-how' ).hidden;
		me = w.NsatPicks.get( list );
		w.nsatChange( list, cfg.t, function ( data ) {
			var body = new URLSearchParams( data );
			body.set( 'action', 'nsat_all' );
			body.set( 'nonce', cfg.nonce );
			body.set( 'op', 'change' );
			return w.fetch( cfg.url, { method: 'POST', credentials: 'same-origin', body: body } ).then( w.nsatAnswer );
		} );
		list.addEventListener( 'nsat-picks-count', function ( e ) {
			var how = d.getElementById( 'nsat-every-how' );
			var find = list.querySelector( '.nsat-field input' );
			if ( 'all' === e.detail.by && ! ( find && find.value.trim() ) ) {
				yours = e.detail.total > e.detail.can; // what «Tick all» leaves alone is his
			}
			how.hidden = 'gone' === e.detail.by || ! yours || ( 'all' === e.detail.by && ! e.detail.can ); // the button it speaks of is not there, or «Yours» is not
			d.getElementById( 'nsat-every-count' ).textContent = new Intl.NumberFormat( d.documentElement.lang || undefined ).format( e.detail.total );
		} );
		if ( cfg.by && ! opened ) {
			opened = true;
			me.show( cfg.by );
		}
	}
	start();
	d.addEventListener( 'nsat-stay', start );
}( window, document ) );
