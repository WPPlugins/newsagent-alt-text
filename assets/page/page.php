<?php
/**
 * Page block 1.0.4: one look for every plugin (owner 27.12.2026). Cards on a calm ground, nothing lies on bare grey.
 *
 *   nsat_page_assets( plugins_url( 'assets/page/', MY_FILE ) );      in admin_enqueue_scripts, ONLY on the plugin's own screens, after the other blocks
 *   <div class="wrap nsat-page"> heading, tabs (.nav-tab-wrapper), cards </div>
 *
 *   <section class="nsat-page__card"> … </section>                   a main card; every word, table and answer stands in one
 *   nsat_page_count( 3, 4 );                                         «Question 3 of 4» with a line
 *   nsat_page_open( $name ); … nsat_page_open_end();                  what opens; the name stays, one frame
 *   nsat_page_say( 'good', $words, $more ); nsat_page_say_end();      the answer after a press: good, warn, bad
 *
 * The other parts are only class names: page/README.md shows each of them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_page_assets' ) ) {

	/** Style, script and the mark on <body> of this screen. $url: the address of this folder, with the slash at the end. */
	function nsat_page_assets( $url ) {
		wp_enqueue_style( 'nsat-page', $url . 'page.css', array(), '1.0.4-9476604b' );
		wp_enqueue_script( 'nsat-page', $url . 'page.js', array(), '1.0.4-0464aa33', true );
		add_filter( 'admin_body_class', 'nsat_page_body' );
	}

	/** Other plugins put their marks into the same line. */
	function nsat_page_body( $classes ) {
		return $classes . ' nsat-page-screen ';
	}

	/** Which question it is, of how many. */
	function nsat_page_count( $now, $all ) {
		$now = max( 1, (int) $now );
		$all = max( $now, (int) $all );
		/* translators: 1: number of this question, 2: how many questions there are */
		echo '<p class="nsat-page__count"><span>' . esc_html( sprintf( __( 'Question %1$s of %2$s', 'newsagent-alt-text' ), number_format_i18n( $now ), number_format_i18n( $all ) ) ) . '</span><span class="nsat-page__bars' . ( $all > 6 ? ' is-many' : '' ) . '" aria-hidden="true">';
		for ( $i = 1; $i <= $all; $i++ ) {
			echo '<i' . ( $i <= $now ? ' class="is-on"' : '' ) . '></i>';
		}
		echo '</span></p>';
	}

	/**
	 * What opens on the spot; close it with nsat_page_open_end().
	 *
	 * @param string $name What is inside, with its number: «All articles: 64». It stays when it is open.
	 * @param string $id   An id, when something leads to it.
	 * @param bool   $open Opened at the start.
	 */
	function nsat_page_open( $name, $id = '', $open = false ) {
		echo '<details class="nsat-page__open"' . ( '' === $id ? '' : ' id="' . esc_attr( $id ) . '"' ) . ( $open ? ' open' : '' ) . '><summary><span>' . esc_html( $name ) . '</span> <span class="nsat-page__shown">' . esc_html__( 'Open', 'newsagent-alt-text' ) . '</span><span class="nsat-page__shut">' . esc_html__( 'Collapse', 'newsagent-alt-text' ) . '</span></summary><div class="nsat-page__in">';
	}

	/** $name: the same as in nsat_page_open(), so that the bar under a long list says what it closes. */
	function nsat_page_open_end( $name = '' ) {
		echo '</div><button type="button" class="nsat-page__end" data-nsat-mine hidden><span>' . esc_html( $name ) . '</span> <span class="nsat-page__shut">' . esc_html__( 'Collapse', 'newsagent-alt-text' ) . '</span></button></details>';
	}

	/**
	 * The answer after a press; after it buttons may follow, then nsat_page_say_end().
	 *
	 * @param string $tone  good, warn or bad.
	 * @param string $words What is true now, in one sentence.
	 * @param string $more  Why, and what to do.
	 */
	function nsat_page_say( $tone, $words, $more = '' ) {
		echo '<div class="nsat-page__say is-' . esc_attr( in_array( $tone, array( 'good', 'warn', 'bad' ), true ) ? $tone : 'warn' ) . '" role="' . ( 'bad' === $tone ? 'alert' : 'status' ) . '" data-nsat-told><p>' . esc_html( $words ) . '</p>' . ( '' === $more ? '' : '<p>' . esc_html( $more ) . '</p>' );
	}

	function nsat_page_say_end() {
		echo '</div>';
	}
}
