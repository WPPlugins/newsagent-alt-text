<?php
/**
 * Clean-up when the plugin is deleted from the admin.
 *
 * Nothing is removed unless the user asked for it on the settings screen.
 *
 * While another copy of this plugin is switched on and works with the same settings, nothing at all is removed.
 *
 * Note what is NOT touched even then: the alt texts themselves. They live in
 * the standard _wp_attachment_image_alt meta, they are part of the content of
 * the site, and deleting a helper plugin must never strip accessibility text
 * off a thousand images.
 *
 * @package NewsagentAltText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only WordPress may run this, and only while deleting the plugin.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin data for one site.
 *
 * @return void
 */
function nsat_uninstall_single_site() {
	if ( '1' !== (string) get_option( 'nsat_delete_on_uninstall', '0' ) ) {
		return;
	}

	// Explicit list, not a wildcard: a mask would also hit an add-on's options.
	$options = array(
		'nsat_auto_apply',
		'nsat_delete_on_uninstall',
		'nsat_enabled',
		'nsat_history',
		'nsat_last_fill',
		'nsat_ready',
		'nsat_last_removed',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	delete_post_meta_by_key( '_nsat_made' );
	delete_post_meta_by_key( '_nsat_gone' );
	delete_post_meta_by_key( '_nsat_gone_person' );
	delete_post_meta_by_key( '_nsat_hand' );
	delete_post_meta_by_key( '_nsat_from' );
	delete_post_meta_by_key( '_nsat_wait' );

	// The language each person chose for the plugin goes with the last plugin that reads it.
	require_once __DIR__ . '/includes/speak/speak.php';
	nsat_speak_forget();

	// The notes that live for two minutes after a picture is filled in; the other one was left by versions before 1.10.2.
	global $wpdb;
	foreach ( array( '_transient_nsat_own_', '_transient_timeout_nsat_own_', '_transient_nsat_spared_', '_transient_timeout_nsat_spared_' ) as $kind ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $kind ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own temporary records.
	}
}

if ( defined( 'NSAT_FILE' ) && wp_normalize_path( (string) realpath( dirname( NSAT_FILE ) ) ) !== wp_normalize_path( (string) realpath( __DIR__ ) ) ) {
	return; // Another copy, switched on, works with these settings.
}

if ( is_multisite() ) {
	// Without 'number' => 0 only the first 100 sites of a network are returned.
	$nsat_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $nsat_site_ids as $nsat_site_id ) {
		switch_to_blog( $nsat_site_id );
		nsat_uninstall_single_site();
		restore_current_blog();
	}
} else {
	nsat_uninstall_single_site();
}
