<?php
/**
 * Media > Alt Text: which images have no alt text, and a safe way to fill them.
 *
 * Two groups: pictures whose name says something (a description is proposed, the person ticks what fits, all at once if they
 * like), and pictures whose name is of no use (the field to write or dictate stands open at once). A group without pictures is not shown. With JavaScript a press works in small parts, so hundreds of
 * pictures do not stop on a small hosting; without it the same form saves the pictures of one page.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Library overview and bulk fill (empty alt text only).
 */
class Library {

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	const SLUG = 'newsagent-alt-text-library';

	/**
	 * Images per page.
	 *
	 * @var int
	 */
	const PER_PAGE = 20;

	/**
	 * Pictures handled in one request of a big press.
	 *
	 * @var int
	 */
	const PART = 25;

	/**
	 * The one instance.
	 *
	 * @var Library|null
	 */
	private static $instance = null;

	/**
	 * Get the instance, creating and booting it on first call.
	 *
	 * @return Library
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			add_action( 'admin_menu', array( self::$instance, 'menu' ) );
			add_action( 'admin_post_nsat_fill', array( self::$instance, 'fill' ) );
			foreach ( array( 'rows', 'ids', 'fill_part', 'write', 'made' ) as $action ) {
				add_action( 'wp_ajax_nsat_' . $action, array( self::$instance, 'ajax_' . $action ) );
			}
		}
		return self::$instance;
	}

	/**
	 * Add Media > Alt Text.
	 *
	 * @return void
	 */
	public function menu() {
		if ( ! Admin::own_pages() ) {
			return;
		}
		add_media_page(
			Admin::name(),
			Admin::name(),
			'upload_files',
			self::SLUG,
			array( $this, 'page' )
		);
	}

