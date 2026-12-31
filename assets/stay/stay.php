<?php
/**
 * Stay block 1.5.0: files and words. What it does: the head of stay.js.
 *
 *   nsat_stay_assets( plugins_url( 'assets/stay/', MY_FILE ) );                 in admin_enqueue_scripts, on the plugin's own screen
 *   <div class="wrap" <?php nsat_stay_attributes( $tab, $first_tab ); ?>> heading, tabs <?php nsat_stay_prepares(); ?> … </div>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_stay_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_stay_assets( $url ) {
		wp_enqueue_style( 'nsat-stay', $url . 'stay.css', array(), '1.5.0-1d8a743a' );
		wp_enqueue_script( 'nsat-stay', $url . 'stay.js', array(), '1.5.0-8ace8bdd', true );
	}

	/** Attributes for the part of the screen where nothing jumps. $tab: the tab shown now; $first: the tab an address without a tab opens. */
	function nsat_stay_attributes( $tab = '', $first = '' ) {
		echo 'data-nsat-stay="' . esc_attr( $tab ) . '" data-first="' . esc_attr( '' === $first ? $tab : $first ) . '"';
		$labels = array(
			'works'   => __( 'One moment…', 'newsagent-alt-text' ),
			'opens'   => __( 'Opening the list…', 'newsagent-alt-text' ),
			'noanswer' => __( 'Your site did not answer. Check the internet and press again.', 'newsagent-alt-text' ),
			'unknown' => __( 'Your site did not answer, so we do not know whether this was saved. What you typed is still here. Reload the page and look.', 'newsagent-alt-text' ),
			'old'     => __( 'This page has been open so long that your site does not accept its buttons any more. What is done stays done. Reload the page and press again.', 'newsagent-alt-text' ),
			'out'     => __( 'You are signed out of your site, so it did not accept this press. What is done stays done. Sign in again and open this page anew.', 'newsagent-alt-text' ),
			'look'    => __( 'Reload the page', 'newsagent-alt-text' ),
			'up'      => __( 'Back', 'newsagent-alt-text' ),
		);
		echo ' data-nsat-wait';
		foreach ( $labels as $name => $text ) {
			echo ' data-label-' . esc_attr( $name ) . '="' . esc_attr( $text ) . '"';
		}
	}

	/** Right after what stays on top (heading, tabs): the line that stands there until the screen under it is finished. */
	function nsat_stay_prepares() {
		echo '<p class="nsat-stay-prep" role="status"><span class="nsat-stay-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>' . esc_html__( 'Preparing the screen…', 'newsagent-alt-text' ) . '</p>';
	}
}
