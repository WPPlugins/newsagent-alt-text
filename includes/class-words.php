<?php
/**
 * The words of a description, letter for letter: what is typed, what is stored, and whether both are still the same.
 *
 * WordPress keeps a description as it is given: with «<», with «50%ab», with a line break. So a description is never compared after it
 * was cleaned. The screen gets a short mark of the stored words and sends it back; only the same mark means «nobody has changed it».
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read, mark, clean, replace, remove. Every write is one statement that names the old words.
 */
class Words {

	/** Beside a picture: these words are from artificial intelligence, «ai|» and the mark. Left by a plugin that used one. */
	const FROM = '_nsat_from';

	/**
	 * The description stored right now, not from the memory of this request.
	 *
	 * @param int $id Picture.
	 * @return string
	 */
	public static function now( $id ) {
		wp_cache_delete( $id, 'post_meta' );
		return (string) get_post_meta( $id, Ajax::ALT_KEY, true );
	}

	/**
	 * Every row of the description as it is stored right now; the first one is the one the site shows.
	 *
	 * @param int $id Picture.
	 * @return string[]
	 */
	public static function rows( $id ) {
		wp_cache_delete( $id, 'post_meta' );
		return array_map( 'strval', (array) get_post_meta( $id, Ajax::ALT_KEY, false ) );
	}

	/**
	 * A short mark of these very words; '' for none.
	 *
	 * @param string $text Description.
	 * @return string
	 */
	public static function mark( $text ) {
		return '' === trim( $text ) ? '' : md5( $text );
	}

	/**
	 * Proof that this description stood on this picture: with it the old words come back unchanged, whatever they are.
	 *
	 * @param int    $id   Picture.
	 * @param string $text Description.
	 * @return string
	 */
	public static function seal( $id, $text ) {
		return '' === trim( $text ) ? '' : wp_hash( 'nsat|' . (int) $id . '|' . $text, 'nonce' );
	}

	/**
	 * What the scripts need to know of a description.
	 *
	 * @param int    $id   Picture.
	 * @param string $text Description.
	 * @return string[] text, mark, seal.
	 */
	public static function told( $id, $text ) {
		return array(
			'text' => $text,
			'mark' => self::mark( $text ),
			'seal' => self::seal( $id, $text ),
		);
	}

	/**
	 * One line of typed words. Every sign stays as it was typed; only line breaks and invisible control signs become spaces.
	 *
	 * @param mixed $text Typed words.
	 * @return string
	 */
	public static function clean( $text ) {
		$text = is_string( $text ) ? wp_check_invalid_utf8( $text ) : '';
		return trim( (string) preg_replace( '/[\x00-\x1F\x7F]+|\x{2028}|\x{2029}/u', ' ', $text ) );
	}

	/**
	 * Would a browser take a part of these words for code? «5 < 7» and «<5 kg» are words, «<b» is code.
	 *
	 * @param string $text Cleaned words.
	 * @return bool
	 */
	public static function is_code( $text ) {
		return 1 === preg_match( '~<[a-z/!?]~i', $text );
	}

	/**
	 * Words the plugin itself takes from the title of a picture: code goes out, all the rest stays.
	 *
	 * @param mixed $text Words.
	 * @return string
	 */
	public static function plain( $text ) {
		$text = self::clean( $text );
		return self::is_code( $text ) ? self::clean( str_replace( '<', ' ', wp_strip_all_tags( $text ) ) ) : $text;
	}

	/**
	 * The condition «the stored words are these words, letter for letter», as a piece of SQL with one %s for each of them.
	 *
	 * The bytes are compared, so that «é» is not «e» and «A» is not «a». An old site can keep its tables in another character set
	 * (latin1) than the one it talks to its database in: there the bytes of the same word differ, so the stored words are turned
	 * into the character set of the conversation first.
	 *
	 * @param string[] $words Words.
	 * @return array [ the piece of SQL, the values for it ]
	 */
	public static function same( array $words ) {
		$holes = implode( ',', array_fill( 0, count( $words ), '%s' ) );
		$sets  = self::sets();
		if ( ! $sets ) {
			return array( "BINARY meta_value IN ({$holes})", $words );
		}
		return array( "MD5(CONVERT(meta_value USING {$sets[1]})) IN ({$holes})", array_map( 'md5', $words ) );
	}