	/**
	 * All pictures without a description, newest first, in two groups.
	 *
	 * @return array named (ids with a description made from the name), blank (ids whose name says nothing), others (ids this person may not change).
	 */
	private static function sorted() {
		$ids = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => -1,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin-only screen.
					'relation' => 'OR',
					array(
						'key'     => Ajax::ALT_KEY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => Ajax::ALT_KEY,
						'value' => '',
					),
				),
			)
		);
		$out = array(
			'named' => array(),
			'blank' => array(),
			'others' => array(),
		);
		/**
		 * Filters the pictures without a description the screen shows.
		 *
		 * For a plugin that knows which pictures need none (decoration).
		 *
		 * @param int[] $ids Attachments, newest first.
		 */
		$ids = array_map( 'intval', (array) apply_filters( 'nsat_library_pictures', $ids ) );
		if ( $ids ) {
			Names::prepare();
		}
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			_prime_post_caches( $chunk, false, true );
			foreach ( $chunk as $id ) {
				$out[ ! current_user_can( 'edit_post', $id ) ? 'others' : ( '' !== Ajax::build_alt( $id ) ? 'named' : 'blank' ) ][] = (int) $id;
			}
		}
		return $out;
	}

	/** The field for a description, once, for the scripts of both screens: they make their own copy of it in every card. */
	public static function field() {
		echo '<template id="nsat-field">';
		nsat_field(
			array(
				'id'          => 'nsat-words',
				'max'         => 500,
				'placeholder' => __( 'For example: two gold rings on a wooden table', 'newsagent-alt-text' ),
			)
		);
		echo '</template>';
	}

	/** The nonce of the requests of this screen. */
	const NONCE = 'nsat_library';

	/** Script of this screen. */
	public static function assets() {
		nsat_field_assets( NSAT_URL . 'assets/field/' );
		nsat_cards_assets( NSAT_URL . 'assets/cards/' );
		wp_enqueue_script( 'nsat-answer', NSAT_URL . 'assets/js/answer.js', array(), NSAT_VERSION, true );
		wp_enqueue_script( 'nsat-library', NSAT_URL . 'assets/js/library.js', array( 'nsat-answer', 'nsat-motion', 'nsat-field', 'nsat-stay', 'nsat-cards' ), NSAT_VERSION, true );
		wp_localize_script(
			'nsat-library',
			'nsatLibrary',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( self::NONCE ),
				'field' => nsat_field_labels(),
				'all'   => All::url(),
				'names' => All::url( 'names' ),
				'lang'  => nsat_speak_code(),
				't'     => array(
					'ask'     => __( 'What is in the picture?', 'newsagent-alt-text' ),
					'save'    => __( 'Save the description', 'newsagent-alt-text' ),
					'cancel'  => __( 'Close without saving', 'newsagent-alt-text' ),
					'change'  => __( 'Change the description', 'newsagent-alt-text' ),
					'aswas'   => __( 'Put it back as it was', 'newsagent-alt-text' ),
					'gone'    => __( 'It is as it was: this picture has no description.', 'newsagent-alt-text' ),
					'part'    => (string) self::PART,
					'saved'   => __( 'Saved: this picture has a description now.', 'newsagent-alt-text' ),
					'empty'   => __( 'The field is empty. Write what is in the picture.', 'newsagent-alt-text' ),
					'changed' => __( 'While you were writing, somebody else changed this description. You see the other text above the field, and your text is still in the field. If you press “Save the description”, your text replaces the other one.', 'newsagent-alt-text' ),
					'nosave'  => __( 'Your site could not save the description. Your text is still in the field: press “Save the description” again.', 'newsagent-alt-text' ),
					'right'   => __( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ),
					'norest'  => __( 'Your site could not save the change. What is done stays done: press the button again, and the rest follows.', 'newsagent-alt-text' ),
					'silent'  => __( 'Your site did not answer. Reload the page.', 'newsagent-alt-text' ),
					'long'    => array_map( array( __CLASS__, 'long_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'togo'    => array_map( array( __CLASS__, 'togo_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					/* translators: %s: number of pictures */
					'chosen'  => __( 'Pictures ticked: %s', 'newsagent-alt-text' ),
					'heads'   => array_map( array( __CLASS__, 'head_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'untick'  => __( 'Untick all pictures', 'newsagent-alt-text' ),
					'first'   => __( 'Add descriptions to the ticked pictures', 'newsagent-alt-text' ),
					'none'    => __( 'Nothing is ticked yet: tick “It fits”.', 'newsagent-alt-text' ),
					'many'    => array_map( array( __CLASS__, 'add_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'every'   => array_map( array( __CLASS__, 'every_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'busy'    => __( 'The plugin is working…', 'newsagent-alt-text' ),
					/* translators: 1: descriptions done, 2: all of them */
					'adding'  => __( 'Adding: %1$s of %2$s', 'newsagent-alt-text' ),
					/* translators: 1: descriptions done, 2: all of them */
					'taking'  => __( 'Removing: %1$s of %2$s', 'newsagent-alt-text' ),
					/* translators: 1: descriptions done, 2: all of them */
					'giving'  => __( 'Bringing back: %1$s of %2$s', 'newsagent-alt-text' ),
					/* translators: %s: number of pictures */
					'had'     => __( 'Not touched, because somebody has described them meanwhile: %s.', 'newsagent-alt-text' ),
					/* translators: %s: number of pictures */
					'cannot'  => __( 'Not described, because they are no longer on the site or their name has changed: %s.', 'newsagent-alt-text' ),
					'numbers' => __( 'While you were looking at this page, the number of pictures without a description changed. Nothing was added. Look at the new number and press the button again.', 'newsagent-alt-text' ),
					'undo'    => array_map( array( __CLASS__, 'undo_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'bring'   => array_map( array( __CLASS__, 'bring_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					/* translators: %s: number of descriptions */
					'undone'  => __( 'Descriptions removed: %s', 'newsagent-alt-text' ),
					/* translators: %s: number of descriptions */
					'kept'    => __( 'Not removed, because a person has changed them: %s.', 'newsagent-alt-text' ),
					/* translators: %s: number of descriptions */
					'brought' => __( 'Descriptions brought back: %s', 'newsagent-alt-text' ),
					'stay'    => __( 'Do not close this page.', 'newsagent-alt-text' ),
					/* translators: %s: number of descriptions */
					'saved_n' => __( 'Descriptions added: %s', 'newsagent-alt-text' ),
					'goneno'  => __( 'Your site could not do it: the description still stands on the picture. Press the button again.', 'newsagent-alt-text' ),
					'show'    => __( 'Show these descriptions', 'newsagent-alt-text' ),
					'cardA'   => array_map( array( __CLASS__, 'card_named' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'cardB'   => array_map( array( __CLASS__, 'card_blank' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'cardC'   => array_map( array( __CLASS__, 'card_all' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					'waits'   => array_map( array( __CLASS__, 'blank_words' ), array_combine( range( 0, 199 ), range( 0, 199 ) ) ),
					/* translators: %s: number of descriptions */
					'every_n' => __( 'All descriptions (%s)', 'newsagent-alt-text' ),
					'left'    => __( 'Every picture of this list has a description now.', 'newsagent-alt-text' ),
					'find'    => __( 'Find a picture', 'newsagent-alt-text' ),
					'example' => __( 'For example: apples', 'newsagent-alt-text' ),
					'nothing' => __( 'Nothing is found. Try only a part of the word.', 'newsagent-alt-text' ),
					'met'     => __( 'While you were writing, the plugin added a description of its own. You see it above the field, and your text is still in the field. If you press “Save the description”, your text replaces it.', 'newsagent-alt-text' ),
					'unadded' => self::unadded_words(),
					'refused' => __( 'Your site could not save the descriptions. The descriptions already added stay. Press the button again: the plugin goes on with the rest.', 'newsagent-alt-text' ),
					'lost'    => __( 'Your site did not answer. The descriptions already added stay. Press the button again: the plugin goes on with the rest.', 'newsagent-alt-text' ),
					'cut'     => __( 'Your site stopped answering. What is done stays done: press the button again, and the rest follows.', 'newsagent-alt-text' ),
				) + self::said_words(),
			)
		);
	}

	/** How many ticked pictures got no description, because the site could not save it. @return string With %s for the number. */
	private static function unadded_words() {
		/* translators: %s: number of descriptions */
		return __( 'Descriptions not added: %s', 'newsagent-alt-text' );
	}

	/**
	 * Why a press was refused, for the scripts of both screens: each true for one cause only.
	 *
	 * @return string[]
	 */
	public static function said_words() {
		return array(
			'code' => __( 'Nothing is saved yet. The sign “<” stands right before a letter, and a browser takes that for code. Put a space after “<” and press “Save the description” again.', 'newsagent-alt-text' ),
			'old'  => __( 'This page has been open so long that your site does not accept its buttons any more. What is done stays done. Reload the page and press again.', 'newsagent-alt-text' ),
			'out'  => __( 'You are signed out of your site, so it did not accept this press. What is done stays done. Sign in again and open this page anew.', 'newsagent-alt-text' ),
		);
	}

	/**
	 * How long a big work takes, before it begins.
	 *
	 * @param int $n Minutes.
	 * @return string With %s for the number.
	 */
	public static function long_words( $n ) {
		/* translators: %s: number of minutes */
		return _n( 'This will take about %s minute.', 'This will take about %s minutes.', $n, 'newsagent-alt-text' );
	}

	/**
	 * How long it still takes, while it works.
	 *
	 * @param int $n Minutes.
	 * @return string With %s for the number.
	 */
	public static function togo_words( $n ) {
		/* translators: %s: number of minutes */
		return _n( 'About %s minute is left.', 'About %s minutes are left.', $n, 'newsagent-alt-text' );
	}

	/**
	 * Words of the button for this many pictures. The forms of a number repeat by its last two digits, so 200 of them are
	 * enough for the script.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function add_words( $n ) {
		/* translators: %s: number of pictures */
		return _n( 'Add a description to %s picture', 'Add descriptions to %s pictures', $n, 'newsagent-alt-text' );
	}

	/**
	 * Words of the button that ticks all pictures.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function every_words( $n ) {
		/* translators: %s: number of pictures */
		return _n( 'Tick %s picture', 'Tick all %s pictures', $n, 'newsagent-alt-text' );
	}

	/**
	 * Words beside the big number.
	 *
	 * @param int $n Number.
	 * @return string
	 */
	public static function head_words( $n ) {
		/* translators: stands beside a big number: «10 pictures without a description» */
		return _n( 'picture: the plugin proposes a description made from its name', 'pictures: the plugin proposes descriptions made from their names', $n, 'newsagent-alt-text' );
	}

	/**
	 * How it stands with the first heap, for its card.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function card_named( $n ) {
		/* translators: %s: number of pictures; stands under «The plugin understood the name» */
		return $n ? _n( '%s picture: check the description', '%s pictures: check the descriptions', $n, 'newsagent-alt-text' ) : __( 'No such pictures are left', 'newsagent-alt-text' );
	}

	/**
	 * How it stands with the second heap, for its card.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function card_blank( $n ) {
		/* translators: %s: number of pictures; stands under «Waiting for your words» */
		return $n ? _n( '%s picture: describe it yourself', '%s pictures: describe them yourself', $n, 'newsagent-alt-text' ) : __( 'No such pictures are left', 'newsagent-alt-text' );
	}

	/**
	 * How many descriptions there are, for the card of all of them.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function card_all( $n ) {
		/* translators: %s: number of descriptions */
		return $n ? _n( '%s description is ready', '%s descriptions are ready', $n, 'newsagent-alt-text' ) : __( 'There is no description yet', 'newsagent-alt-text' );
	}

	/**
	 * Words beside the number of the pictures he describes himself.
	 *
	 * @param int $n Number.
	 * @return string
	 */
	public static function blank_words( $n ) {
		/* translators: stands beside a big number: «10 pictures are waiting for your description» */
		return _n( 'picture is waiting for your description', 'pictures are waiting for your description', $n, 'newsagent-alt-text' );
	}

	/** One of these texts with its number. */
	private static function with( $text, $n ) {
		return sprintf( $text, number_format_i18n( $n ) );
	}

	/**
	 * Words of the button beside the result.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function undo_words( $n ) {
		/* translators: %s: number of descriptions */
		return _n( 'Put it back as it was: remove %s description', 'Put it back as it was: remove %s descriptions', $n, 'newsagent-alt-text' );
	}

	/**
	 * Words of the button that brings them back.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function bring_words( $n ) {
		/* translators: %s: number of descriptions */
		return _n( 'Bring back %s description', 'Bring back %s descriptions', $n, 'newsagent-alt-text' );
	}

	/**
	 * Words of the button that removes this many ticked descriptions.
	 *
	 * @param int $n Number.
	 * @return string With %s for the number.
	 */
	public static function remove_words( $n ) {
		/* translators: %s: number of descriptions */
		return _n( 'Remove the ticked %s description', 'Remove the ticked %s descriptions', $n, 'newsagent-alt-text' );
	}

	/** The tab shown: names | all. */
	public static function tab() {
		return isset( $_GET['tab'] ) && 'all' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'all' : 'names'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		echo '<div class="wrap nsat-wrap nsat-page" ';
		nsat_motion_attributes( __( 'The plugin is working…', 'newsagent-alt-text' ) );
		echo ' ';
		$tab = self::tab();
		nsat_stay_attributes( $tab, 'names' );
		nsat_speak_attributes();
		echo '>';
		nsat_speak_globe();
		\Newsagent_Write_1::heading( Admin::name(), Admin::writer() );
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr( Admin::name() ) . '">';
		foreach ( array(
			'names' => __( 'Pictures without a description', 'newsagent-alt-text' ),
			'all'   => __( 'All descriptions', 'newsagent-alt-text' ),
		) as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( Admin::url( $key ) ) . '"' . ( $key === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		nsat_stay_prepares();
		if ( 'all' === $tab ) {
			All::body();
		} else {
			$this->body();
		}
		nsat_up();
		echo '</div>';
	}

	/**
	 * The screen itself, without the heading.
	 *
	 * @return void
	 */
	public function body() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only paging and result display.
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$blank  = isset( $_GET['bpaged'] ) ? max( 1, absint( wp_unslash( $_GET['bpaged'] ) ) ) : 1;
		$filled = isset( $_GET['filled'] ) ? absint( wp_unslash( $_GET['filled'] ) ) : null;
		$said   = isset( $_GET['said'] ) ? sanitize_key( wp_unslash( $_GET['said'] ) ) : '';
		// phpcs:enable
		$sorted = self::sorted();
		$n      = count( $sorted['named'] );
		$b      = count( $sorted['blank'] );
		$o      = count( $sorted['others'] );
		$worked = History::made() || History::removed();
		$paged  = min( $paged, max( 1, (int) ceil( $n / self::PER_PAGE ) ) );
		$blank  = min( $blank, max( 1, (int) ceil( $b / self::PER_PAGE ) ) );
		$own    = Admin::own_pages();
		// No name on this site is of use: then nothing here promises descriptions from names.
		$by_hand = 0 === $n && $b > 0;
		echo '<div class="nsat-look">';
		self::field();
		echo '<section class="is-first' . ( $worked ? ' is-short' : '' ) . '">';
		$this->said( $said, $filled );
		echo '<h2>' . esc_html( $own ? __( 'Let your pictures bring readers from Google', 'newsagent-alt-text' ) : ( $by_hand ? __( 'Describe the pictures yourself, without AI', 'newsagent-alt-text' ) : __( 'Descriptions from the names of the pictures, without AI', 'newsagent-alt-text' ) ) ) . '</h2>';
		echo '<p>' . ( $by_hand ? esc_html__( 'The names of your pictures do not say what is in them, so the best description is yours. Write or dictate one short sentence about each picture. The plugin puts it into “Media” and into the articles where this picture stands. This costs nothing.', 'newsagent-alt-text' ) : esc_html__( 'The plugin does not look at the picture itself, but at its name. If a picture is called “Gold ring”, the plugin makes a description out of it. A name like “IMG_2045” says nothing, so it is better that you describe such a picture. This costs nothing, and nothing is sent anywhere.', 'newsagent-alt-text' ) ) . '</p>';
		$this->cards( $n, $b );
		echo '</section>';
		if ( 0 === $n + $b ) {
			$any  = array_sum( (array) wp_count_attachments( 'image' ) );
			$head = $o > 0 ? __( 'Every picture you may change has a description', 'newsagent-alt-text' ) : ( $any ? __( 'Every picture on your site has a description', 'newsagent-alt-text' ) : __( 'There are no pictures on your site yet', 'newsagent-alt-text' ) );
			echo '<section id="nsat-none"><h2>' . esc_html( $head ) . '</h2><p>' . esc_html__( 'There is nothing to do now. When you upload a new picture, open this page again.', 'newsagent-alt-text' ) . '</p>';
			$this->others( $o );
			echo '</section>';
		}
		if ( $n > 0 ) {
			$this->named( $sorted['named'], $paged );
		}
		if ( $b > 0 ) {
			$this->blank( $sorted['blank'], $blank, $by_hand );
		}
		if ( $n + $b > 0 && $o > 0 ) {
			echo '<section id="nsat-others"><h2>' . esc_html__( 'Pictures of other people', 'newsagent-alt-text' ) . '</h2>';
			$this->others( $o );
			echo '</section>';
		}
		if ( $own ) {
			Page::section();
		}
		if ( $own && current_user_can( 'manage_options' ) ) {
			echo '<section id="nsat-to-settings">';
			echo '<h2>' . esc_html__( 'New pictures', 'newsagent-alt-text' ) . '</h2><p>' . esc_html( get_option( 'nsat_auto_apply', 0 ) ? __( 'The plugin makes descriptions for new pictures by itself, from their names. You can switch this off in the settings.', 'newsagent-alt-text' ) : __( 'The plugin can also make descriptions for new pictures by itself, from their names. You switch this on in the settings.', 'newsagent-alt-text' ) ) . '</p>';
			nsat_go( array( array( Admin::url( 'settings' ), __( 'Open the settings of the plugin', 'newsagent-alt-text' ) ) ) );
			echo '</section>';
		}
		if ( $own && ! $worked ) {
			// What the owner of the site gets; after the first work it leaves the place to the work.
			echo '<section id="nsat-gain"><h2>' . esc_html__( 'What you get', 'newsagent-alt-text' ) . '</h2><div class="nsat-page__row"><div class="nsat-page__inner"><h3>' . esc_html( preg_replace( '/[.。।]$/u', '', __( 'New readers from Google.', 'newsagent-alt-text' ) ) ) . '</h3><p>' . esc_html__( 'Google understands your pictures better and can show them in its search.', 'newsagent-alt-text' ) . '</p></div><div class="nsat-page__inner"><h3>' . esc_html( preg_replace( '/[.。।]$/u', '', __( 'Blind people can use your site too.', 'newsagent-alt-text' ) ) ) . '</h3><p>' . esc_html__( 'Their program reads the description of a picture aloud.', 'newsagent-alt-text' ) . '</p></div></div></section>';
		}
		if ( ! $worked ) {
			echo '<section id="nsat-how"><h2>' . esc_html__( 'How it works', 'newsagent-alt-text' ) . '</h2><ul class="nsat-dots">' . ( $by_hand
				? '<li>' . esc_html__( 'You write or dictate one short sentence about a picture, for example “Two gold rings on a wooden table”.', 'newsagent-alt-text' ) . '</li>'
				: '<li>' . esc_html__( 'The plugin makes a short description of a picture from its name, for example “Two gold rings on a wooden table”.', 'newsagent-alt-text' ) . '</li><li>' . esc_html__( 'You only check it.', 'newsagent-alt-text' ) . '</li>' ) . '<li>' . esc_html__( 'On the page itself the description is not seen.', 'newsagent-alt-text' ) . '</li><li>' . esc_html__( 'Descriptions a person wrote do not change.', 'newsagent-alt-text' ) . '</li></ul></section>';
		}
		echo '</div>';
	}

	/**
	 * Pictures this person may not describe: how many, and who may.
	 *
	 * @param int $o Number.
	 * @return void
	 */
	private function others( $o ) {
		if ( $o > 0 ) {
			/* translators: %s: number of pictures */
			echo '<p>' . esc_html( sprintf( _n( '%s picture without a description was uploaded by another person, and you may not change it. An editor or an administrator of the site can describe it.', '%s pictures without a description were uploaded by other people, and you may not change them. An editor or an administrator of the site can describe them.', $o, 'newsagent-alt-text' ), number_format_i18n( $o ) ) ) . '</p>';
		}
	}

	/**
	 * What there is on this page: two heaps, each with its number and its reason, and the way to all descriptions.
	 *
	 * @param int $n Pictures with a proposed description.
	 * @param int $b Pictures he describes himself.
	 * @return void
	 */
	private function cards( $n, $b ) {
		$cards = array();
		if ( $n > 0 ) {
			$cards[] = array(
				'to'    => '#nsat-named-part',
				'sign'  => 'text',
				'name'  => __( 'The plugin understood the name', 'newsagent-alt-text' ),
				'state' => self::with( self::card_named( $n ), $n ),
				'tone'  => 'work',
			);
		}
		if ( $b > 0 ) {
			$cards[] = array(
				'to'    => '#nsat-blank-part',
				'sign'  => 'pencil',
				'name'  => __( 'Waiting for your words', 'newsagent-alt-text' ),
				'state' => self::with( self::card_blank( $b ), $b ),
				'tone'  => 'work',
			);
		}
		$all     = All::count();
		$cards[] = array(
			'to'    => All::url(),
			'id'    => 'all',
			'sign'  => 'list',
			'name'  => __( 'All descriptions', 'newsagent-alt-text' ),
			'state' => self::with( self::card_all( $all ), $all ),
			'tone'  => '',
		);
		nsat_cards( '', $cards );
	}

	/**
	 * Pictures with a proposed description.
	 *
	 * @param int[] $ids   All of them.
	 * @param int   $paged Page.
	 * @return void
	 */
	private function named( $ids, $paged ) {
		$n    = count( $ids );
		$show = array_slice( $ids, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );
		echo '<section id="nsat-named-part" data-nsat-keep><h2 class="nsat-huge"><span class="nsat-num" data-nsat-live="named">' . esc_html( number_format_i18n( $n ) ) . '</span> <span class="nsat-num-words">' . esc_html( self::head_words( $n ) ) . '</span></h2>';
		echo '<p>' . esc_html__( 'Read the description. Does it fit the picture? Tick “It fits”: only the ticked descriptions are added.', 'newsagent-alt-text' ) . ' <span class="nsat-wide">' . esc_html__( 'They are made only from the names, nobody has looked at the pictures.', 'newsagent-alt-text' ) . '</span></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="nsat-form" data-nsat-keep data-total="' . (int) $n . '">';
		echo '<input type="hidden" name="action" value="nsat_fill" /><input type="hidden" name="paged" value="' . esc_attr( $paged ) . '" />';
		wp_nonce_field( 'nsat_fill' );
		echo '<div class="nsat-search" id="nsat-search-named"></div>';
		$this->choose( $n );
		echo '<ul class="nsat-pics" id="nsat-named">';
		foreach ( $show as $id ) {
			$this->card( $id, true );
		}
		echo '</ul>';
		$this->pages( 'paged', $paged, $n, 'named' );
		echo '<div class="nsat-act"><div class="nsat-line" id="nsat-line" role="status"></div><div class="nsat-row"><button type="submit" class="button button-primary" id="nsat-add">' . esc_html__( 'Add descriptions to the ticked pictures', 'newsagent-alt-text' ) . '</button><button type="button" class="button" id="nsat-undo" hidden></button></div></div>';
		echo '<p class="nsat-quiet">' . esc_html__( 'You can change your mind later: every description you add here stands on the tab “All descriptions”, and there you remove one or all of them.', 'newsagent-alt-text' ) . '</p></form>';
		All::way( 'names' );
		echo '</section>';
	}

	/**
	 * «Tick all», above the list; it needs the script, so without it it is not shown.
	 *
	 * @param int $n Number of all pictures with a proposed description.
	 * @return void
	 */
	private function choose( $n ) {
		echo '<label class="nsat-all" hidden><input type="checkbox" id="nsat-all"> <span>' . esc_html( sprintf( self::every_words( $n ), number_format_i18n( $n ) ) ) . '</span> <span class="nsat-many"></span></label>';
	}

	/**
	 * Pictures whose name is of no use as a description: he writes it himself.
	 *
	 * @param int[] $ids   All of them.
	 * @param int   $paged Page.
	 * @param bool  $only  Are there no others? Then this is the main thing of the page.
	 * @return void
	 */
	private function blank( $ids, $paged, $only ) {
		$n = count( $ids );
		echo '<section id="nsat-blank-part" data-nsat-keep><h2' . ( $only ? ' class="nsat-huge"' : '' ) . '><span' . ( $only ? ' class="nsat-num"' : '' ) . ' data-nsat-live="blank">' . esc_html( number_format_i18n( $n ) ) . '</span> <span class="nsat-num-words">' . esc_html( self::blank_words( $n ) ) . '</span></h2>';
		echo '<p>' . esc_html__( 'Look at the picture, write or dictate one short sentence and press “Save the description”.', 'newsagent-alt-text' ) . '</p>';
		$this->reasons( $ids );
		/**
		 * Fires under the first words about the pictures whose names say nothing: a plugin that can look at the picture itself offers it here.
		 *
		 * @param int[] $ids Pictures.
		 */
		do_action( 'nsat_blank_offer', $ids );
		echo '<div data-nsat-keep><div class="nsat-search" id="nsat-search-blank"></div><ul class="nsat-pics" id="nsat-blank">';
		foreach ( array_slice( $ids, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE ) as $id ) {
			$this->card( $id, false );
		}
		echo '</ul>';
		$this->pages( 'bpaged', $paged, $n, 'blank' );
		echo '</div>';
		All::way( 'mine' );
		echo '</section>';
	}

	/**
	 * Why the plugin offers no description for these pictures: each reason once, with a true name from this site.
	 *
	 * @param int[] $ids Pictures.
	 * @return void
	 */
	private function reasons( $ids ) {
		$one = array();
		foreach ( $ids as $id ) {
			$why = Ajax::why( $id );
			if ( ! isset( $one[ $why ] ) ) {
				$one[ $why ] = $id;
				if ( 4 === count( $one ) ) {
					break;
				}
			}
		}
		$says = array(
			/* translators: %s: name of a picture on this site, for example «cikl-oblozhka-10.webp» */
			'letters' => __( 'The name is written in other letters than your site, for example “%s”.', 'newsagent-alt-text' ),
			/* translators: %s: name of a picture on this site, for example «red-ring-3.jpg» */
			'same'    => __( 'Several pictures have the same name, only the number may differ, for example “%s”.', 'newsagent-alt-text' ),
			/* translators: %s: name of a picture on this site, for example «IMG_2045.jpg» */
			'nothing' => __( 'The name does not say what is in the picture, for example “%s”.', 'newsagent-alt-text' ),
			/* translators: 1: name of a picture on this site, 2: letters or signs, for example «ř ☕» */
			'table'   => __( 'This site cannot keep these letters of the name “%1$s”: %2$s. Write the description without them.', 'newsagent-alt-text' ),
		);
		echo '<p>' . esc_html__( 'Why the plugin does not offer a description of its own:', 'newsagent-alt-text' ) . '</p><ul class="nsat-dots" id="nsat-why">';
		foreach ( array_intersect_key( $says, $one ) as $why => $text ) {
			$file  = wp_basename( (string) get_attached_file( $one[ $why ] ) );
			$title = trim( html_entity_decode( (string) get_post_field( 'post_title', $one[ $why ], 'raw' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			// The name he sees in the card; if somebody has given the picture another title, that one is the reason.
			echo '<li>' . esc_html( sprintf( $text, '' === $title || sanitize_title( $title ) === sanitize_title( pathinfo( $file, PATHINFO_FILENAME ) ) ? $file : $title, 'table' === $why ? Words::listed( (array) Words::lost( Ajax::proposal( $one[ $why ] ) ) ) : '' ) ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * One picture.
	 *
	 * @param int  $id    Attachment.
	 * @param bool $named Is there a proposed description.
	 * @return void
	 */
	private function card( $id, $named ) {
		$name = wp_basename( (string) get_attached_file( $id ) );
		$big  = (string) wp_get_attachment_image_url( $id, 'large' );
		echo '<li class="nsat-item" data-id="' . esc_attr( $id ) . '"><a class="nsat-zoom" href="' . esc_url( $big ) . '" aria-label="' . esc_attr__( 'Show the picture bigger', 'newsagent-alt-text' ) . '">' . wp_get_attachment_image( $id, array( 80, 80 ), false, array( 'alt' => '' ) ) . '</a><div class="nsat-body"><span class="nsat-file" dir="auto">' . esc_html( $name ) . '</span>';
		$in = self::article( $id );
		if ( $in ) {
			echo '<ul class="nsat-go-in"><li><a href="' . esc_url( $in['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $in['said'] ) . '</a></li></ul>';
		}
		if ( $named ) {
			$proposal = Ajax::build_alt( $id );
			echo '<div class="nsat-offer"><p class="nsat-text" dir="auto">' . esc_html( $proposal ) . '</p><p>' . esc_html(
				Ajax::is_headline( $id, $proposal )
					? __( 'This is the title of an article. Does it fit the picture?', 'newsagent-alt-text' )
					: __( 'This description is made from the name of the picture. Does it fit?', 'newsagent-alt-text' )
			) . '</p>';
			echo '<p class="nsat-row"><label class="nsat-fits"><input type="checkbox" name="ids[]" value="' . esc_attr( $id ) . '"> <span>' . esc_html__( 'It fits', 'newsagent-alt-text' ) . '</span></label> ';
		} else {
			echo '<div class="nsat-offer">'; // the script puts the open field here
		}
		$edit = current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id ) : '';
		if ( ! $named ) {
			echo ( $edit ? '<noscript><a class="button" href="' . esc_url( $edit ) . '">' . esc_html__( 'Open the page of this picture', 'newsagent-alt-text' ) . '</a></noscript>' : '' ) . '</div></div></li>';
			return;
		}
		if ( $edit ) {
			// With the script this opens the field in the card; without it, WordPress's own page of the picture.
			echo '<a class="button nsat-self" data-text="' . esc_attr( $proposal ) . '" href="' . esc_url( $edit ) . '">' . esc_html__( 'I will write it myself', 'newsagent-alt-text' ) . '</a>';
		}
		echo '</p></div></div></li>';
	}

	/**
	 * The published article a picture stands in, if WordPress knows it: the one it was uploaded to, or the one it is the main picture of.
	 *
	 * @param int $id Attachment.
	 * @return array|null title, url.
	 */
	public static function article( $id ) {
		$post = (int) wp_get_post_parent_id( $id );
		if ( ! $post || 'publish' !== get_post_status( $post ) ) {
			$of   = get_posts(
				array(
					'post_type'      => 'any',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One page of an admin list.
					'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
				)
			);
			$post = $of ? (int) $of[0] : 0;
		}
		$title = $post ? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
		if ( '' === $title ) {
			return null;
		}
		$kind = (string) get_post_type( $post );
		return array(
			'title' => $title,
			'url'   => (string) get_permalink( $post ),
			/* translators: %s: title of an article */
			'said'  => sprintf( 'post' === $kind ? __( 'In the article: %s', 'newsagent-alt-text' ) : /* translators: %s: title of a page */ __( 'On the page: %s', 'newsagent-alt-text' ), $title ),
		);
	}

	/**
	 * A description a person wrote in the card.
	 *
	 * Stored only while the picture still holds what the person saw when they began to write.
	 *
	 * @return void
	 */
	public function ajax_write() {
		self::guard();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard() checked it.
		$id   = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$sent = isset( $_POST['text'] ) ? Words::clean( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Words::clean() is the sanitizer: it keeps every sign of the person's sentence, and code is refused below.
		$raw  = isset( $_POST['text'] ) && is_string( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Used only when the seal proves that this very text stood on this very picture before.
		$mark = isset( $_POST['mark'] ) ? sanitize_key( wp_unslash( $_POST['mark'] ) ) : '';
		$seal = isset( $_POST['seal'] ) ? sanitize_key( wp_unslash( $_POST['seal'] ) ) : '';
		$back = ! empty( $_POST['back'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! $id || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array( 'why' => 'right' ), 403 );
		}
		$old  = $back && '' !== $seal && hash_equals( Words::seal( $id, $raw ), $seal ); // «Put it back as it was»: letter for letter
		$text = $old ? $raw : $sent;
		$now  = Words::now( $id );
		if ( '' === $text && ! $back ) {
			$why = 'empty';
		} elseif ( $now !== $text && ! $old && Words::is_code( $text ) ) {
			$why = 'code';
		} elseif ( '' === $mark && ! $back && Ajax::is_from_name( $id, $now ) ) {
			$why = self::store( $id, $text, '' ); // the plugin put its own text there while he was writing: his words stay
		} elseif ( $now !== $text && Words::mark( $now ) !== $mark ) {
			$why = 'changed';
		} else {
			$why = self::store( $id, $text, $now );
		}
		if ( '' === $why && '' !== $text && History::one( History::MADE, $id ) !== $text ) {
			All::signed( $id, $text ); // his own words: the list says whose they are
		}
		$out = array( 'why' => $why ) + ( 'letters' === $why ? array( 'said' => Words::cannot( $text ) ) : array() ) + Words::told( $id, Words::now( $id ) );
		if ( '' !== $why ) {
			wp_send_json_error( $out );
		}
		wp_send_json_success( $out );
	}

	/**
	 * Store it and read it back.
	 *
	 * @param int    $id   Attachment.
	 * @param string $text New description; '' = none.
	 * @param string $base The description that stands there, letter for letter; the person has seen it.
	 * @return string '' | changed | database | letters
	 */
	public static function store( $id, $text, $base ) {
		if ( $base === $text ) {
			return '';
		}
		$lost = Words::lost( $text );
		if ( $lost ) {
			return 'letters';
		}
		if ( null === $lost ) {
			return 'database';
		}
		if ( '' === trim( $base ) ) {
			$now = Ajax::write_person( $id, $text );
		} elseif ( '' !== $text ) {
			$now = Words::replace( $id, $base, $text );
		} else {
			$rows = Words::rows( $id );
			$now  = Words::remove( $id, $base, $rows && $rows[0] === $base ? $rows : array() );
		}
		if ( $now === $text || ( '' === $text && '' === trim( $now ) ) ) {
			History::log( 'write', $id, array( 'alt' => $text ) );
			return '';
		}
		return $now === $base || '' === trim( $now . $base ) || ( '' === trim( $base ) && Ajax::is_from_name( $id, $now ) ) ? 'database' : 'changed';
	}

	/**
	 * More pictures: «Show more» with the script, pages without it.
	 *
	 * @param string $arg   Query argument of the page number.
	 * @param int    $paged Page.
	 * @param int    $n     All pictures of the group.
	 * @param string $group named | blank.
	 * @return void
	 */
	private function pages( $arg, $paged, $n, $group ) {
		if ( $n <= self::PER_PAGE ) {
			return;
		}
		echo '<p class="nsat-more" hidden><button type="button" class="button" data-more="' . esc_attr( $group ) . '" data-total="' . (int) $n . '">' . esc_html__( 'Show more pictures', 'newsagent-alt-text' ) . '</button></p>';
		echo '<div class="nsat-pages">' . wp_kses_post(
			(string) paginate_links(
				array(
					'base'    => add_query_arg( $arg, '%#%', remove_query_arg( array( 'said', 'filled', 'had', 'cannot', 'left', 'gone', 'kept', 'paged', 'bpaged' ) ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) ceil( $n / self::PER_PAGE ),
				)
			)
		) . '</div>';
	}

	/* ------------------------------------------------------------ requests */

	/** Nonce and right, or stop here. */
	private static function guard() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'why' => 'right' ), 403 );
		}
	}

	/** More cards of a group. Pictures that left the group meanwhile (they have a description now) are counted by the script. */
	public function ajax_rows() {
		self::guard();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard() checked it.
		$group = isset( $_POST['group'] ) && 'blank' === sanitize_key( wp_unslash( $_POST['group'] ) ) ? 'blank' : 'named';
		$from  = isset( $_POST['from'] ) ? absint( wp_unslash( $_POST['from'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$ids = self::found( self::sorted()[ $group ], $group );
		ob_start();
		foreach ( array_slice( $ids, $from, self::PER_PAGE ) as $id ) {
			$this->card( $id, 'named' === $group );
		}
		wp_send_json_success(
			array(
				'html'  => (string) ob_get_clean(),
				'total' => count( $ids ),
			)
		);
	}

	/** The numbers of all pictures with a proposed description, for «Tick all». */
	public function ajax_ids() {
		self::guard();
		wp_send_json_success( array( 'ids' => self::found( self::sorted()['named'], 'named' ) ) );
	}

	/**
	 * Those whose name or proposed description has the words of the search field.
	 *
	 * @param int[]  $ids   Pictures.
	 * @param string $group named | blank.
	 * @return int[]
	 */
	private static function found( $ids, $group ) {
		$q = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked it.
		return '' === $q ? $ids : array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $q, $group ) {
					return self::has( $q, wp_basename( (string) get_attached_file( $id ) ) . ' ' . ( 'named' === $group ? Ajax::build_alt( $id ) : get_the_title( $id ) ) );
				}
			)
		);
	}

	/** Has this text these words, whatever the letters: large or small? */
	public static function has( $q, $text ) {
		return false !== ( function_exists( 'mb_stripos' ) ? mb_stripos( $text, $q, 0, 'UTF-8' ) : stripos( $text, $q ) );
	}

	/** One part of a big press. */
	public function ajax_fill_part() {
		self::guard();
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked it.
		$out = self::write( array_slice( $ids, 0, self::PART ) );
		if ( '' !== $out['why'] ) {
			wp_send_json_error( $out );
		}
		wp_send_json_success( $out );
	}

	/**
	 * What the last press did (without the script).
	 *
	 * @param string   $said   nothing | refused.
	 * @param int|null $filled Images that got a description.
	 * @return void
	 */
	private function said( $said, $filled ) {
		if ( null !== $filled ) {
			/* translators: %s: number of pictures */
			echo '<div class="nsat-good" data-nsat-told role="status"><p>' . esc_html( sprintf( _n( 'Done: %s picture now has a description.', 'Done: %s pictures now have descriptions.', $filled, 'newsagent-alt-text' ), number_format_i18n( $filled ) ) ) . '</p></div>';
		}
		// Those that got none, each reason with its number.
		$less = array(
			/* translators: %s: number of pictures */
			'had'    => __( 'Not touched, because somebody has described them meanwhile: %s.', 'newsagent-alt-text' ),
			/* translators: %s: number of pictures */
			'cannot' => __( 'Not described, because they are no longer on the site or their name has changed: %s.', 'newsagent-alt-text' ),
			'left'   => self::unadded_words(),
		);
		foreach ( $less as $key => $text ) {
			$n = isset( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			if ( $n > 0 ) {
				echo '<div class="notice notice-warning inline" data-nsat-told><p>' . esc_html( self::with( $text, $n ) ) . '</p>' . ( 'left' === $key && null !== $filled ? '<p>' . esc_html__( 'Your site could not save the descriptions. The descriptions already added stay. Press the button again: the plugin goes on with the rest.', 'newsagent-alt-text' ) . '</p>' : '' ) . '</div>';
			}
		}
		if ( 'nothing' === $said ) {
			echo '<div class="notice notice-warning inline" data-nsat-told><p>' . esc_html__( 'You have not ticked any picture, so no description was added. Tick “It fits” beside a picture and press the button again.', 'newsagent-alt-text' ) . '</p></div>';
		} elseif ( 'refused' === $said ) {
			echo '<div class="notice inline notice-error" data-nsat-told><p>' . esc_html__( 'Your site could not save the changes. The descriptions of the pictures have not changed. Try again.', 'newsagent-alt-text' ) . '</p>';
			\Newsagent_Write_1::under( Admin::writer() );
			echo '</div>';
		}
	}

	/**
	 * Words of the list with ticks. Also for a plugin that has its own descriptions to show.
	 *
	 * @return array
	 */
	public static function made_words() {
		return array(
			'find'     => __( 'Find a description', 'newsagent-alt-text' ),
			'example'  => __( 'For example: apples', 'newsagent-alt-text' ),
			'by'       => __( 'Which descriptions to show', 'newsagent-alt-text' ),
			'none'     => __( 'Nothing is found here. Try only a part of the word, or press “All” above.', 'newsagent-alt-text' ),
			'all'      => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( 'Tick %s description', 'Tick all %s descriptions', $n, 'newsagent-alt-text' );
				}
			),
			'picked'   => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( '%s description ticked', '%s descriptions ticked', $n, 'newsagent-alt-text' );
				}
			),
			'remove'   => nsat_picks_forms( array( __CLASS__, 'remove_words' ) ),
			'calm'     => __( 'A description you remove can be brought back at once.', 'newsagent-alt-text' ),
			/* translators: {w}: the description */
			'tick'     => __( 'Tick the description “{w}”', 'newsagent-alt-text' ),
			'one'      => __( 'Remove the description', 'newsagent-alt-text' ),
			'spared'   => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( '%s description by a person is not ticked.', '%s descriptions by a person are not ticked.', $n, 'newsagent-alt-text' );
				}
			),
			/* translators: %s: number of descriptions */
			'refused'  => __( 'Removed: %s. Your site could not save the rest. Press the button again.', 'newsagent-alt-text' ),
			/* translators: %s: number of descriptions */
			'refusedBack' => __( 'Brought back: %s. Your site could not save the rest. Press the button again.', 'newsagent-alt-text' ),
			'long'     => nsat_picks_forms( array( __CLASS__, 'long_words' ) ),
			'togo'     => nsat_picks_forms( array( __CLASS__, 'togo_words' ) ),
			'empty'    => __( 'There are no such descriptions now. Choose another list above, or first describe the pictures.', 'newsagent-alt-text' ),
			'change'   => __( 'Change', 'newsagent-alt-text' ),
			'gone'     => __( 'The description is removed', 'newsagent-alt-text' ),
			'done'     => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( '%s description is removed', '%s descriptions are removed', $n, 'newsagent-alt-text' );
				}
			),
			'backN'    => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( 'Bring back %s description', 'Bring back all %s descriptions', $n, 'newsagent-alt-text' );
				}
			),
			'backDone' => nsat_picks_forms(
				static function ( $n ) {
					/* translators: %s: number of descriptions */
					return _n( '%s description is back', '%s descriptions are back', $n, 'newsagent-alt-text' );
				}
			),
		) + self::said_words();
	}

	/** «Put it back as it was» beside the result, and «Bring back» after it. */
	public function ajax_made() {
		self::guard();
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked it.
		$out = 'back' === $op ? self::bring_back( nsat_picks_ids() ) : self::take_back( 'remove' === $op ? nsat_picks_ids() : array() );
		wp_send_json_success(
			array(
				'done'  => $out['ids'],
				'kept'  => $out['kept'],
				'left'  => $out['left'],
				'words' => array_map( static fn( $id ) => Words::told( $id, Words::now( $id ) ), $out['ids'] ),
			)
		);
	}

	/**
	 * A picture left as it is, because it has another description than the one this plugin knows.
	 *
	 * @param int    $id  Picture.
	 * @param string $now Its description.
	 * @return array id, told.
	 */
	private static function left_alone( $id, $now ) {
		return array(
			'id'   => (int) $id,
			/* translators: %s: description of a picture */
			'told' => sprintf( __( 'A person has written another description of this picture, so it stays: “%s”.', 'newsagent-alt-text' ), $now ),
		);
	}

	/**
	 * Bring removed descriptions back, each only while its picture still has none.
	 *
	 * @param int[] $ids Pictures.
	 * @return array ids (they have this description now), kept (they have another one), left (how many the database refused).
	 */
	private static function bring_back( $ids ) {
		$out = array(
			'ids'  => array(),
			'kept' => array(),
			'left' => 0,
		);
		foreach ( $ids as $id ) {
			$text = History::one( History::GONE, $id );
			$now  = Words::now( $id );
			if ( ! current_user_can( 'edit_post', $id ) || ( '' === $text && '' === trim( $now ) ) ) {
				continue; // nothing to bring back: it is not among those done, so the number stays true
			}
			if ( '' !== trim( $now ) ) { // brought back in another window already, or described by a person meanwhile
				if ( '' === $text || $now === $text ) {
					$out['ids'][] = (int) $id;
				} else {
					$out['kept'][] = self::left_alone( $id, $now );
				}
				History::drop( History::GONE, $id );
				continue;
			}
			// The undo is stored first, as with every description this plugin writes.
			if ( ! History::keep( History::MADE, $id, $text ) || ( ! Ajax::write_if_empty( $id, $text ) && Words::now( $id ) !== $text ) ) {
				++$out['left'];
				continue;
			}
			$out['ids'][] = (int) $id;
			History::drop( History::GONE, $id );
		}
		return $out;
	}

	/**
	 * Take descriptions back: each text is removed only while it is still exactly the one that was written.
	 *
	 * @param int[] $ids These pictures.
	 * @return array ids (they have no description now), kept (a person has changed it), left (how many the database refused).
	 */
	private static function take_back( $ids ) {
		$out = array(
			'ids'  => array(),
			'kept' => array(),
			'left' => 0,
		);
		foreach ( $ids as $id ) {
			$text = History::one( History::MADE, $id );
			$rows = Words::rows( $id );
			$now  = $rows ? $rows[0] : '';
			if ( ! current_user_can( 'edit_post', $id ) || 'attachment' !== get_post_type( $id ) ) {
				continue;
			}
			if ( '' === trim( $now ) ) { // removed already, in another window
				$out['ids'][] = (int) $id;
				continue;
			}
			if ( $now !== $text ) {
				$out['kept'][] = self::left_alone( $id, $now );
				continue;
			}
			// What can be brought back is stored before anything is removed.
			if ( ! History::keep( History::GONE, $id, $text ) ) {
				++$out['left'];
				continue;
			}
			$now = Words::remove( $id, $text, $rows );
			if ( '' === trim( $now ) ) {
				$out['ids'][] = (int) $id;
				History::drop( History::MADE, $id );
				delete_transient( Ajax::OWN_PREFIX . $id );
				History::forget( $id, $text );
				continue;
			}
			History::drop( History::GONE, $id );
			if ( $now === $text ) {
				++$out['left'];
			} else {
				$out['kept'][] = self::left_alone( $id, $now );
			}
		}
		return $out;
	}

	/**
	 * Back to the screen, with what to say there.
	 *
	 * @param array $args Query arguments.
	 * @return void
	 */
	private function back( $args ) {
		wp_safe_redirect( add_query_arg( $args, Admin::url( 'names' ) ) );
		exit;
	}

	/**
	 * Write the proposed descriptions of these pictures, only while their field is still empty.
	 *
	 * What happened to each of them is said, so that the number done is the number chosen, or the screen says what is missing and why.
	 *
	 * @param int[] $ids Pictures.
	 * @return array why ('' | refused), ids ([ id, text ]: they have the proposed description now), had (a person was quicker), not (no such
	 *               picture, not his, or its name says nothing any more).
	 */
	private static function write( $ids ) {
		$out = array(
			'why' => '',
			'ids' => array(),
			'had' => array(),
			'not' => array(),
		);
		if ( count( $ids ) > 3 ) {
			Names::prepare();
		}
		foreach ( array_unique( $ids ) as $id ) {
			$alt = $id && 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) && current_user_can( 'edit_post', $id ) ? Ajax::build_alt( $id ) : '';
			$now = '' === $alt ? '' : Words::now( $id );
			if ( '' === $alt ) {
				$out['not'][] = (int) $id;
				continue;
			}
			if ( '' !== trim( $now ) ) {
				$out[ $now === $alt && History::one( History::MADE, $id ) === $alt ? 'ids' : 'had' ][] = array( (int) $id, Words::told( $id, $now ) );
				continue;
			}
			// The undo is stored first: no text is written that could not be taken back.
			if ( ! History::keep( History::MADE, $id, $alt ) ) {
				$out['why'] = 'refused';
				return $out;
			}
			// Written only if still empty; a text saved meanwhile in another tab wins.
			if ( Ajax::write_if_empty( $id, $alt ) && Words::now( $id ) === $alt ) {
				$out['ids'][] = array( (int) $id, Words::told( $id, $alt ) );
				History::log( 'bulk', $id, array( 'alt' => $alt ) );

				/** This action is documented in includes/class-ajax.php */
				do_action( 'nsat_after_apply', $id, $alt );
				continue;
			}
			// A picture that is still empty was refused by the database; one that is not was described in another window or by somebody else.
			$now = Words::now( $id );
			if ( '' === trim( $now ) ) {
				$out['why'] = 'refused';
				return $out;
			}
			$out[ $now === $alt ? 'ids' : 'had' ][] = array( (int) $id, Words::told( $id, $now ) );
		}
		return $out;
	}

	/**
	 * Fill the ticked images of one page (without the script).
	 *
	 * @return void
	 */
	public function fill() {
		check_admin_referer( 'nsat_fill' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ) );
		}
		$ids   = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$paged = isset( $_POST['paged'] ) ? absint( wp_unslash( $_POST['paged'] ) ) : 1;
		if ( ! $ids ) {
			$this->back(
				array(
					'paged' => $paged,
					'said'  => 'nothing',
				)
			);
		}
		$ids = array_slice( array_unique( $ids ), 0, self::PER_PAGE );
		$out = self::write( $ids );
		$n   = count( $out['ids'] );
		$this->back(
			array( 'paged' => $paged ) + ( '' === $out['why'] || $n > 0 ? array( 'filled' => $n ) : array( 'said' => 'refused' ) ) + array_filter(
				array(
					'had'    => count( $out['had'] ),
					'cannot' => count( $out['not'] ),
					'left'   => '' === $out['why'] ? 0 : count( $ids ) - $n - count( $out['had'] ) - count( $out['not'] ),
				)
			)
		);
	}
}
