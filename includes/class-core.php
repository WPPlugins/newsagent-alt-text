<?php
/**
 * Core: the single entry point of the plugin.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the plugin parts and wires them into WordPress.
 */
class Core {

	/**
	 * The one instance.
	 *
	 * @var Core|null
	 */
	private static $instance = null;

	/**
	 * Get the instance, creating and booting it on first call.
	 *
	 * @return Core
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->includes();
			self::$instance->hooks();
		}

		return self::$instance;
	}

	/**
	 * Load the class files.
	 *
	 * Each file is checked before it is required: a missing file should leave
	 * the rest of the admin working, not turn the whole site white.
	 *
	 * @return void
	 */
	private function includes() {
		$inc_dir = NSAT_DIR . 'includes/';
		$files   = array( 'write-to-developer/class-write.php', 'class-admin.php', 'class-words.php', 'class-names.php', 'class-ajax.php', 'class-history.php', 'class-library.php', 'class-all.php', 'class-page.php' );

		require_once NSAT_DIR . 'assets/motion/motion.php';
		require_once NSAT_DIR . 'assets/field/field.php';
		require_once NSAT_DIR . 'assets/stay/stay.php';
		require_once NSAT_DIR . 'assets/look/look.php';
		require_once NSAT_DIR . 'assets/picks/picks.php';
		require_once NSAT_DIR . 'assets/cards/cards.php';
		require_once NSAT_DIR . 'assets/up/up.php';
		require_once NSAT_DIR . 'assets/page/page.php';
		foreach ( $files as $file ) {
			if ( file_exists( $inc_dir . $file ) ) {
				require_once $inc_dir . $file;
			}
		}
	}

	/**
	 * Register the plugin with WordPress.
	 *
	 * Since WordPress 4.6 translations load themselves on first use, but only
	 * from the global languages folder (wp-content/languages/plugins). The
	 * .mo files shipped inside this plugin are not looked at by that path, so
	 * they are loaded here: without this a ZIP install would show English only.
	 *
	 * @return void
	 */
	private function hooks() {
		add_action( 'init', array( $this, 'load_translations' ) );

		if ( is_admin() ) {
			Admin::instance();
			Library::instance();
			All::boot();
		}

		Ajax::instance();
		Page::hooks();
	}

	/** Languages this plugin ships, by the first part of a locale. Chinese is not here: Traditional Chinese reads English. */
	const NEAR = array(
		'ar' => 'ar',
		'de' => 'de_DE',
		'es' => 'es_ES',
		'fr' => 'fr_FR',
		'he' => 'he_IL',
		'hi' => 'hi_IN',
		'id' => 'id_ID',
		'it' => 'it_IT',
		'ja' => 'ja',
		'ko' => 'ko_KR',
		'pl' => 'pl_PL',
		'pt' => 'pt_PT',
		'ru' => 'ru_RU',
		'uk' => 'uk',
	);

	/**
	 * Load the translations that ship inside the plugin. A variant without its own file (es_MX, de_AT, pt_BR) gets the same
	 * language, unless WordPress.org has given the site a file for exactly this variant.
	 *
	 * @return void
	 */
	public function load_translations() {
		$locale = determine_locale();
		$near   = self::NEAR[ strtolower( (string) strtok( $locale, '_-' ) ) ] ?? '';
		$name   = '/newsagent-alt-text-';
		if ( '' !== $near && $near !== $locale && ! is_readable( WP_LANG_DIR . '/plugins' . $name . $locale . '.mo' ) && ! is_readable( NSAT_DIR . 'languages' . $name . $locale . '.mo' ) ) {
			load_textdomain( 'newsagent-alt-text', NSAT_DIR . 'languages' . $name . $near . '.mo', $locale );
			return;
		}
		load_plugin_textdomain( 'newsagent-alt-text', false, dirname( NSAT_BASE ) . '/languages' );
	}

	/**
	 * Create the default options on activation.
	 *
	 * The add_option() calls are guarded so that reactivating the plugin never
	 * overwrites settings the user has already changed.
	 *
	 * @return void
	 */
	public static function activate() {
		update_option( 'nsat_ready', '1', false ); // «The plugin is ready» is said until its page is opened.

		if ( false === get_option( 'nsat_enabled' ) ) {
			add_option( 'nsat_enabled', 1 );
		}

		if ( false === get_option( 'nsat_auto_apply' ) ) {
			add_option( 'nsat_auto_apply', 0 );
		}

		if ( false === get_option( 'nsat_delete_on_uninstall' ) ) {
			add_option( 'nsat_delete_on_uninstall', 0 );
		}
	}

	/**
	 * Deactivation.
	 *
	 * Nothing to undo: no cron events, no tables. Settings stay; removing them
	 * is uninstall.php's job, and only when the user asked for it.
	 *
	 * @return void
	 */
	public static function deactivate() {}
}
