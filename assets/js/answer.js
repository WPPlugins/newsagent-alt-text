/**
 * Newsagent Alt Text - reads an answer of the site. When it is no answer to our question, says why, so that the screen can name the true cause.
 *
 * nsatAnswer( response )     promise of { success, data }; rejects with { why: old | out | '' }
 *   old   the page has been open longer than WordPress accepts its buttons (admin-ajax.php answers -1)
 *   out   the person is signed out (it answers 0)
 *   ''    the site gave no answer that can be read
 */
( function ( w ) {
	'use strict';
	w.nsatAnswer = function ( response ) {
		return response.text().then( function ( text ) {
			var json = null;
			try {
				json = JSON.parse( text );
			} catch ( e ) {
				json = null;
			}
			if ( ! json || 'boolean' !== typeof json.success ) {
				throw { why: { '-1': 'old', '0': 'out' }[ text.trim() ] || '' };
			}
			json.data = json.data || {};
			return json;
		} );
	};
}( window ) );
