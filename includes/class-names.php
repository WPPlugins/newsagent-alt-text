<?php
/**
 * When the name of a picture is of no use as its description, although it holds real words.
 *
 * Two cases. The name is in other letters than the site: «cikl-oblozhka-10» on a Ukrainian site. The same words stand on several
 * pictures and only the number differs: such a name does not say what is in this very picture.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Looks at the language of the site and at the names of the other pictures. Changes nothing.
 */
class Names {

	/**
	 * Letters of the languages that are not written in Latin ones: letters => first parts of WordPress's codes of languages.
	 *
	 * @var string[]
	 */
	const LETTERS = array(
		'\p{Cyrillic}'                       => 'uk ru be bel bg sr mk kk kir ky mn tg tt ba cv os sah ab',
		'\p{Arabic}'                         => 'ar ary arq azb ckb fa haz ps skr snd sd ug ur',
		'\p{Hebrew}'                         => 'he iw yi',
		'\p{Devanagari}'                     => 'hi mr ne sa bho mai brx',
		'\p{Han}'                            => 'zh',
		'\p{Han}\p{Hiragana}\p{Katakana}'    => 'ja',
		'\p{Hangul}\p{Han}'                  => 'ko',
		'\p{Greek}'                          => 'el',
		'\p{Bengali}'                        => 'bn as',
		'\p{Gurmukhi}'                       => 'pa',
		'\p{Gujarati}'                       => 'gu',
		'\p{Oriya}'                          => 'or ory',
		'\p{Tamil}'                          => 'ta',
		'\p{Telugu}'                         => 'te',
		'\p{Kannada}'                        => 'kn',
		'\p{Malayalam}'                      => 'ml',
		'\p{Sinhala}'                        => 'si',
		'\p{Thai}'                           => 'th',
		'\p{Lao}'                            => 'lo',
		'\p{Myanmar}'                        => 'my',
		'\p{Khmer}'                          => 'km',
		'\p{Georgian}'                       => 'ka xmf',
		'\p{Armenian}'                       => 'hy',
		'\p{Ethiopic}'                       => 'am ti tir',
		'\p{Tibetan}'                        => 'bo dz dzo',
		'\p{Thaana}'                         => 'dv',
	);

	/**
	 * Letters of the site, as a class of a regular expression; found once in a request.
	 *
	 * @var string[] Locale => letters.
	 */
	private static $site = array();

	/**
	 * How many pictures have these words in their names; only while many pictures are looked at in one request.
	 *
	 * @var int[]|null Words => number of pictures.
	 */
	private static $many = null;

