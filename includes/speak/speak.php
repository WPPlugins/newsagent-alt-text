<?php
/**
 * Speak block 1.0.6: in which language the plugin talks to this person. A setting, and a small globe with the languages side by side that rescues who is lost.
 *
 *   require_once __DIR__ . '/includes/speak/speak.php';
 *   nsat_speak( array(
 *       'domain' => 'my-plugin',                      text domain of the plugin
 *       'dir'    => __DIR__ . '/languages',           its language files: my-plugin-uk.mo, my-plugin-pl_PL.mo …
 *       'can'    => 'manage_options',                 who may open its screens; this is also the default
 *   ) );
 *
 * Call it while the plugin's main file is being read. The plugin's own way of loading its languages stays as it is: when the person has
 * chosen a language, this block puts it in its place; when he has not, it does nothing at all.
 *
 *   nsat_speak_assets( plugins_url( 'includes/speak/', MY_FILE ) );    in admin_enqueue_scripts, on the plugin's own screens
 *   <div class="wrap" <?php nsat_speak_attributes(); ?>>               language and direction of the screen, on every tab
 *   nsat_speak_globe();                                                the first thing inside it, before the heading, on every tab
 *   nsat_speak_setting();                                              in the settings; not inside another <form>
 *   nsat_speak_code()                                                  'uk', 'en' …: the language of the screen now, for an address or an AI
 *   nsat_speak_right_to_left()                                         instead of is_rtl() on own screens
 *   nsat_speak_day( $time, 'j F' )                                     instead of wp_date(): the name of the month in the language of the screen
 *   nsat_speak_forget();                                               in uninstall.php, only when he ticked «delete all data»
 *
 * One record for every plugin that carries this block, whatever version: user meta newsagent_screen_language, a two-letter code. No record =
 * as in WordPress. It is his own: other people, the site and WordPress itself keep theirs. A plugin without the block never sees it.
 * It works only inside wp-admin (and in what its screens ask for in the background), never on pages for readers, in letters or in timed work.
 * It says nothing about the language of what the plugin WRITES: that is another setting of the plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_speak' ) ) {

	/** Remember what the plugin says about itself and hook in. Called without anything it answers. */
	function nsat_speak( array $about = array() ) {
		static $me = array();
		if ( ! $about || $me ) {
			return $me;
		}
		$me = $about + array( 'can' => 'manage_options' );
		add_filter( 'override_load_textdomain', 'nsat_speak_instead', 10, 2 );
		add_action( 'init', 'nsat_speak_load', 2 );
		add_action( 'change_locale', 'nsat_speak_load', 20 );
		add_action( 'admin_post_nsat_speak', 'nsat_speak_save' );
		add_action( 'admin_post_nopriv_nsat_speak', 'nsat_speak_out' ); // signed out in another window
		return $me;
	}

	/* ---- which language ---- */

	/** The languages a plugin of ours may carry: code => [ name of its file, its name in its own letters ]. English needs no file. */
	function nsat_speak_all() {
		return array(
			'en' => array( '', 'English' ),
			'uk' => array( 'uk', 'Українська' ),
			'pl' => array( 'pl_PL', 'Polski' ),
			'de' => array( 'de_DE', 'Deutsch' ),
			'es' => array( 'es_ES', 'Español' ),
			'pt' => array( 'pt_PT', 'Português' ),
			'fr' => array( 'fr_FR', 'Français' ),
			'it' => array( 'it_IT', 'Italiano' ),
			'ru' => array( 'ru_RU', 'Русский' ),
			'zh' => array( 'zh_CN', '简体中文' ),
			'ja' => array( 'ja', '日本語' ),
			'ko' => array( 'ko_KR', '한국어' ),
			'hi' => array( 'hi_IN', 'हिन्दी' ),
			'he' => array( 'he_IL', 'עברית' ),
			'ar' => array( 'ar', 'العربية' ),
			'id' => array( 'id_ID', 'Bahasa Indonesia' ),
		);
	}

	/** The file of a language in this plugin; '' = English or none. */
	function nsat_speak_file( $code ) {
		$all  = nsat_speak_all();
		$file = isset( $all[ $code ] ) && '' !== $all[ $code ][0] ? untrailingslashit( nsat_speak()['dir'] ) . '/' . nsat_speak()['domain'] . '-' . $all[ $code ][0] . '.mo' : '';
		return '' !== $file && is_readable( $file ) ? $file : '';
	}

	/** The languages this plugin really speaks: code => name in its own letters. */
	function nsat_speak_names() {
		$out = array();
		foreach ( nsat_speak_all() as $code => $l ) {
			if ( 'en' === $code || '' !== nsat_speak_file( $code ) ) {
				$out[ $code ] = $l[1];
			}
		}
		return $out;
	}

	/** What this person has chosen for our plugins; '' = nothing, as in WordPress. */
	function nsat_speak_record() {
		$user = get_current_user_id();
		$code = $user ? get_user_meta( $user, 'newsagent_screen_language', true ) : '';
		return is_string( $code ) && isset( nsat_speak_all()[ $code ] ) ? $code : '';
	}

	/** The chosen language, where it holds: on screens of wp-admin, when this plugin speaks it. '' = leave everything as it is. */
	function nsat_speak_chosen() {
		if ( ! did_action( 'plugins_loaded' ) || ( function_exists( 'is_locale_switched' ) && is_locale_switched() ) ) {
			return ''; // nobody is known yet, or a letter is written to somebody else
		}
		$behind = isset( $_GET['_locale'] ) && 'user' === $_GET['_locale'] && wp_is_json_request(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only compared, as WordPress itself does in determine_locale().
		if ( ! is_admin() && ! $behind ) {
			return '';
		}
		$code = nsat_speak_record();
		return 'en' === $code || '' !== nsat_speak_file( $code ) ? $code : '';
	}

	/** What the plugin speaks when nothing is chosen: [ code, name ]. */
	function nsat_speak_wordpress() {
		$locale = str_replace( '-', '_', get_user_locale() );
		$code   = strtolower( (string) strtok( $locale, '_' ) );
		$all    = nsat_speak_all();
		if ( is_readable( WP_LANG_DIR . '/plugins/' . nsat_speak()['domain'] . '-' . $locale . '.mo' ) && ! isset( $all[ $code ] ) ) { // from WordPress.org, a language we do not carry
			$known = get_site_transient( 'available_translations' );
			$name  = isset( $known[ $locale ]['native_name'] ) ? $known[ $locale ]['native_name'] : ( class_exists( 'Locale' ) ? Locale::getDisplayName( $locale, $locale ) : $locale );
			return array( $code, $name );
		}
		if ( 'en' === $code || '' === nsat_speak_file( $code ) || ( 'zh' === $code && ! in_array( $locale, array( 'zh_CN', 'zh_SG' ), true ) ) ) {
			return array( 'en', $all['en'][1] ); // Taiwan and Hong Kong never get simplified Chinese
		}
		return array( $code, $all[ $code ][1] );
	}

	/** The language of the screen now: [ code, name ]. */
	function nsat_speak_now() {
		$code = nsat_speak_chosen();
		return '' === $code ? nsat_speak_wordpress() : array( $code, nsat_speak_all()[ $code ][1] );
	}
	function nsat_speak_code() {
		return nsat_speak_now()[0];
	}
	function nsat_speak_right_to_left() {
		return in_array( nsat_speak_code(), array( 'ar', 'he', 'fa', 'ur' ), true );
	}

	/* ---- the texts ---- */

	/** While a language is chosen, no other file of this plugin is loaded beside it. */
	function nsat_speak_instead( $done, $domain ) {
		return $done || ( nsat_speak()['domain'] === $domain && empty( $GLOBALS['nsat_speak_mine'] ) && '' !== nsat_speak_chosen() );
	}

	/** Put the chosen language in. Runs again when WordPress has changed the language on the way and back. */
	function nsat_speak_load() {
		$code   = nsat_speak_chosen();
		$domain = nsat_speak()['domain'];
		if ( '' === $code ) {
			return;
		}
		unload_textdomain( $domain ); // Nothing of the language before stays between the lines.
		if ( 'en' === $code ) {
			$GLOBALS['l10n'][ $domain ] = new NOOP_Translations(); // Or WordPress would look for the language of the site.
			return;
		}
		$GLOBALS['nsat_speak_mine'] = true;
		load_textdomain( $domain, nsat_speak_file( $code ), determine_locale() ); // Kept under the language of the screen, or WordPress would not find it.
		$GLOBALS['nsat_speak_mine'] = false;
	}

	/** One text of the plugin in another of its languages: he who is lost reads what concerns him in the language he pressed. English = as it is. */
	function nsat_speak_in( $code, $text ) {
		static $read = array();
		if ( ! isset( $read[ $code ] ) ) {
			require_once ABSPATH . WPINC . '/pomo/mo.php';
			$read[ $code ] = new MO();
			$file          = nsat_speak_file( $code );
			if ( '' !== $file ) {
				$read[ $code ]->import_from_file( $file );
			}
		}
		return $read[ $code ]->translate( $text );
	}

	/** The day in the language of the screen: the names of months of WordPress belong to the language of WordPress. */
	function nsat_speak_day( $time, $format = 'j F' ) {
		$code = nsat_speak_code();
		if ( strtolower( substr( determine_locale(), 0, 2 ) ) === $code ) {
			return wp_date( $format, $time );
		}
		$day = ( new DateTime( '@' . (int) $time ) )->setTimezone( wp_timezone() );
		if ( 'en' === $code ) {
			return $day->format( $format );
		}
		$letters = array(
			'j' => 'd',
			'd' => 'dd',
			'F' => 'MMMM',
			'M' => 'MMM',
			'm' => 'MM',
			'n' => 'M',
			'Y' => 'yyyy',
			'l' => 'EEEE',
			'D' => 'EEE',
			'H' => 'HH',
			'G' => 'H',
			'i' => 'mm',
		);
		if ( class_exists( 'IntlDateFormatter' ) && ! array_diff( array_unique( (array) preg_split( '/[^A-Za-z]*/', $format, -1, PREG_SPLIT_NO_EMPTY ) ), array_keys( $letters ) ) ) {
			$said = ( new IntlDateFormatter( str_replace( '_', '-', nsat_speak_all()[ $code ][0] ), IntlDateFormatter::NONE, IntlDateFormatter::NONE, wp_timezone(), null, strtr( $format, $letters ) ) )->format( $day );
			if ( false !== $said ) {
				return $said;
			}
		}
		return $day->format( false === strpos( $format, 'Y' ) ? 'd.m' : 'd.m.Y' );
	}

	/* ---- the screen ---- */

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_speak_assets( $url ) {
		wp_enqueue_style( 'nsat-speak', $url . 'speak.css', array(), '1.0.6-11d228ad' );
		wp_enqueue_script( 'nsat-speak', $url . 'speak.js', array(), '1.0.6-d5cada0f', true );
	}

	/** For the wrap of the screen: its language, its direction and the answer after a change. */
	function nsat_speak_attributes() {
		$now = nsat_speak_now();
		/* translators: %s: name of a language in its own letters: «English» */
		echo ' lang="' . esc_attr( $now[0] ) . '" dir="' . ( nsat_speak_right_to_left() ? 'rtl' : 'ltr' ) . '" data-nsat-speak="' . esc_attr( '' === nsat_speak_chosen() ? 'wp' : $now[0] ) . '" data-speaks="' . esc_attr( $now[1] ) . '" data-spoke="' . esc_attr( sprintf( __( 'Now the plugin speaks: %s', 'newsagent-alt-text' ), $now[1] ) ) . '"';
	}

	/** A form of its own; the page may send it with or without the script. */
	function nsat_speak_form( $class ) {
		echo '<form class="' . esc_attr( $class ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nsat-away data-nsat-speak-form>';
		echo '<input type="hidden" name="action" value="nsat_speak"><input type="hidden" name="nsat_speak_nonce" value="' . esc_attr( wp_create_nonce( 'nsat_speak' ) ) . '">';
		$here = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		echo '<input type="hidden" name="_wp_http_referer" value="' . esc_attr( remove_query_arg( 'nsat-spoke', $here ) ) . '">';
	}

	/** Why the language has not changed: the true cause, always in the language of the screen (1.0.6). */
	function nsat_speak_why() {
		return array(
			'failed' => __( 'The language has not changed: your site did not save the choice. Press once more.', 'newsagent-alt-text' ),
			'old'    => __( 'This page has been open so long that your site does not accept its buttons any more. What is done stays done. Reload the page and press again.', 'newsagent-alt-text' ),
			'out'    => __( 'You are signed out of your site, so it did not accept this press. What is done stays done. Sign in again and open this page anew.', 'newsagent-alt-text' ),
		);
	}

	/** What is said beside a pressed language, in that very language; a refusal in the language of the screen. $code: '' = the language of the screen. */
	function nsat_speak_says( $code ) {
		$says = array(
			'wait'   => __( 'The language will change as soon as this work is finished.', 'newsagent-alt-text' ),
			'typed'  => __( 'What you typed here is not saved yet and would be lost. Save it first, or press once more to change the language without it.', 'newsagent-alt-text' ),
		);
		$text = array(
			'wait'   => 'The language will change as soon as this work is finished.',
			'typed'  => 'What you typed here is not saved yet and would be lost. Save it first, or press once more to change the language without it.',
		);
		foreach ( $says as $name => $said ) {
			echo ' data-' . esc_attr( $name ) . '="' . esc_attr( '' === $code ? $said : nsat_speak_in( $code, $text[ $name ] ) ) . '"';
		}
		foreach ( nsat_speak_why() as $name => $said ) {
			echo ' data-' . esc_attr( $name ) . '="' . esc_attr( $said ) . '"';
		}
	}

	/**
	 * The names in the globe, each once, always in this order: the language of WordPress, the chosen one, English. So nothing changes its place at a press.
	 *
	 * @return array[] value to send, code, name, is it the one that is on.
	 */
	function nsat_speak_side_by_side() {
		$now  = nsat_speak_now();
		$wp   = nsat_speak_wordpress();
		$list = array();
		if ( 'en' !== $wp[0] ) {
			$list[] = array( 'wp', $wp[0], $wp[1], $wp[0] === $now[0] );
		}
		if ( 'en' !== $now[0] && $wp[0] !== $now[0] ) {
			$list[] = array( $now[0], $now[0], $now[1], true );
		}
		$list[] = array( 'en' === $wp[0] ? 'wp' : 'en', 'en', 'English', 'en' === $now[0] );
		return $list;
	}

	/** The globe: side by side the language that is on (filled, with a tick), that of WordPress and English. One press on another one changes to it. */
	function nsat_speak_globe() {
		$told = isset( $_GET['nsat-spoke'] ) ? sanitize_key( wp_unslash( $_GET['nsat-spoke'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which line is shown after a press without scripts.
		echo '<div class="nsat-speak">';
		nsat_speak_form( 'nsat-speak__globe' );
		echo '<span class="nsat-speak__sign" role="img" aria-label="' . esc_attr__( 'Language of the plugin', 'newsagent-alt-text' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3.5 9.5h17M3.5 14.5h17M12 3c-5 5.5-5 12.5 0 18M12 3c5 5.5 5 12.5 0 18"/></svg></span><span class="nsat-speak__names">';
		foreach ( nsat_speak_side_by_side() as $l ) {
			echo $l[3] ? '<span class="nsat-speak__on" aria-current="true"' : '<button type="submit" name="language" value="' . esc_attr( $l[0] ) . '"';
			echo ' lang="' . esc_attr( $l[1] ) . '" dir="auto"';
			nsat_speak_says( $l[1] );
			echo '>' . esc_html( $l[2] ) . ( $l[3] ? '</span>' : '</button>' );
		}
		echo '</span></form>';
		if ( isset( nsat_speak_why()[ $told ] ) ) {
			echo '<p class="nsat-speak__told is-bad" role="alert">' . esc_html( nsat_speak_why()[ $told ] ) . '</p>';
		} elseif ( '' !== $told ) {
			/* translators: %s: name of a language in its own letters: «English» */
			echo '<p class="nsat-speak__told" role="status">' . esc_html( sprintf( __( 'Now the plugin speaks: %s', 'newsagent-alt-text' ), nsat_speak_now()[1] ) ) . '</p>';
		}
		echo '</div>';
	}

	/** The setting: the question, a list of the languages this plugin speaks, the button, whom it concerns. $id: for a card that leads here. */
	function nsat_speak_setting( $id = 'screen-language' ) {
		$record = nsat_speak_record();
		$chosen = nsat_speak_chosen();
		$names  = nsat_speak_names();
		echo '<div class="nsat-speak-set" id="' . esc_attr( $id ) . '">';
		nsat_speak_form( 'nsat-speak-set__form' );
		echo '<label for="' . esc_attr( $id ) . '-list">' . esc_html__( 'In which language should the plugin talk to you?', 'newsagent-alt-text' ) . '</label>';
		echo '<div class="nsat-speak-set__row"><select name="language" id="' . esc_attr( $id ) . '-list">';
		/* translators: %s: name of the language of WordPress in its own letters */
		echo '<option value="wp"' . selected( '' === $chosen, true, false ) . '>' . esc_html( sprintf( __( 'As in WordPress: %s', 'newsagent-alt-text' ), nsat_speak_wordpress()[1] ) ) . '</option>';
		foreach ( $names as $code => $name ) {
			echo '<option value="' . esc_attr( $code ) . '" lang="' . esc_attr( $code ) . '"' . selected( $chosen, $code, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select><button type="submit" class="button button-primary"';
		nsat_speak_says( '' );
		echo '>' . esc_html__( 'Show in this language', 'newsagent-alt-text' ) . '</button></div></form>';
		if ( '' !== $record && '' === $chosen ) {
			/* translators: 1: the chosen language, 2: the language the plugin speaks instead */
			echo '<p class="nsat-speak-set__note">' . esc_html( sprintf( __( 'You have chosen %1$s. This plugin does not speak it yet, so it speaks %2$s.', 'newsagent-alt-text' ), nsat_speak_all()[ $record ][1], nsat_speak_now()[1] ) ) . '</p>';
		}
		echo '<p class="nsat-speak-set__note">' . esc_html__( 'Chosen once, it works in every Newsagent plugin that has this choice. It is only for you: WordPress and other people on the site keep their language.', 'newsagent-alt-text' ) . '</p></div>';
	}

	/* ---- the write ---- */

	/** Store the choice and read it back. '' takes the record away. True only when the site really has it. */
	function nsat_speak_store( $user, $code ) {
		global $wpdb;
		if ( '' === $code ) {
			delete_user_meta( $user, 'newsagent_screen_language' );
		} else {
			update_user_meta( $user, 'newsagent_screen_language', $code );
		}
		wp_cache_delete( $user, 'user_meta' ); // What the database has, not what this request remembers.
		$wpdb->last_error = '';
		$now              = get_user_meta( $user, 'newsagent_screen_language', true );
		return $now === $code && '' === (string) $wpdb->last_error;
	}

	/** A language was pressed. */
	function nsat_speak_save() {
		$user = get_current_user_id();
		$why  = 'failed';
		$good = false;
		if ( ! isset( $_POST['nsat_speak_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nsat_speak_nonce'] ) ), 'nsat_speak' ) ) {
			$why = 'old';
		} elseif ( $user && current_user_can( nsat_speak()['can'] ) ) {
			$code = isset( $_POST['language'] ) ? sanitize_key( wp_unslash( $_POST['language'] ) ) : '';
			$good = 'wp' === $code || isset( nsat_speak_names()[ $code ] ) ? nsat_speak_store( $user, 'wp' === $code ? '' : $code ) : false;
		}
		if ( isset( $_POST['script'] ) ) {
			if ( $good ) {
				wp_send_json_success();
			}
			wp_send_json_error( array( 'why' => $why ), 200 );
		}
		$to = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'nsat-spoke', $good ? 'yes' : $why, $to ? $to : admin_url() ) );
		exit;
	}

	/** A language was pressed by somebody who is signed out: nothing is stored. The script says it on the spot, without scripts he is asked to sign in. */
	function nsat_speak_out() {
		if ( isset( $_POST['script'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nothing is read or changed: only how the answer is given.
			wp_send_json_error( array( 'why' => 'out' ), 200 );
		}
		$to = wp_get_referer();
		wp_safe_redirect( wp_login_url( $to ? $to : admin_url() ) );
		exit;
	}

	/** The plugin is deleted with all its data: the choice goes too, unless another plugin on this site still reads it. */
	function nsat_speak_forget() {
		$mine = wp_normalize_path( __DIR__ );
		foreach ( array( '/*/speak/speak.php', '/*/*/speak/speak.php', '/*/*/*/speak/speak.php' ) as $deep ) {
			foreach ( (array) glob( WP_PLUGIN_DIR . $deep ) as $file ) {
				if ( wp_normalize_path( dirname( (string) $file ) ) !== $mine ) {
					return; // another plugin with this block stands on the site, switched on or not
				}
			}
		}
		delete_metadata( 'user', 0, 'newsagent_screen_language', '', true );
	}
}
