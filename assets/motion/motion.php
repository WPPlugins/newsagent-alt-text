<?php
/**
 * Motion block 1.0.0: files and words. How to use it: the head of motion.js.
 *
 * On the plugin's own screen only:
 *   add_action( 'admin_enqueue_scripts', function ( $hook ) { if ( $hook === $my_screen ) { nsat_motion_assets( plugins_url( 'assets/motion/', MY_FILE ) ); } } );
 *   <div class="wrap" <?php nsat_motion_attributes(); ?>> … </div>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_motion_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_motion_assets( $url ) {
		wp_enqueue_style( 'nsat-motion', $url . 'motion.css', array(), '1.0.0-74a1d82f' );
		wp_enqueue_script( 'nsat-motion', $url . 'motion.js', array(), '1.0.0-2ef95d6c', true );
	}

	/** The words of the block itself. What is being done and what came of it, the plugin says in its own words. */
	function nsat_motion_labels() {
		return array(
			'done'    => __( 'Done', 'newsagent-alt-text' ),
			'stopped' => __( 'Stopped', 'newsagent-alt-text' ),
			'silent'  => __( 'There has been no answer for a while. You can wait longer or reload the page.', 'newsagent-alt-text' ),
		);
	}

	/** Attributes for the part of the screen where things move. $works: words while a form without words of its own is being sent. */
	function nsat_motion_attributes( $works = '' ) {
		echo 'data-nsat-motion';
		if ( '' !== $works ) {
			echo ' data-nsat-works="' . esc_attr( $works ) . '"';
		}
		foreach ( nsat_motion_labels() as $name => $text ) {
			echo ' data-label-' . esc_attr( $name ) . '="' . esc_attr( $text ) . '"';
		}
	}
}
