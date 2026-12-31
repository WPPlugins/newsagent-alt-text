<?php
/**
 * Newsagent_Write_1 - the button «Write to the developer»: a link to our page, with the plugin already named there.
 *
 * This folder (class-write.php and write.css) is the same in every plugin that uses it; none of them needs another. The
 * number in the class name is the version of this contract: whichever copy loads first serves all.
 *
 * It sends nothing. It only prints an ordinary link, and a page opens when a person presses it. The address carries three
 * things: the language of the screen, the name of the plugin and its version. The browser is told not to say where the
 * person came from, so our page does not learn the address of the site either.
 *
 * How a plugin uses it ($who holds four texts):
 *
 *   name     the name of the plugin, as our page shows it
 *   version  its version
 *   label    «Write to the developer», translated by the plugin
 *   tab      «(opens in a new tab)», translated by the plugin; for screen readers
 *
 *   Newsagent_Write_1::heading( 'Name of the screen', $who );   instead of <h1>, first inside <div class="wrap">
 *   Newsagent_Write_1::under( $who );                           under a message that something went wrong
 *
 * A script that shows such a message copies the link of the heading (class newsagent-write).
 *
 * @package Newsagent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Newsagent_Write_1', false ) ) {

	/** The link, its address, its place. */
	final class Newsagent_Write_1 {

		const PAGE      = 'https://newsagentwp.com/write-to-us/';
		const LANGUAGES = array( 'uk', 'ru', 'en', 'pl', 'de', 'es', 'pt', 'fr', 'it', 'zh', 'ja', 'ko', 'hi', 'he', 'ar', 'id' );

		/**
		 * The language of the screen as our page knows it, or '' for one it does not speak (the page then decides itself).
		 *
		 * @return string
		 */
		public static function language() {
			$code = strtolower( (string) strtok( str_replace( '-', '_', determine_locale() ), '_' ) );
			return in_array( $code, self::LANGUAGES, true ) ? $code : '';
		}

		/**
		 * The address: language, name, version, and nothing else.
		 *
		 * @param array $who name, version.
		 * @return string
		 */
		public static function url( array $who ) {
			$lang = isset( $who['lang'] ) && in_array( $who['lang'], self::LANGUAGES, true ) ? $who['lang'] : self::language();
			return self::PAGE . '?' . ( '' === $lang ? '' : 'lang=' . $lang . '&' ) . 'plugin=' . rawurlencode( $who['name'] ) . '&ver=' . rawurlencode( $who['version'] );
		}

		/** The few rules of write.css. */
		public static function style() {
			wp_enqueue_style( 'newsagent-write-1', plugins_url( 'write.css', __FILE__ ), array(), '1' );
		}

		/**
		 * Print the link.
		 *
		 * @param array  $who   name, version, label, tab.
		 * @param string $class Its look: a class of WordPress.
		 * @return void
		 */
		public static function link( array $who, $class = 'button' ) {
			self::style();
			printf(
				'<a class="%1$s newsagent-write" href="%2$s" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">%3$s<span class="screen-reader-text"> %4$s</span></a>',
				esc_attr( $class ),
				esc_url( self::url( $who ) ),
				esc_html( $who['label'] ),
				esc_html( $who['tab'] )
			);
		}

		/**
		 * Print the heading of a screen with the link beside it: the same place on every screen of every plugin.
		 *
		 * @param string $heading Plain text.
		 * @param array  $who     name, version, label, tab.
		 * @return void
		 */
		public static function heading( $heading, array $who ) {
			echo '<h1 class="wp-heading-inline">' . esc_html( $heading ) . '</h1> ';
			self::link( $who, 'page-title-action' );
			// WordPress puts its messages behind this line, so they never stand between the heading and the link.
			echo '<hr class="wp-header-end">';
		}

		/**
		 * Print the link on a line of its own, under a message that something went wrong.
		 *
		 * @param array $who name, version, label, tab.
		 * @return void
		 */
		public static function under( array $who ) {
			echo '<p class="newsagent-write-line">';
			self::link( $who );
			echo '</p>';
		}
	}
}
