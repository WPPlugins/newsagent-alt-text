<?php
/**
 * List with ticks 1.3.1: files and the place for the list. What it does: the head of picks.js.
 *
 *   nsat_picks_assets( plugins_url( 'assets/picks/', MY_FILE ) );      in admin_enqueue_scripts, after the look and the field
 *   nsat_picks( array( 'id' => 'my-links', 'action' => 'my_links', 'nonce' => …, 'by' => array( array( 'all', 'All' ) ), 'words' => array( … ) ) );
 *
 * The plugin answers add_action( 'wp_ajax_my_links' ): nonce, right, then «op» list | ids | remove | back.
 * Words with a number are lists of 200 forms: nsat_picks_forms( static function ( $n ) { return …the text for $n… ; } ).
 * Between the tags of the place: what a person without scripts sees.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_picks_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_picks_assets( $url ) {
		wp_enqueue_style( 'nsat-picks', $url . 'picks.css', array(), '1.3.1-500615b6' );
		wp_enqueue_script( 'nsat-picks', $url . 'picks.js', array( 'nsat-field' ), '1.3.1-5a59f4e2', true );
	}

	/** All forms of a text with a number: they repeat by the last two digits. */
	function nsat_picks_forms( $text ) {
		$out = array();
		for ( $i = 0; $i < 200; $i++ ) {
			$out[ $i ] = call_user_func( $text, $i );
		}
		return $out;
	}

	/**
	 * The place of the list. Whatever stands inside is seen only without scripts.
	 *
	 * @param array         $a      id, action, nonce, words, by (what can be chosen: [ code, words ]), extra (sent with every question), size, part, renew (a new value = the list is read anew).
	 * @param callable|null $inside Prints the list for a person without scripts.
	 */
	function nsat_picks( array $a, $inside = null ) {
		$id = isset( $a['id'] ) ? $a['id'] : 'nsat-picks';
		unset( $a['id'] );
		$a['ajax']  = admin_url( 'admin-ajax.php' );
		$a['lang']  = implode( '-', array_slice( explode( '_', determine_locale() ), 0, 2 ) );
		$a['field'] = nsat_field_labels();
		$a['words'] = array_merge(
			array(
				'find'   => __( 'Find in the list', 'newsagent-alt-text' ),
				'untick' => __( 'Untick all', 'newsagent-alt-text' ),
				'elsewhere' => __( 'Somebody has changed or removed it meanwhile. Reload the page to see how it stands now.', 'newsagent-alt-text' ),
				'stays'  => __( 'Not touched', 'newsagent-alt-text' ),
				/* translators: %s: number */
				'kept'   => __( 'Not touched, because somebody has changed them meanwhile: %s.', 'newsagent-alt-text' ),
				/* translators: %s: number */
				'backKept' => __( 'Not brought back, because something else stands there already: %s.', 'newsagent-alt-text' ),
				'first'  => __( 'First tick the rows', 'newsagent-alt-text' ),
				'taking' => __( 'Removing…', 'newsagent-alt-text' ),
				'back'   => __( 'Bring back', 'newsagent-alt-text' ),
				'bringing' => __( 'Bringing back…', 'newsagent-alt-text' ),
				'change' => '',
				'none'   => __( 'Nothing is found. Write only a part of the word, or try another word.', 'newsagent-alt-text' ),
				'empty'  => __( 'This list is empty.', 'newsagent-alt-text' ),
				'silent' => __( 'Your site did not answer. Reload the page.', 'newsagent-alt-text' ),
				/* translators: %s: number; stands on a button and is followed by rows */
				'cut'    => __( 'Removed: %s. Your site stopped answering: press again.', 'newsagent-alt-text' ),
				/* translators: %s: number */
				'refused' => __( 'Removed: %s. Your site could not save the rest. Press the button again.', 'newsagent-alt-text' ),
				/* translators: %s: number */
				'refusedBack' => __( 'Brought back: %s. Your site could not save the rest. Press the button again.', 'newsagent-alt-text' ),
				'refusedOne' => __( 'Your site could not save this. Press the button again.', 'newsagent-alt-text' ),
				'cutOne' => __( 'Your site stopped answering. Press the button again.', 'newsagent-alt-text' ),
				'old'    => __( 'This page has been open so long that your site does not accept its buttons any more. What is done stays done. Reload the page and press again.', 'newsagent-alt-text' ),
				'out'    => __( 'You are signed out of your site, so it did not accept this press. What is done stays done. Sign in again and open this page anew.', 'newsagent-alt-text' ),
				'cutBack' => __( 'Your site stopped answering. Press “Bring back” again.', 'newsagent-alt-text' ),
				/* translators: {d}: how many are done, %s: how many there are */
				'takingN' => __( 'Removing: {d} of %s', 'newsagent-alt-text' ),
				/* translators: {d}: number already brought back, %s: number of all; keep {d} */
				'backing' => __( 'Bringing back: {d} of %s', 'newsagent-alt-text' ),
				/* translators: %s: how many more rows come at a press, {s}: how many are seen, {t}: how many there are */
				'more'   => __( 'Show %s more (shown: {s} of {t})', 'newsagent-alt-text' ),
			),
			$a['words']
		);
		echo '<div id="' . esc_attr( $id ) . '" data-nsat-keep data-nsat-renew="' . esc_attr( isset( $a['renew'] ) ? (string) $a['renew'] : '' ) . '" data-nsat-picks="' . esc_attr( wp_json_encode( $a ) ) . '">';
		echo '<p class="nsat-picks__prep" role="status"><span class="nsat-picks__bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>' . esc_html__( 'Preparing the list…', 'newsagent-alt-text' ) . '</p>';
		if ( $inside ) {
			echo '<noscript>';
			call_user_func( $inside );
			echo '</noscript>';
		}
		echo '</div>';
	}

	/** The numbers sent by the script. The plugin has checked the nonce and the right before. */
	function nsat_picks_ids() {
		$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the caller
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ) ), 0, 500 );
	}
}