	/** A new, renamed or deleted picture: what was counted before is not true any more. */
	public static function hooks() {
		foreach ( array( 'add_attachment', 'edit_attachment', 'delete_attachment' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget' ), 1 );
		}
	}

	/** Count anew next time. */
	public static function forget() {
		self::$many = null;
	}

	/**
	 * In which letters does the site write? The language of the site decides. When that is one of the languages in Latin letters, the
	 * newest titles are asked too: many keep WordPress in English and write in another language.
	 *
	 * @return string
	 */
	public static function site() {
		global $wpdb;
		$locale = get_locale();
		if ( isset( self::$site[ $locale ] ) ) {
			return self::$site[ $locale ];
		}
		$code = strtolower( (string) strtok( $locale, '_-' ) );
		foreach ( self::LETTERS as $letters => $codes ) {
			if ( in_array( $code, explode( ' ', $codes ), true ) ) {
				self::$site[ $locale ] = $letters;
				return $letters;
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Titles only, once in a request; no function of WordPress gives them without the whole articles.
		$titles = (array) $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page','product') AND post_title <> '' ORDER BY ID DESC LIMIT 30" );
		$found  = array();
		foreach ( $titles as $title ) {
			$found[] = self::of( $title );
		}
		$found                 = array_count_values( $found );
		$most                  = $found ? (string) array_search( max( $found ), $found, true ) : '';
		self::$site[ $locale ] = '' !== $most && '\p{Latin}' !== $most && $found[ $most ] >= 5 && 2 * $found[ $most ] > count( $titles ) ? $most : '\p{Latin}';
		return self::$site[ $locale ];
	}

	/**
	 * In which letters is most of this text?
	 *
	 * @param string $text Text.
	 * @return string One of LETTERS or the Latin ones.
	 */
	private static function of( $text ) {
		if ( preg_match( '/[\p{Hiragana}\p{Katakana}]/u', $text ) ) {
			return '\p{Han}\p{Hiragana}\p{Katakana}';
		}
		if ( preg_match( '/\p{Hangul}/u', $text ) ) {
			return '\p{Hangul}\p{Han}';
		}
		$best = '\p{Latin}';
		$most = (int) preg_match_all( '/\p{Latin}/u', $text );
		foreach ( array_keys( self::LETTERS ) as $letters ) {
			$n = (int) preg_match_all( '/[' . $letters . ']/u', $text );
			if ( $n > $most ) {
				$most = $n;
				$best = $letters;
			}
		}
		return $best;
	}

	/**
	 * Can a reader of the site read this name? At least one real word of it is in the letters of the site, and none is an ordinary word
	 * in others. The name of a thing may stay: «Чорний Samsung Galaxy».
	 *
	 * @param string $text Name of a picture, already cleaned.
	 * @return bool
	 */
	public static function readable( $text ) {
		$site = self::site();
		$own  = 0;
		foreach ( (array) preg_split( '/[^\p{L}\p{M}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
			if ( preg_match( '/[' . $site . ']/u', $word ) ) {
				$low  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
				$own += in_array( $low, Ajax::SMALL_WORDS, true ) || ! preg_match( '/[' . $site . ']{2}|[\p{Han}\p{Hangul}]/u', $word ) ? 0 : 1;
				continue;
			}
			if ( ! preg_match( '/\p{L}/u', $word ) || in_array( $word, Ajax::SMALL_WORDS, true ) ) {
				continue;
			}
			// «iPhone», «BMW», «X5», «cm» stand in texts of every language.
			if ( ! preg_match( '/^[\p{Latin}\p{N}]*(\p{Lu}|\p{N})[\p{Latin}\p{N}]*$|^\p{Latin}{1,3}$/u', $word ) ) {
				return false;
			}
		}
		return $own > 0;
	}

	/**
	 * The words of a name without its numbers: two pictures with the same words cannot be told apart by their names.
	 * A number that belongs to a model («FH16») is not a counter.
	 *
	 * @param string $title Title of a picture as it is stored.
	 * @return array words; counted: was there a number.
	 */
	private static function words( $title ) {
		$text  = (string) preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', ' ', Ajax::clean( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$out   = array();
		$count = false;
		foreach ( explode( ' ', $text ) as $word ) {
			if ( ! preg_match( '/^[A-Z]{1,2}\p{N}{1,4}$/u', $word ) ) {
				$bare  = (string) preg_replace( '/\p{N}+/u', '', $word );
				$count = $count || $bare !== $word;
				$word  = $bare;
			}
			if ( '' !== $word ) {
				$out[] = function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
			}
		}
		return array( implode( ' ', $out ), $count );
	}

	/**
	 * Is there a number in this name that may be only a counter? Who names a series uploads it one by one: at the first picture nobody
	 * knows yet of the others.
	 *
	 * @param int $id Picture.
	 * @return bool
	 */
	public static function counted( $id ) {
		return self::words( (string) get_post_field( 'post_title', $id, 'raw' ) )[1];
	}

	/** Many pictures are looked at in this request: the names of all of them are read once. */
	public static function prepare() {
		if ( null !== self::$many ) {
			return;
		}
		global $wpdb;
		$many = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Names only; thousands of whole attachments would not fit in the memory of a small hosting.
		foreach ( array_count_values( (array) $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit' AND post_mime_type LIKE 'image/%' AND post_title <> ''" ) ) as $title => $n ) {
			$words = self::words( (string) $title )[0];
			if ( '' !== $words ) {
				$many[ $words ] = ( $many[ $words ] ?? 0 ) + $n;
			}
		}
		self::$many = $many;
	}

	/**
	 * Do these words stand on another picture too?
	 *
	 * @param int $id Picture.
	 * @return bool
	 */
	public static function repeated( $id ) {
		global $wpdb;
		$words = self::words( (string) get_post_field( 'post_title', $id, 'raw' ) )[0];
		if ( '' === $words ) {
			return false;
		}
		if ( null !== self::$many ) {
			return ( self::$many[ $words ] ?? 0 ) > 1;
		}
		$longest = '';
		foreach ( explode( ' ', $words ) as $word ) {
			$longest = strlen( $word ) > strlen( $longest ) ? $word : $longest;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Names only, for one picture.
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_title FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit' AND post_mime_type LIKE %s AND ID <> %d AND post_title LIKE %s", 'image/%', $id, '%' . $wpdb->esc_like( $longest ) . '%' ) ) as $title ) {
			if ( self::words( $title )[0] === $words ) {
				return true;
			}
		}
		return false;
	}
}
