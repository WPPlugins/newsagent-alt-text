<?php
/**
 * Plugin Name:       Newsagent Alt Text
 * Description:       Finds the pictures without a description, for Google and for blind people. Makes a description out of a clear name; the others you write or dictate on one page. Does not change descriptions a person wrote.
 * Version:           1.10.9
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Newsagent
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       newsagent-alt-text
 * Domain Path:       /languages
 *
 * @package NewsagentAltText
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'NSAT_VERSION' ) ) {
	// One copy only: a second copy of this plugin (another folder) runs nothing and says so.
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Two copies of the plugin Alt Text are switched on, and only the first copy works. Switch off the second copy.', 'newsagent-alt-text' ) . '</p></div>';
			}
		}
	);
} else {

	if ( ! defined( 'NSAT_PAID_PAGE' ) ) {
		// The address of the page about the paid plugin; empty while there is none, and then no line about it is shown.
		define( 'NSAT_PAID_PAGE', '' );
	}
	define( 'NSAT_VERSION', '1.10.9' );
	define( 'NSAT_DB_VERSION', '1.0.0' );
	define( 'NSAT_FILE', __FILE__ );
	define( 'NSAT_URL', plugin_dir_url( __FILE__ ) );
	define( 'NSAT_DIR', plugin_dir_path( __FILE__ ) );
	define( 'NSAT_SLUG', 'newsagent-alt-text' );
	define( 'NSAT_BASE', plugin_basename( __FILE__ ) );

	require_once NSAT_DIR . 'includes/speak/speak.php';
	nsat_speak(
		array(
			'domain' => 'newsagent-alt-text',
			'dir'    => NSAT_DIR . 'languages',
			'can'    => 'upload_files',
		)
	);
	require_once NSAT_DIR . 'includes/class-core.php';

	register_activation_hook( __FILE__, array( 'NSAT\Core', 'activate' ) );
	register_deactivation_hook( __FILE__, array( 'NSAT\Core', 'deactivate' ) );

	// Boot once all plugins are loaded.
	add_action( 'plugins_loaded', array( 'NSAT\Core', 'instance' ) );
}

/*
 * Clean-up on deletion lives in uninstall.php - the file the plugin directory
 * expects, and a context where nothing else of the plugin is loaded.
 */
