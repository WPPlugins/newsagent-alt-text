<?php
/**
 * Up block 1.0.4: files and words. What it does: the head of up.js.
 *
 *   nsat_up_assets( plugins_url( 'assets/up/', MY_FILE ) );      in admin_enqueue_scripts, on the plugin's own screens
 *   nsat_up();                                                   once on every screen, right before the last </div> of <div class="wrap">
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_up_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_up_assets( $url ) {
		wp_enqueue_style( 'nsat-up', $url . 'up.css', array(), '1.0.4-c98bc096' );
		wp_enqueue_script( 'nsat-up', $url . 'up.js', array(), '1.0.4-e15c91c9', true );
	}

	/** Its place and its words. The script draws the button when the tabs have gone off the screen; the stay block never sees a second one. */
	function nsat_up() {
		echo '<span data-nsat-up hidden data-label-up="' . esc_attr__( 'Up', 'newsagent-alt-text' ) . '" data-label-back="' . esc_attr__( 'Back', 'newsagent-alt-text' ) . '"></span>';
	}
}
