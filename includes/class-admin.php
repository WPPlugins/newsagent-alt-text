<?php
/**
 * Admin settings screen and asset loading.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything the plugin shows in wp-admin.
 */
class Admin {

	/**
	 * The one instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance, creating and booting it on first call.
	 *
	 * @return Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}

		return self::$instance;
	}

	/**
	 * Register the admin hooks.
	 *
	 * @return void
	 */
	private function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'ready_notice' ) );
		add_action( 'admin_post_nsat_paid_close', array( $this, 'paid_close' ) );
		add_action( 'admin_post_nsat_save', array( $this, 'save' ) );
		add_filter( 'plugin_action_links_' . NSAT_BASE, array( $this, 'action_links' ) );
		add_filter( 'all_plugins', array( $this, 'listed' ) );
	}

	/**
	 * How the plugin is called in the menu, on its page and in the list of plugins: the name first, then what it does.
	 *
	 * @return string
	 */
	public static function name() {
		/* translators: name of the menu item. «Alt Text» is the name of the plugin: it stands first and is not translated. */
		return __( 'Alt Text: picture descriptions', 'newsagent-alt-text' );
	}

	/**
	 * In the list of plugins it has the same name as in the menu.
	 *
	 * @param array $plugins Plugins, file => data.
	 * @return array
	 */
	public function listed( $plugins ) {
		if ( self::own_pages() && isset( $plugins[ NSAT_BASE ] ) ) {
			$plugins[ NSAT_BASE ]['Name'] = self::name();
		}
		return $plugins;
	}

	/**
	 * What the button «Write to the developer» needs to know.
	 *
	 * @return array
	 */
	public static function writer() {
		/** Filters the name and the version the button tells the developer. */
		return (array) apply_filters( 'nsat_writer', array(
			'name'    => 'Newsagent Alt Text',
			'version' => NSAT_VERSION,
			'label'   => __( 'Write to the developer', 'newsagent-alt-text' ),
			'tab'     => __( '(opens in a new tab)', 'newsagent-alt-text' ),
			'lang'    => nsat_speak_code(),
		) );
	}

	/**
	 * Does this plugin show its two screens as pages of its own?
	 *
	 * Filter `nsat_own_pages` ( bool ): a plugin that has this one inside shows them on its own page and says no.
	 *
	 * @return bool
	 */
	public static function own_pages() {
		return (bool) apply_filters( 'nsat_own_pages', true );
	}

	/**
	 * The address of a screen.
	 *
	 * @param string $screen names (pictures without a description) | all (all descriptions) | settings.
	 * @return string
	 */
	public static function url( $screen ) {
		$list = admin_url( 'upload.php?page=' . Library::SLUG );
		$url  = 'names' === $screen ? $list : ( 'all' === $screen ? add_query_arg( 'tab', 'all', $list ) : admin_url( 'options-general.php?page=newsagent-alt-text' ) );
		/** Filters the address of a screen. */
		return (string) apply_filters( 'nsat_url', $url, $screen );
	}

	/**
	 * After the plugin was switched on, on the page of plugins: one button. Gone for good when its page has been opened.
	 *
	 * @return void
	 */
	public function ready_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! self::own_pages() || ! get_option( 'nsat_ready' ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		if ( 'media_page_' . Library::SLUG === $screen->id ) {
			delete_option( 'nsat_ready' );
		} elseif ( 'plugins' === $screen->id ) {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'The plugin Alt Text is ready.', 'newsagent-alt-text' ) . '</strong></p><p><a class="button button-primary" href="' . esc_url( self::url( 'names' ) ) . '">' . esc_html__( 'Open', 'newsagent-alt-text' ) . '</a></p></div>';
		}
	}

	/**
	 * One closable line about the paid plugin, on the settings page only, and only with an address.
	 *
	 * @return void
	 */
	private function paid_line() {
		if ( ! self::own_pages() || ! wp_http_validate_url( NSAT_PAID_PAGE ) || get_user_meta( get_current_user_id(), 'nsat_paid_closed', true ) ) {
			return;
		}
		echo '<section id="nsat-paid"><p>' . esc_html__( 'In the paid plugin, artificial intelligence looks at the picture itself and describes it.', 'newsagent-alt-text' ) . '</p>';
		nsat_go( array( array( NSAT_PAID_PAGE, __( 'See what the paid plugin can do', 'newsagent-alt-text' ) ) ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nsat_paid_close">';
		wp_nonce_field( 'nsat_paid_close' );
		echo '<button type="submit" class="button">' . esc_html__( 'Do not show this line again', 'newsagent-alt-text' ) . '</button></form></section>';
	}

	/**
	 * «Do not show this line again».
	 *
	 * @return void
	 */
	public function paid_close() {
		check_admin_referer( 'nsat_paid_close' );
		update_user_meta( get_current_user_id(), 'nsat_paid_closed', '1' );
		wp_safe_redirect( self::url( 'settings' ) );
		exit;
	}

	/**
	 * Add a Settings link to the plugin row.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::url( 'settings' ) ),
			esc_html__( 'Settings', 'newsagent-alt-text' )
		);
		array_unshift( $links, '<a href="' . esc_url( self::url( 'names' ) ) . '">' . esc_html__( 'Open', 'newsagent-alt-text' ) . '</a>', $settings );

		return $links;
	}

	/**
	 * Add the settings screen under Settings.
	 *
	 * @return void
	 */
	public function menu() {
		if ( ! self::own_pages() ) {
			return;
		}
		add_options_page(
			self::settings_name(),
			self::settings_name(),
			'manage_options',
			'newsagent-alt-text',
			array( $this, 'page' )
		);
	}

	/** The name of the page of settings. @return string */
	private static function settings_name() {
		/* translators: name of the menu item. «Alt Text» is the name of the plugin: it stands first and is not translated. */
		return __( 'Alt Text: settings', 'newsagent-alt-text' );
	}

	/** The settings and what each is until it is changed. */
	const SETTINGS = array(
		'nsat_enabled'             => 1,
		'nsat_auto_apply'          => 0,
		'nsat_delete_on_uninstall' => 0,
	);

	/** The settings as they are stored now. @return int[] */
	private static function stored() {
		$all = array();
		foreach ( self::SETTINGS as $name => $usual ) {
			$all[ $name ] = (int) get_option( $name, $usual );
		}
		return $all;
	}

	/**
	 * «Save the settings». WordPress's own page for this says «saved» whatever the database answers, so each one is read back here.
	 *
	 * @return void
	 */
	public function save() {
		check_admin_referer( 'nsat_save' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ) );
		}
		$ok  = true;
		$new = array();
		foreach ( array_keys( self::SETTINGS ) as $name ) {
			$new[ $name ] = $this->sanitize_checkbox( isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '' );
		}
		$was = self::stored();

		list( $new, $how ) = nsat_save_meet( $new, $was );
		if ( 'asks' === $how ) {
			wp_safe_redirect( add_query_arg( array( 'saved' => 'asks', 'mine' => implode( '', $new ) ), self::url( 'settings' ) ) );
			exit;
		}
		foreach ( $new as $name => $want ) {
			if ( $want === $was[ $name ] ) {
				continue; // not his change: what another window switches off at this very moment stays off
			}
			update_option( $name, $want );
			foreach ( array( $name, 'alloptions', 'notoptions' ) as $kept ) {
				wp_cache_delete( $kept, 'options' );
			}
			$ok = (int) get_option( $name, self::SETTINGS[ $name ] ) === $want && $ok;
		}
		wp_safe_redirect( add_query_arg( $ok ? array( 'saved' => 'yes' ) + ( 'kept' === $how ? array( 'kept' => 1 ) : array() ) : array( 'saved' => 'no', 'mine' => implode( '', $new ) ), self::url( 'settings' ) ) );
		exit;
	}

	/**
	 * Register the settings with the Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		foreach ( self::SETTINGS as $name => $default ) {
			register_setting(
				'nsat_group',
				$name,
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
					'default'           => $default,
				)
			);
		}
	}

	/**
	 * Clean a yes/no setting: whatever arrives, 1 or 0 is stored.
	 *
	 * An unticked checkbox sends nothing at all, which arrives here as null.
	 *
	 * @param mixed $value Submitted value.
	 * @return int
	 */
	public function sanitize_checkbox( $value ) {
		return rest_sanitize_boolean( $value ) ? 1 : 0;
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public function page() {
		// add_options_page() already gates the menu entry; this guards direct URL access.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap nsat-wrap nsat-page" ';
		nsat_motion_attributes( __( 'The plugin is working…', 'newsagent-alt-text' ) );
		echo ' ';
		nsat_stay_attributes( 'settings' );
		nsat_speak_attributes();
		echo '>';
		nsat_speak_globe();
		\Newsagent_Write_1::heading( self::settings_name(), self::writer() );
		nsat_stay_prepares();
		$this->body();
		nsat_up();
		echo '</div>';
	}

	/**
	 * The settings themselves, without the heading.
	 *
	 * @return void
	 */
	public function body() {
		$enabled    = get_option( 'nsat_enabled', 1 );
		$auto_apply = get_option( 'nsat_auto_apply', 0 );
		$del        = get_option( 'nsat_delete_on_uninstall', 0 );
		$stored     = self::stored();
		$mine       = isset( $_GET['mine'], $_GET['saved'] ) && 'yes' !== $_GET['saved'] ? sanitize_key( wp_unslash( $_GET['mine'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which ticks to show in the form.
		if ( preg_match( '/^[01]{3}$/', $mine ) ) { // not saved: his choice stays in the form
			list( $enabled, $auto_apply, $del ) = array_map( 'intval', str_split( $mine ) );
		}
		echo '<div class="nsat-look">';
		/** Fires on top of the settings: a plugin that has this one inside puts its own first settings here. */
		do_action( 'nsat_settings_first' );
		echo '<section' . ( has_action( 'nsat_settings_first' ) ? '' : ' class="is-first"' ) . '><h2>' . esc_html__( 'The language of the plugin', 'newsagent-alt-text' ) . '</h2>';
		nsat_speak_setting();
		echo '</section><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"';
		nsat_save_attributes( __( 'Save the settings', 'newsagent-alt-text' ) );
		echo '><input type="hidden" name="action" value="nsat_save" />';
		wp_nonce_field( 'nsat_save' );
		nsat_save_seen( $stored );

		echo '<section><h2>' . esc_html__( 'Descriptions made from the names of the pictures', 'newsagent-alt-text' ) . '</h2>';
		echo '<p>' . esc_html__( 'Google understands a picture by its description. The plugin makes such a description from the name of the picture, on your own site, and sends nothing anywhere for it.', 'newsagent-alt-text' ) . '</p>';
		/** Fires under the first words of the settings: a plugin that has this one inside says here what it does besides. */
		do_action( 'nsat_settings_top' );
		nsat_go( array( array( self::url( 'names' ), __( 'Pictures without a description', 'newsagent-alt-text' ) ) ) );
		echo '</section>';

		echo '<section><h2>' . esc_html__( 'New pictures', 'newsagent-alt-text' ) . '</h2>';
		echo '<div data-nsat-set' . ( (int) $auto_apply === $stored['nsat_auto_apply'] ? '' : ' data-nsat-other' ) . '>';
		self::tick( 'nsat_auto_apply', $auto_apply, __( 'Make a description for new pictures by itself', 'newsagent-alt-text' ) );
		self::now( self::upload_state( (bool) $stored['nsat_auto_apply'] ) );
		echo '</div>';
		echo '<p>' . esc_html__( 'A description that a picture already has does not change.', 'newsagent-alt-text' ) . '</p></section>';

		echo '<section><h2>' . esc_html__( 'Button on the page of a picture', 'newsagent-alt-text' ) . '</h2>';
		echo '<div data-nsat-set' . ( (int) $enabled === $stored['nsat_enabled'] ? '' : ' data-nsat-other' ) . '>';
		self::tick( 'nsat_enabled', $enabled, __( 'Show the button “Make a description from the picture name”', 'newsagent-alt-text' ) );
		self::now( $stored['nsat_enabled'] ? __( 'The button is switched on now. It stands on the page where one picture is edited, under the field for the description. The small window of “Media” does not have this button.', 'newsagent-alt-text' ) : __( 'The button is switched off now. The list of pictures without a description works without this button.', 'newsagent-alt-text' ) );
		echo '</div>';
		// Not the whole of “Media”, where he would have to look for it: the very page where the button stands.
		$last = $stored['nsat_enabled'] ? get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ) ) : array();
		if ( $last ) {
			nsat_go( array( array( admin_url( 'post.php?post=' . (int) $last[0] . '&action=edit' ), __( 'See this button on the page of your newest picture', 'newsagent-alt-text' ) ) ) );
		}
		echo '</section>';

		echo '<section id="nsat-delete"><h2>' . esc_html__( 'If you delete the plugin', 'newsagent-alt-text' ) . '</h2>';
		/**
		 * Filters what stays and what goes when the plugin is deleted, for a plugin that has this one inside.
		 *
		 * @param array $words tick (words of the tick); keep and all (without and with the tick): stays, goes (lists), note.
		 */
		$words = (array) apply_filters(
			'nsat_delete_lists',
			array(
				'tick' => __( 'Also delete the settings of the plugin and its lists of the descriptions it made', 'newsagent-alt-text' ),
				'keep' => array(
					'stays' => array(
						__( 'All descriptions of your pictures in “Media”', 'newsagent-alt-text' ),
						__( 'The settings of the plugin', 'newsagent-alt-text' ),
						__( 'The lists of the descriptions the plugin made and you removed', 'newsagent-alt-text' ),
					),
					'goes'  => array( __( 'Descriptions of the pictures in the articles written before: they stay only in “Media”', 'newsagent-alt-text' ) ),
					'note'  => __( 'Install the plugin again, and everything is in its place. We advise you to leave it so.', 'newsagent-alt-text' ),
				),
				'all'  => array(
					'stays' => array( __( 'All descriptions of your pictures in “Media”', 'newsagent-alt-text' ) ),
					'goes'  => array(
						__( 'Descriptions of the pictures in the articles written before: they stay only in “Media”', 'newsagent-alt-text' ),
						__( 'The settings of the plugin', 'newsagent-alt-text' ),
						__( 'The lists of the descriptions the plugin made and you removed: you can no longer bring those back', 'newsagent-alt-text' ),
					),
					'note'  => '',
				),
			)
		);
		echo '<div data-nsat-set' . ( (int) $del === $stored['nsat_delete_on_uninstall'] ? '' : ' data-nsat-other' ) . '>';
		self::tick( 'nsat_delete_on_uninstall', $del, $words['tick'] );
		echo '</div><div class="nsat-cases">';
		// Both answers are here; the tick itself shows the one that is true for it (styles), without scripts too.
		foreach ( array( 'keep', 'all' ) as $case ) {
			echo '<div class="nsat-case is-' . esc_attr( $case ) . ( ( 'all' === $case ) === (bool) $del ? ' is-now' : '' ) . '"><div class="nsat-two">';
			foreach ( array( 'stays' => __( 'Will stay', 'newsagent-alt-text' ), 'goes' => __( 'Will go', 'newsagent-alt-text' ) ) as $key => $head ) {
				echo '<div class="is-' . esc_attr( $key ) . '"><h3>' . esc_html( $head ) . '</h3><ul class="nsat-dots">';
				foreach ( $words[ $case ][ $key ] as $line ) {
					echo '<li>' . esc_html( $line ) . '</li>';
				}
				echo '</ul></div>';
			}
			echo '</div>' . ( '' !== $words[ $case ]['note'] ? '<p>' . esc_html( $words[ $case ]['note'] ) . '</p>' : '' ) . '</div>';
		}
		echo '</div>';
		echo '</section>';

		echo '<section id="nsat-saved" class="nsat-save"><button type="submit" name="submit" class="button button-primary" data-nsat-works="' . esc_attr__( 'Saving…', 'newsagent-alt-text' ) . '">' . esc_html__( 'Save the settings', 'newsagent-alt-text' ) . '</button>';
		$said = isset( $_GET['saved'] ) ? sanitize_key( wp_unslash( $_GET['saved'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( 'yes' === $said ) {
			echo '<div class="nsat-good" data-nsat-told role="status"><p>' . esc_html__( 'The settings are saved.', 'newsagent-alt-text' ) . '</p>';
			if ( isset( $_GET['kept'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
				nsat_save_kept();
			}
			echo '</div>';
		} elseif ( 'asks' === $said ) {
			nsat_save_asks( __( 'Save the settings', 'newsagent-alt-text' ), self::url( 'settings' ) );
		} elseif ( 'no' === $said ) {
			echo '<div class="notice notice-error inline" data-nsat-told role="alert"><p>' . esc_html__( 'Your site could not save the change. What was chosen before still works. Press “Save the settings” again.', 'newsagent-alt-text' ) . '</p>';
			\Newsagent_Write_1::under( self::writer() );
			echo '</div>';
		}
		echo '</section></form>';
		$this->paid_line();
		echo '</div>';
	}

	/**
	 * What is true now; it hides while something else is ticked and not saved yet (assets/look).
	 *
	 * @param string $words Words.
	 * @return void
	 */
	private static function now( $words ) {
		echo '<p data-nsat-now>' . esc_html( $words ) . '</p>';
	}

	/**
	 * One tick with its words.
	 *
	 * @param string $name  Setting.
	 * @param mixed  $on    What is stored.
	 * @param string $words Words.
	 * @return void
	 */
	private static function tick( $name, $on, $words ) {
		echo '<label class="nsat-check"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( 1, $on, false ) . '> <span>' . esc_html( $words ) . '</span></label>';
	}

	/**
	 * What happens to a newly uploaded image right now.
	 *
	 * @param bool $on The stored switch.
	 * @return string
	 */
	private static function upload_state( $on ) {
		$text = $on
			? __( 'This function is switched on now. You upload a picture, and the plugin makes a description from its name, if the name says what is in the picture. If you upload the picture into an article, it gets the description when you publish or update the article. A picture waits for you in the list of pictures without a description if its name is only the title of the article, has a number that may only count the pictures, or is in other letters than your site.', 'newsagent-alt-text' )
			: __( 'This function is switched off now: the plugin does not make descriptions for new pictures.', 'newsagent-alt-text' );

		/**
		 * Filters the line under "Auto-apply on upload".
		 *
		 * For a plugin that changes what happens on upload (see nsat_alt_text), so that the line stays true.
		 *
		 * @param string $text What the screen says.
		 * @param bool   $on   The stored switch.
		 */
		return (string) apply_filters( 'nsat_upload_state', $text, $on );
	}

	/**
	 * Load the admin script and style where the plugin actually does something.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function assets( $hook ) {
		$is_settings = in_array( $hook, array( 'settings_page_newsagent-alt-text', 'media_page_' . Library::SLUG ), true );
		$is_editor   = 'post.php' === $hook && get_option( 'nsat_enabled', 1 );
		if ( ! $is_settings && ! $is_editor ) {
			return;
		}

		if ( $is_editor ) {
			// The button belongs next to the alt field, which exists on attachments only.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || 'attachment' !== $screen->post_type ) {
				return;
			}
		}

		$js    = NSAT_DIR . 'assets/js/admin.js';
		$css   = NSAT_DIR . 'assets/css/admin.css';
		$js_v  = file_exists( $js ) ? filemtime( $js ) : NSAT_VERSION;
		$css_v = file_exists( $css ) ? filemtime( $css ) : NSAT_VERSION;

		nsat_motion_assets( NSAT_URL . 'assets/motion/' );
		if ( $is_settings ) {
			nsat_stay_assets( NSAT_URL . 'assets/stay/' );
			nsat_look_assets( NSAT_URL . 'assets/look/' );
			nsat_speak_assets( NSAT_URL . 'includes/speak/' );
			nsat_up_assets( NSAT_URL . 'assets/up/' );
			nsat_page_assets( NSAT_URL . 'assets/page/' );
		}
		if ( $is_editor ) {
			wp_enqueue_script( 'nsat-admin', NSAT_URL . 'assets/js/admin.js', array( 'jquery', 'nsat-motion' ), $js_v, true );
			wp_localize_script(
				'nsat-admin',
				'nsatAlt',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'nsat_ajax' ),

					/*
					 * Every string the script can show lives here: a sentence built
					 * from fragments in JavaScript cannot be translated.
					 */
					'i18n'    => array(
						'generate'   => __( 'Make a description from the picture name', 'newsagent-alt-text' ),
						'generating' => __( 'The plugin is making a description…', 'newsagent-alt-text' ),
						'done'       => __( 'The plugin has made a description. Read it. If the description fits the picture, press “Update” on this page: without this the description is not saved.', 'newsagent-alt-text' ),
						'hasText'    => __( 'This picture already has a description. The plugin does not change it.', 'newsagent-alt-text' ),
						'typed'      => __( 'While the plugin was making a description, you began to write your own. Your description stays.', 'newsagent-alt-text' ),
						'error'      => __( 'Your site did not answer, and the plugin could not make a description. Try again.', 'newsagent-alt-text' ),
						'old'        => Library::said_words()['old'],
						'out'        => Library::said_words()['out'],
						'write'      => __( 'Write to the developer', 'newsagent-alt-text' ),
						'tab'        => __( '(opens in a new tab)', 'newsagent-alt-text' ),
					),
					'write'   => \Newsagent_Write_1::url( self::writer() ),
				)
			);
		}
		\Newsagent_Write_1::style();
		if ( 'media_page_' . Library::SLUG === $hook ) {
			if ( 'all' === Library::tab() ) {
				All::assets();
			} else {
				Library::assets();
			}
		}
		wp_enqueue_style( 'nsat-admin', NSAT_URL . 'assets/css/admin.css', $is_settings ? array( 'nsat-page' ) : array(), $css_v );
	}
}