	/**
	 * The character set of the stored words and the one of the conversation, only when the same words have different bytes in them.
	 *
	 * @return string[] [ stored, conversation ], or empty.
	 */
	private static function sets() {
		global $wpdb;
		$kept = $wpdb->get_col_charset( $wpdb->postmeta, 'meta_value' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Only where WordPress does not name the character set itself.
		$talk = $wpdb->charset ? $wpdb->charset : (string) $wpdb->get_var( 'SELECT @@character_set_results' );
		$talk = (string) preg_replace( '/\W/', '', $talk );
		if ( ! is_string( $kept ) || '' === $talk || $kept === $talk || ( 0 === strpos( $kept, 'utf8' ) && 0 === strpos( $talk, 'utf8' ) ) ) {
			return array();
		}
		return array( (string) preg_replace( '/\W/', '', $kept ), $talk );
	}

	/**
	 * Which letters of these words the site cannot keep. An old latin1 table turns a letter it does not have into «?».
	 *
	 * @param string $text Words.
	 * @return string[]|null The letters, none when all can be kept; null when the database did not answer.
	 */
	public static function lost( $text ) {
		global $wpdb;
		static $known = array();
		$text = (string) $text;
		if ( ! preg_match( '/[^\x00-\x7F]/', $text ) ) {
			return array();
		}
		$sets = self::sets();
		if ( ! $sets || 0 === strpos( $sets[0], 'utf8' ) ) {
			return array();
		}
		if ( ! isset( $known[ $text ] ) ) {
			// phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The two names are character sets the database itself has named.
			$back = $wpdb->get_var( $wpdb->prepare( "SELECT CONVERT(CONVERT(%s USING {$sets[0]}) USING {$sets[1]})", $text ) );
			if ( null === $back ) {
				return null;
			}
			$a   = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
			$b   = preg_split( '//u', (string) $back, -1, PREG_SPLIT_NO_EMPTY );
			$out = array();
			foreach ( (array) $a as $i => $sign ) {
				if ( ! isset( $b[ $i ] ) || $b[ $i ] !== $sign ) {
					$out[ $sign ] = $sign;
				}
			}
			$seen           = preg_grep( '/^[\p{M}\p{C}\p{Z}]$/u', $out, PREG_GREP_INVERT ); // an invisible part of an emoji is not named
			$known[ $text ] = array_values( $seen ? $seen : $out );
		}
		return $known[ $text ];
	}

	/**
	 * Can the site keep these words as they are?
	 *
	 * @param string $text Words.
	 * @return bool
	 */
	public static function keeps( $text ) {
		return array() === self::lost( $text );
	}

	/**
	 * The letters for a sentence: a few of them, apart from each other.
	 *
	 * @param string[] $lost Letters.
	 * @return string
	 */
	public static function listed( array $lost ) {
		return implode( ' ', array_slice( $lost, 0, 10 ) );
	}

	/**
	 * The sentence for words the site cannot keep; '' when it can.
	 *
	 * @param string $text Words.
	 * @return string
	 */
	public static function cannot( $text ) {
		$lost = self::lost( $text );
		/* translators: %s: letters or signs, for example «ř ☕» */
		return $lost ? sprintf( __( 'This site cannot keep these letters: %s. Write the description without them. Your text is still in the field.', 'newsagent-alt-text' ), self::listed( $lost ) ) : '';
	}

	/**
	 * New words in the place of these old ones, only while the old ones still stand there, letter for letter.
	 *
	 * @param int    $id   Picture.
	 * @param string $from Words that stand there.
	 * @param string $to   New words.
	 * @return string What stands there now.
	 */
	public static function replace( $id, $from, $to ) {
		global $wpdb;
		if ( ! self::keeps( $to ) ) {
			return self::now( $id ); // the words that stand are not traded for question marks
		}
		list( $same, $values ) = self::same( array( $from ) );
		// phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- One statement, so a text somebody saves at the same moment is never replaced; the piece from same() holds only placeholders; the cache is cleared right below.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key = %s AND {$same}", array_merge( array( $to, $id, Ajax::ALT_KEY ), $values ) ) );
		clean_post_cache( $id );
		return self::now( $id );
	}

	/**
	 * Take these very words away. A picture can have more than one row (an import does that): the rows read together with the check
	 * go too. The rows are never read anew here, so words somebody saves at the same moment are not among them and stay.
	 *
	 * @param int      $id   Picture.
	 * @param string   $text Words that stand there; the person has seen them.
	 * @param string[] $also The other rows, as rows() gave them when the words were checked.
	 * @return string What stands there now.
	 */
	public static function remove( $id, $text, array $also = array() ) {
		global $wpdb;
		$rows = array_values( array_unique( array_merge( array( $text ), $also ) ) );
		list( $same, $values ) = self::same( $rows );
		// phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- As many %s as rows, nothing else is put into the statement; the cache is cleared right below.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND {$same}", array_merge( array( $id, Ajax::ALT_KEY ), $values ) ) );
		clean_post_cache( $id );
		return self::now( $id );
	}
}
