<?php
/**
 * History log stored in wp_options.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a short local record of what the plugin did.
 */
class History {

	/**
	 * Option the log lives in.
	 *
	 * @var string
	 */
	const OPTION = 'nsat_history';

	/**
	 * How many entries are kept.
	 *
	 * @var int
	 */
	const MAX = 50;

	/**
	 * Beside a picture: the description this plugin made from its name. It is in the list while it is still the one on the picture.
	 *
	 * @var string
	 */
	const MADE = '_nsat_made';

	/**
	 * Beside a picture: the description that was removed, for «Bring back».
	 *
	 * @var string
	 */
	const GONE = '_nsat_gone';

	/**
	 * Where version 1.6.0 and older kept them: one record for all pictures, so two windows at work lost each other's half.
	 *
	 * @var string[]
	 */
	const OLD = array(
		self::MADE => 'nsat_last_fill',
		self::GONE => 'nsat_last_removed',
	);

	/**
	 * Add an entry to the front of the log.
	 *
	 * The option is written with autoload disabled: an autoloaded option is
	 * read on every single request to the site, and a log nobody looks at most
	 * of the time has no business being in that set.
	 *
	 * @param string $action  What happened, e.g. 'generate' or 'apply'.
	 * @param int    $post_id Post involved, 0 when there is none.
	 * @param array  $payload Extra detail to store with the entry.
	 * @return void
	 */
	public static function log( $action, $post_id, $payload = array() ) {
		$entry = array(
			'time'    => current_time( 'mysql' ),
			'action'  => sanitize_text_field( $action ),
			'post_id' => absint( $post_id ),
			'payload' => $payload,
		);

		$items = get_option( self::OPTION, array() );
		if ( ! is_array( $items ) ) {
			$items = array();
		}

		array_unshift( $items, $entry );
		$items = array_slice( $items, 0, self::MAX );

		update_option( self::OPTION, $items, false );
	}

	/**
	 * Take back the newest fill-in entry of one image with this text.
	 *
	 * Used when a text we wrote was removed again because a person's text arrived
	 * at the same moment: that fill-in did not stay, so it must not be counted.
	 *
	 * @param int    $post_id Image the entry belongs to.
	 * @param string $alt     Text the entry recorded.
	 * @return void
	 */
	public static function forget( $post_id, $alt ) {
		$items = self::get();
		foreach ( $items as $i => $item ) {
			if ( isset( $item['post_id'], $item['action'], $item['payload']['alt'] )
				&& (int) $item['post_id'] === (int) $post_id
				&& in_array( $item['action'], array( 'upload', 'bulk' ), true )
				&& (string) $item['payload']['alt'] === (string) $alt ) {
				unset( $items[ $i ] );
				update_option( self::OPTION, array_values( $items ), false );
				return;
			}
		}
	}

	/**
	 * Keep a description beside its picture and read it back.
	 *
	 * @param string $what MADE | GONE.
	 * @param int    $id   Picture.
	 * @param string $text Description.
	 * @return bool True only when it is really stored.
	 */
	public static function keep( $what, $id, $text ) {
		if ( ! Words::keeps( $text ) ) {
			return false; // no scrap with «?» is left in our own record
		}
		update_post_meta( $id, $what, wp_slash( $text ) );

		return self::one( $what, $id ) === $text;
	}

	/**
	 * What is kept beside this picture, as it is stored now.
	 *
	 * @param string $what MADE | GONE.
	 * @param int    $id   Picture.
	 * @return string
	 */
	public static function one( $what, $id ) {
		wp_cache_delete( $id, 'post_meta' );

		return (string) get_post_meta( $id, $what, true );
	}

	/**
	 * Forget it.
	 *
	 * @param string $what MADE | GONE.
	 * @param int    $id   Picture.
	 * @return void
	 */
	public static function drop( $what, $id ) {
		delete_post_meta( $id, $what );
	}

	/**
	 * Descriptions made from names that still stand on their pictures exactly as they were added.
	 *
	 * @return array Image id => text, newest pictures first.
	 */
	public static function made() {
		global $wpdb;
		self::move();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One admin list; it must show this very moment.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT m.post_id, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->postmeta} a ON a.post_id = m.post_id AND a.meta_key = %s AND BINARY a.meta_value = BINARY m.meta_value INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'attachment' WHERE m.meta_key = %s AND m.meta_value <> '' ORDER BY m.post_id DESC", Ajax::ALT_KEY, self::MADE ) );

		return self::pairs( $rows );
	}

	/**
	 * Descriptions that were removed and can be brought back: the picture has none now.
	 *
	 * @return array Image id => text, newest pictures first.
	 */
	public static function removed() {
		global $wpdb;
		self::move();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One admin list; it must show this very moment.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT m.post_id, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_type = 'attachment' LEFT JOIN {$wpdb->postmeta} a ON a.post_id = m.post_id AND a.meta_key = %s AND TRIM(a.meta_value) <> '' WHERE m.meta_key = %s AND m.meta_value <> '' AND a.meta_id IS NULL ORDER BY m.post_id DESC", Ajax::ALT_KEY, self::GONE ) );

		return self::pairs( $rows );
	}

	/**
	 * Rows of the database as a list.
	 *
	 * @param object[]|null $rows Rows.
	 * @return array Image id => text.
	 */
	private static function pairs( $rows ) {
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->post_id ] = (string) $row->meta_value;
		}

		return $out;
	}

	/**
	 * After an update from 1.6.0 or older: the two old records are taken apart, a record for every picture. The old one is deleted only
	 * when all of it is read back from the new place, so a site that stops in the middle loses nothing: next time it goes on.
	 *
	 * @return void
	 */
	private static function move() {
		global $wpdb;
		foreach ( self::OLD as $what => $option ) {
			$old = get_option( $option, null );
			if ( null === $old ) {
				continue;
			}
			$old = array_filter( is_array( $old ) ? $old : array(), 'is_string' );
			unset( $old[0] );
			$ok = true;
			foreach ( array_chunk( $old, 200, true ) as $part ) {
				$ids   = array_map( 'intval', array_keys( $part ) );
				$place = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				$read  = "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ({$place})";
				// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders -- As many placeholders as pictures, nothing else is put into the statements; once after an update.
				$have = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $read, array_merge( array( $what ), $ids ) ) ) );
				$rows = array();
				$args = array();
				foreach ( $part as $id => $text ) {
					if ( ! in_array( (int) $id, $have, true ) ) {
						$rows[] = '(%d, %s, %s)';
						array_push( $args, (int) $id, $what, $text );
					}
				}
				if ( $rows ) {
					$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $rows ), $args ) );
					$have = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $read, array_merge( array( $what ), $ids ) ) ) );
				}
				// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders
				foreach ( $ids as $id ) {
					wp_cache_delete( $id, 'post_meta' );
				}
				$ok = $ok && ! array_diff( $ids, $have );
			}
			if ( $ok ) {
				delete_option( $option );
			}
		}
	}

	/**
	 * Read the log.
	 *
	 * @return array Newest first.
	 */
	public static function get() {
		$items = get_option( self::OPTION, array() );

		return is_array( $items ) ? $items : array();
	}
}
