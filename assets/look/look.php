<?php
/**
 * Look block 1.4.0: files, words and the small parts every screen is made of.
 *
 *   nsat_look_assets( plugins_url( 'assets/look/', MY_FILE ) );     in admin_enqueue_scripts, on the plugin's own screen
 *   <div class="nsat-look"> <section class="is-first"> … </section> <section id="limit"> … </section> … </div>
 *   nsat_say( $text, $places, $class )       a sentence; the places it names, [settings:«Settings»], stand under it, each on its own line
 *   nsat_go( $links )                        links, one under another
 *   nsat_open( $what, $args ) … nsat_open_end()   a bar «64 articles … Open ▼»; opened: «64 articles … Collapse ▲», all in one frame
 *   nsat_langs( $names, $mine, $notes )      languages to read; nsat_langs_choose() one of them to choose
 *   nsat_save_attributes( $button )          a form that says beside a changed setting that it is not saved yet
 *   nsat_save_seen( $stored )                in this form: a tab opened earlier never writes over a newer choice in silence. Then in the deed:
 *       list( $new, $how ) = nsat_save_meet( $new, $stored );    '' = write; 'kept' = write, and say nsat_save_kept() in the answer;
 *                                           'asks' = write nothing, print the form with $new in it and nsat_save_asks( $button, $url )
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_look_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_look_assets( $url ) {
		wp_enqueue_style( 'nsat-look', $url . 'look.css', array(), '1.4.0-f4239c72' );
		wp_enqueue_script( 'nsat-look', $url . 'look.js', array(), '1.4.0-f10da95e', true );
	}

	/**
	 * Links on lines of their own.
	 *
	 * @param array  $links Each: [ address, words, more attributes ]. An address of another site opens in a new tab.
	 * @param string $class More classes; «is-names» for titles of articles.
	 */
	function nsat_go( array $links, $class = '' ) {
		if ( array() === $links ) {
			return;
		}
		echo '<ul class="nsat-go' . ( '' === $class ? '' : ' ' . esc_attr( $class ) ) . '">';
		foreach ( $links as $l ) {
			$away = 1 === preg_match( '~^https?://~i', $l[0] ) && 0 !== strpos( $l[0], home_url() ) && 0 !== strpos( $l[0], admin_url() );
			echo '<li><a href="' . esc_url( $l[0] ) . '"' . ( $away || ! empty( $l['new'] ) ? ' target="_blank" rel="noopener noreferrer"' : '' ) . ( empty( $l['here'] ) ? '' : ' data-nsat-here' ) . '>' . esc_html( $l[1] ) . '</a></li>';
		}
		echo '</ul>';
	}

	/**
	 * A text that names places: «… on the tab [settings:«Settings»]». The words stay in the sentence, the way there stands under it.
	 *
	 * @param string $text   Plain text.
	 * @param array  $places Name => [ address, words of the link ].
	 * @param string $class  Class of the paragraph.
	 */
	function nsat_say( $text, array $places = array(), $class = '' ) {
		$links = array();
		$plain = (string) preg_replace_callback(
			'/\[([a-z_]+):([^\[\]]+)\]/u',
			static function ( $m ) use ( $places, &$links ) {
				if ( isset( $places[ $m[1] ] ) ) {
					$links[ $m[1] ] = $places[ $m[1] ];
				}
				return $m[2];
			},
			(string) $text
		);
		echo '<p' . ( '' === $class ? '' : ' class="' . esc_attr( $class ) . '"' ) . '>' . esc_html( $plain ) . '</p>';
		nsat_go( array_values( $links ) );
	}

	/**
	 * The bar that opens a list on the spot; close it with nsat_open_end(). Its name stays when it is opened, beside it stands «Open» or «Collapse».
	 *
	 * @param string $what The name: what is inside, with its number: «64 articles»; or another name in $args['words'], without the word «open» in it.
	 * @param array  $args id, from (an address whose part marked data-nsat-part is fetched), open, wide, words, shut.
	 */
	function nsat_open( $what, array $args = array() ) {
		$words = isset( $args['words'] ) ? $args['words'] : $what;
		$shut  = isset( $args['shut'] ) ? $args['shut'] : __( 'Collapse', 'newsagent-alt-text' );
		echo '<details class="nsat-open' . ( empty( $args['wide'] ) ? '' : ' is-wide' ) . '"' . ( empty( $args['id'] ) ? '' : ' id="' . esc_attr( $args['id'] ) . '"' ) . ( empty( $args['from'] ) ? '' : ' data-nsat-from="' . esc_url( $args['from'] ) . '"' ) . ( empty( $args['open'] ) ? '' : ' open' );
		/* translators: 1: how many more rows come at a press, 2: how many are seen, 3: how many there are */
		echo ' data-more="' . esc_attr__( 'Show %1$s more (shown: %2$s of %3$s)', 'newsagent-alt-text' ) . '">';
		echo '<summary><span class="nsat-name">' . esc_html( $words ) . '</span><span class="nsat-shown">' . esc_html__( 'Open', 'newsagent-alt-text' ) . '</span><span class="nsat-shut">' . esc_html( $shut ) . '</span></summary>';
		if ( ! empty( $args['from'] ) ) {
			echo '<noscript><p><a href="' . esc_url( $args['from'] ) . '">' . esc_html( $words ) . '</a></p></noscript>';
		}
	}

	function nsat_open_end() {
		echo '</details>';
	}

	/** Every language in its own letters. */
	function nsat_native_names() {
		return array(
			'uk' => 'Українська',
			'en' => 'English',
			'pl' => 'Polski',
			'de' => 'Deutsch',
			'es' => 'Español',
			'pt' => 'Português',
			'fr' => 'Français',
			'it' => 'Italiano',
			'ru' => 'Русский',
			'zh' => '中文',
			'ja' => '日本語',
			'ko' => '한국어',
			'hi' => 'हिन्दी',
			'he' => 'עברית',
			'ar' => 'العربية',
			'id' => 'Bahasa Indonesia',
		);
	}

	/** A form with settings: what is said beside a changed one. $button: the words of the button that saves. */
	function nsat_save_attributes( $button ) {
		/* translators: %s: words of the button */
		echo ' data-nsat-save="' . esc_attr( $button ) . '" data-saving="' . esc_attr__( 'Saving…', 'newsagent-alt-text' ) . '" data-unsaved="' . esc_attr( sprintf( __( 'Not saved yet: what was chosen before still works. Press “%s”.', 'newsagent-alt-text' ), $button ) ) . '"';
	}

	/** A mark of every setting, so that two of them can be compared. Never the setting itself: it may be a key. */
	function nsat_save_marks( array $all ) {
		$marks = array();
		foreach ( $all as $name => $value ) {
			$marks[ $name ] = substr( wp_hash( (string) wp_json_encode( $value ) ), 0, 12 );
		}
		return $marks;
	}

	/** Inside the form: how the settings stood when this page was made. $stored: as they are stored, cleaned, never what was refused. */
	function nsat_save_seen( array $stored ) {
		echo '<input type="hidden" name="nsat_seen" value="' . esc_attr( (string) wp_json_encode( nsat_save_marks( $stored ) ) ) . '" data-nsat-seen>';
	}

	/**
	 * This page may be older than the settings: another tab or another person changed them meanwhile. What only they changed stays theirs, what only
	 * he changed is his. The same setting changed by both to different values → nothing is written, he is asked; his next press writes his.
	 *
	 * @param array $mine   What he sends, cleaned the same way as $stored.
	 * @param array $stored What is stored now. Settings that belong together stand under one name.
	 * @return array The settings to write or to show again; '' | 'kept' | 'asks'.
	 */
	function nsat_save_meet( array $mine, array $stored ) {
		$seen = isset( $_POST['nsat_seen'] ) && is_string( $_POST['nsat_seen'] ) ? json_decode( wp_unslash( $_POST['nsat_seen'] ), true ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The deed has checked the nonce; the marks are only compared.
		$how  = '';
		if ( ! is_array( $seen ) ) {
			return array( $mine, $how );
		}
		$now = nsat_save_marks( $stored );
		$his = nsat_save_marks( $mine );
		foreach ( $now as $name => $mark ) {
			if ( ! isset( $seen[ $name ], $his[ $name ] ) || $seen[ $name ] === $mark || $his[ $name ] === $mark ) {
				continue;
			}
			if ( $seen[ $name ] === $his[ $name ] ) {
				$mine[ $name ] = $stored[ $name ];
				$how           = '' === $how ? 'kept' : $how;
			} else {
				$how = 'asks';
			}
		}
		return array( $mine, $how );
	}

	/** In the answer «saved»: something newer of another tab stays too. */
	function nsat_save_kept() {
		echo '<p>' . esc_html__( 'While this page was open, another setting was changed in another tab or by another person. That change stays too.', 'newsagent-alt-text' ) . '</p>';
	}

	/** Under the button: the same setting was changed elsewhere, nothing is written, both ways are one press away. $url: this screen. */
	function nsat_save_asks( $button, $url ) {
		echo '<div class="notice notice-error inline nsat-asks" data-nsat-told role="alert"><p>' . esc_html__( 'Not saved yet. While this page was open, the same setting was changed in another tab or by another person, and that newer choice works now.', 'newsagent-alt-text' ) . '</p>';
		/* translators: %s: words of the button that saves */
		echo '<p>' . esc_html( sprintf( __( 'Your choice is still on this page. Do you want it to take the place of the newer one? Press “%s” again. To keep the newer one, reload the page.', 'newsagent-alt-text' ), $button ) ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( $url ) . '" data-nsat-away>' . esc_html__( 'Reload the page', 'newsagent-alt-text' ) . '</a></p></div>';
	}

	/** Codes in the order they are shown: the languages of this site first. */
	function nsat_langs_order( array $names, array $mine ) {
		$mine = array_values( array_intersect( $mine, array_keys( $names ) ) );
		return array_merge( $mine, array_diff( array_keys( $names ), $mine ) );
	}

	/**
	 * Languages to read, nothing to choose: in its own letters, beside it the name in the language of the screen. Those of this site come first.
	 *
	 * @param string[] $names Code => name in the language of the screen.
	 * @param string[] $mine  Codes of the languages of this site.
	 * @param string[] $notes Code => a true word about this language.
	 */
	function nsat_langs( array $names, array $mine = array(), array $notes = array() ) {
		$own = nsat_native_names();
		echo '<ul class="nsat-langs">';
		foreach ( nsat_langs_order( $names, $mine ) as $code ) {
			$is    = in_array( $code, $mine, true );
			$first = isset( $own[ $code ] ) ? $own[ $code ] : $names[ $code ];
			$more  = array_filter( array( $first === $names[ $code ] ? '' : $names[ $code ], $is ? __( 'on your site', 'newsagent-alt-text' ) : '', isset( $notes[ $code ] ) ? $notes[ $code ] : '' ) );
			echo '<li' . ( $is ? ' class="is-mine"' : '' ) . '><span lang="' . esc_attr( $code ) . '" dir="auto">' . esc_html( $first ) . '</span>' . ( $more ? ' <small>' . esc_html( implode( ', ', $more ) ) . '</small>' : '' ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * One of the languages is chosen: cards to press, one always chosen. The plugin's script saves it at once and says so beside it.
	 *
	 * @param string   $name  Name of the field.
	 * @param string[] $names Code => name in the language of the screen.
	 * @param string   $now   The chosen code.
	 * @param string[] $mine  Codes of the languages of this site.
	 * @param string   $label The question, for a screen reader.
	 */
	function nsat_langs_choose( $name, array $names, $now, array $mine, $label ) {
		$own = nsat_native_names();
		echo '<fieldset class="nsat-choose"><legend class="screen-reader-text">' . esc_html( $label ) . '</legend><div class="nsat-choose__cards">';
		foreach ( nsat_langs_order( $names, $mine ) as $code ) {
			echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $code ) . '"' . checked( $code, $now, false ) . '><span><b lang="' . esc_attr( $code ) . '" dir="auto">' . esc_html( isset( $own[ $code ] ) ? $own[ $code ] : $names[ $code ] ) . '</b><small>' . esc_html( $names[ $code ] ) . '</small>' . ( in_array( $code, $mine, true ) ? '<small>' . esc_html__( 'on your site', 'newsagent-alt-text' ) . '</small>' : '' ) . '</span></label>';
		}
		echo '</div></fieldset>';
	}
}
