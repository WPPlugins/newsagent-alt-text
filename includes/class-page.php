<?php
/**
 * The descriptions reach the pictures that already stand in articles.
 *
 * WordPress copies a description into an article once, when the picture is put in. A picture described later keeps its empty
 * description there. So, while a page is being shown, an empty description is filled from «Media». Nothing is written into the
 * article: a description taken back is gone from the page, and with the plugin switched off the page is as it was.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pictures of a page and the words about them on the screen of the plugin.
 */
class Page {

	/** After blocks (9), shortcodes (11) and WordPress's own work with pictures (12). */
	const WHEN = 13;

	/**
	 * Wire into WordPress.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_filter( 'the_content', array( __CLASS__, 'fill' ), self::WHEN );
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'fill' ), self::WHEN );
		add_action( 'admin_post_nsat_pages', array( __CLASS__, 'renew' ) );
	}

	/**
	 * Put descriptions from «Media» into the pictures of this text whose description is empty.
	 *
	 * @param string $html Text of a page, ready to be shown.
	 * @return string
	 */
	public static function fill( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
			return $html;
		}
		// Scripts, styles, fields and comments are passed over whole: a tag inside them is not a picture of the page.
		$parts = '~<(script|style|textarea|xmp)\b.*?</\1\s*>|<!--.*?-->|<img(?=[\s/])(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~is';
		if ( ! preg_match_all( $parts, $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$empty = array();
		foreach ( $m[0] as $tag ) {
			if ( 0 === stripos( $tag[0], '<img' ) ) {
				$picture = self::picture( $tag[0] );
				if ( $picture ) {
					$empty[] = $picture + array(
						'at'  => $tag[1],
						'tag' => $tag[0],
					);
				}
			}
		}
		if ( ! $empty ) {
			return $html;
		}
		$ids = self::ids( $empty );
		foreach ( array_reverse( $empty, true ) as $i => $picture ) { // From the end: the places before it stay true.
			$text = $ids[ $i ] ? self::text( $ids[ $i ] ) : '';
			if ( '' !== $text ) {
				$alt  = 'alt="' . esc_attr( $text ) . '"';
				$tag  = null === $picture['alt'] ? '<img ' . $alt . substr( $picture['tag'], 4 ) : substr_replace( $picture['tag'], $alt, $picture['alt'][0], $picture['alt'][1] );
				$html = substr_replace( $html, $tag, $picture['at'], strlen( $picture['tag'] ) );
			}
		}
		return $html;
	}

	/**
	 * One tag: is its description empty, and what says which picture it is.
	 *
	 * @param string $tag The tag.
	 * @return array|null id (0 = not said), file, alt (place and length of the attribute; null = there is none); null = leave it.
	 */
	private static function picture( $tag ) {
		preg_match_all( '~([^\s"\'>/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?~', $tag, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, 4 );
		$has = array();
		$alt = null;
		foreach ( $m as $a ) {
			$name = strtolower( $a[1][0] );
			if ( isset( $has[ $name ] ) ) {
				continue; // A browser takes the first one.
			}
			$has[ $name ] = trim( html_entity_decode( $a[4][0] ?? ( isset( $a[3] ) && $a[3][1] >= 0 ? $a[3][0] : ( $a[2][0] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
			if ( 'alt' === $name ) {
				$alt = array( $a[0][1], strlen( $a[0][0] ) );
			}
		}
		if ( '' !== ( $has['alt'] ?? '' ) || '' !== ( $has['aria-label'] ?? '' ) || '' !== ( $has['aria-labelledby'] ?? '' )
			|| in_array( strtolower( $has['role'] ?? '' ), array( 'presentation', 'none' ), true ) || 'true' === strtolower( $has['aria-hidden'] ?? '' ) ) {
			return null;
		}
		$file = '';
		foreach ( array( 'src', 'data-src', 'data-lazy-src', 'data-orig-file' ) as $name ) {
			if ( ! empty( $has[ $name ] ) && 0 !== strpos( $has[ $name ], 'data:' ) ) {
				$file = $has[ $name ];
				break;
			}
		}
		if ( '' === $file ) {
			return null;
		}
		$id = preg_match( '~(?:^|\s)wp-image-(\d+)(?:\s|$)~', $has['class'] ?? '', $c ) ? (int) $c[1] : 0;
		foreach ( array( 'data-id', 'data-attachment-id' ) as $name ) {
			if ( ! $id && isset( $has[ $name ] ) && ctype_digit( $has[ $name ] ) ) {
				$id = (int) $has[ $name ];
			}
		}
		return array(
			'id'   => $id,
			'file' => $file,
			'alt'  => $alt,
		);
	}

	/**
	 * Which picture of «Media» each one is. The number written in the article is believed only when the file is the same: after
	 * a site has been moved, it can belong to quite another picture.
	 *
	 * @param array[] $pictures See picture().
	 * @return int[] By the same keys; 0 = not known.
	 */
	private static function ids( $pictures ) {
		$out   = array();
		$files = array();
		$given = array_values( array_unique( array_filter( array_column( $pictures, 'id' ) ) ) );
		if ( $given ) {
			update_meta_cache( 'post', $given ); // One question to the database for all pictures of the page.
		}
		foreach ( $pictures as $i => $picture ) {
			$out[ $i ] = $picture['id'] && self::name( (string) get_post_meta( $picture['id'], '_wp_attached_file', true ) ) === self::name( $picture['file'] ) ? $picture['id'] : 0;
			if ( ! $out[ $i ] ) {
				$files[ $i ] = self::in_uploads( $picture['file'] );
			}
		}
		$ask = array_values( array_unique( array_merge( array(), ...array_values( $files ) ) ) );
		if ( $ask ) {
			$found = self::by_file( $ask );
			foreach ( $files as $i => $names ) {
				foreach ( $names as $name ) {
					if ( isset( $found[ $name ] ) ) {
						$out[ $i ] = $found[ $name ];
						break;
					}
				}
			}
			update_meta_cache( 'post', array_values( array_unique( array_filter( $out ) ) ) );
		}
		return $out;
	}

	/**
	 * Name of a file without what WordPress and picture plugins add to it: size, “scaled”, the mark of an edit, a second ending.
	 *
	 * @param string $file Path or address.
	 * @return string
	 */
	private static function name( $file ) {
		$name = strtolower( rawurldecode( basename( (string) strtok( $file, '?#' ) ) ) );
		$name = preg_replace( '~(?:\.(?:jpe?g|png|gif|webp|avif|bmp|heic|svg))+$~', '', $name );
		do {
			$was  = $name;
			$name = preg_replace( '~-(?:\d+x\d+|scaled|rotated|e\d{10,})$~', '', $name );
		} while ( $was !== $name );
		return $name;
	}

	/**
	 * How the file of this address can be called in «Media».
	 *
	 * @param string $url Address in the article.
	 * @return string[] None = it is not a file of this site.
	 */
	private static function in_uploads( $url ) {
		$base = (string) wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( '' === $base || 0 !== strpos( $path, $base . '/' ) || ( $host && preg_replace( '~^www\.~', '', strtolower( $host ) ) !== preg_replace( '~^www\.~', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ) ) {
			return array();
		}
		$file  = substr( $path, strlen( $base ) + 1 );
		$whole = preg_replace( '~-\d+x\d+(\.\w+)$~', '$1', $file );
		return array_values( array_unique( array( $file, $whole, preg_replace( '~(\.\w+)$~', '-scaled$1', $whole ) ) ) );
	}

	/**
	 * Pictures with these files: one question for the whole page, and the answer is remembered where the site has a store for it.
	 *
	 * @param string[] $files Names as «Media» keeps them.
	 * @return int[] By name; a name that two pictures have is not there.
	 */
	private static function by_file( $files ) {
		global $wpdb;
		$key   = 'pages_' . md5( implode( '|', $files ) . wp_cache_get_last_changed( 'posts' ) );
		$found = wp_cache_get( $key, 'nsat' );
		if ( is_array( $found ) ) {
			return $found;
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN (" . implode( ',', array_fill( 0, count( $files ), '%s' ) ) . ')', $files ) ); // phpcs:ignore WordPress.DB, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- As many %s as files; the answer is cached below.
		$found = array();
		$two   = array();
		foreach ( (array) $rows as $row ) {
			if ( isset( $found[ $row->meta_value ] ) ) {
				$two[ $row->meta_value ] = true;
			}
			$found[ $row->meta_value ] = (int) $row->post_id;
		}
		$found = array_diff_key( $found, $two );
		wp_cache_set( $key, $found, 'nsat', HOUR_IN_SECONDS );
		return $found;
	}

	/**
	 * The description a picture has in «Media» now.
	 *
	 * @param int $id Picture.
	 * @return string
	 */
	private static function text( $id ) {
		/**
		 * Filters the description put into a picture of an article whose own description is empty.
		 *
		 * @param string $text Description from «Media». Give back '' to leave the picture as it is.
		 * @param int    $id   Picture.
		 */
		return trim( wp_strip_all_tags( (string) apply_filters( 'nsat_page_description', (string) get_post_meta( $id, Ajax::ALT_KEY, true ), $id ) ) );
	}

	/* ------------------------------------------------------------ the screen */

	/**
	 * Plugins that show readers a kept copy of a page: name => what makes them forget all copies.
	 *
	 * @return callable[]
	 */
	private static function keepers() {
		$fastest = $GLOBALS['wp_fastest_cache'] ?? null;
		$all     = array(
			'LiteSpeed Cache'    => array( defined( 'LSCWP_V' ), static fn() => do_action( 'litespeed_purge_all' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Its own address for this.
			'WP Rocket'          => array( function_exists( 'rocket_clean_domain' ), 'rocket_clean_domain' ),
			'W3 Total Cache'     => array( function_exists( 'w3tc_flush_all' ), 'w3tc_flush_all' ),
			'WP Super Cache'     => array( function_exists( 'wp_cache_clear_cache' ), 'wp_cache_clear_cache' ),
			'WP Fastest Cache'   => array( is_object( $fastest ) && method_exists( $fastest, 'deleteCache' ), static fn() => $fastest->deleteCache( true ) ),
			'SpeedyCache'        => array( is_callable( array( '\SpeedyCache\Delete', 'all_cache' ) ), array( '\SpeedyCache\Delete', 'all_cache' ) ),
			'Cache Enabler'      => array( (bool) has_action( 'cache_enabler_clear_complete_cache' ), static fn() => do_action( 'cache_enabler_clear_complete_cache' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Its own address for this.
			'WP-Optimize'        => array( is_callable( array( 'WPO_Page_Cache', 'delete_cache' ) ), array( 'WPO_Page_Cache', 'delete_cache' ) ),
			'Hummingbird'        => array( (bool) has_action( 'wphb_clear_page_cache' ), static fn() => do_action( 'wphb_clear_page_cache' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Its own address for this.
			'Speed Optimizer'    => array( function_exists( 'sg_cachepress_purge_cache' ), 'sg_cachepress_purge_cache' ),
			'Breeze'             => array( (bool) has_action( 'breeze_clear_all_cache' ), static fn() => do_action( 'breeze_clear_all_cache' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Its own address for this.
			'Nginx Helper'       => array( (bool) has_action( 'rt_nginx_helper_purge_all' ), static fn() => do_action( 'rt_nginx_helper_purge_all' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Its own address for this.
		);
		$out = array();
		foreach ( $all as $name => $one ) {
			if ( $one[0] ) {
				$out[ $name ] = $one[1];
			}
		}
		return $out;
	}

	/**
	 * The person has finished with the descriptions: the kept copies of pages are made anew.
	 *
	 * @return void
	 */
	public static function renew() {
		check_admin_referer( 'nsat_pages' );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ) );
		}
		$said = 'none';
		foreach ( self::keepers() as $forget ) {
			try {
				call_user_func( $forget );
				$said = 'none' === $said ? 'done' : $said;
			} catch ( \Throwable $e ) {
				$said = 'no';
			}
		}
		$back = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'pages', $said, remove_query_arg( array( 'pages', 'said', 'gone', 'kept', 'filled' ), $back ? $back : Admin::url( 'names' ) ) ) );
		exit;
	}

	/**
	 * Where the descriptions are seen, and what to press when the site keeps copies of its pages.
	 *
	 * @return void
	 */
	public static function section() {
		echo '<section id="nsat-where"><h2>' . esc_html__( 'Where your descriptions stand', 'newsagent-alt-text' ) . '</h2><ul class="nsat-dots">';
		foreach ( array(
			__( 'A description also reaches the pictures that already stand in your articles, old articles too. You do not have to open them.', 'newsagent-alt-text' ),
			__( 'The text of your articles does not change.', 'newsagent-alt-text' ),
			__( 'If a person wrote a description of a picture in the article itself, that description stays there.', 'newsagent-alt-text' ),
			__( 'If you switch off the plugin, the descriptions stay in “Media”, but the pictures in the articles written before are without them again.', 'newsagent-alt-text' ),
		) as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
		$names = implode( ', ', array_keys( self::keepers() ) );
		$may   = current_user_can( 'edit_others_posts' );
		$said  = isset( $_GET['pages'] ) ? sanitize_key( wp_unslash( $_GET['pages'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( '' !== $names ) {
			echo '<h3>' . esc_html__( 'Your site shows readers kept copies of its pages', 'newsagent-alt-text' ) . '</h3>';
			/* translators: %s: name of a plugin, for example "LiteSpeed Cache" */
			echo '<p>' . esc_html( sprintf( __( 'The plugin %s keeps these copies. Until it makes them anew, Google and readers get the old pages, without the new descriptions.', 'newsagent-alt-text' ), $names ) ) . ' ' . esc_html( $may ? __( 'When you have finished with the descriptions, press the button.', 'newsagent-alt-text' ) : __( 'When you have finished with the descriptions, ask the person who runs the site to clear the cache.', 'newsagent-alt-text' ) ) . '</p>';
		}
		if ( '' !== $names && $may ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nsat_pages">';
			wp_nonce_field( 'nsat_pages' );
			echo '<p><button type="submit" class="button" data-nsat-works="' . esc_attr__( 'Asking for new pages…', 'newsagent-alt-text' ) . '">' . esc_html__( 'Show the new descriptions on all pages', 'newsagent-alt-text' ) . '</button></p>';
			if ( 'done' === $said ) {
				/* translators: %s: name of a plugin */
				echo '<div class="nsat-good" data-nsat-told role="status"><p>' . esc_html( sprintf( __( 'Done: the plugin %s makes every page anew when somebody opens it, with the descriptions.', 'newsagent-alt-text' ), $names ) ) . '</p></div>';
			} elseif ( '' !== $said ) {
				/* translators: %s: name of a plugin */
				echo '<div class="notice notice-error inline" data-nsat-told role="status"><p>' . esc_html( sprintf( __( 'The plugin %s did not do it. Open its page and press the button that clears the cache there.', 'newsagent-alt-text' ), $names ) ) . '</p></div>';
			}
			echo '</form>';
		} elseif ( '' === $names && defined( 'WP_CACHE' ) && WP_CACHE ) {
			echo '<h3>' . esc_html__( 'Your site shows readers kept copies of its pages', 'newsagent-alt-text' ) . '</h3><p>' . esc_html__( 'We do not know which plugin or hosting keeps these copies, so we cannot make them anew ourselves. When you have finished with the descriptions, clear the cache in the place where it was switched on.', 'newsagent-alt-text' ) . '</p>';
		}
		echo '</section>';
	}
}
