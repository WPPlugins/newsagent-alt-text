<?php
/**
 * AJAX handler and the upload hook.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds alt text and writes it to the attachment.
 */
class Ajax {

	/**
	 * Meta key WordPress keeps the image alt text in.
	 *
	 * @var string
	 */
	const ALT_KEY = '_wp_attachment_image_alt';

	/**
	 * Prefix of the short-lived note "this alt row is ours".
	 *
	 * @var string
	 */
	const OWN_PREFIX = 'nsat_own_';

	/**
	 * Beside a new picture uploaded into an article that is still being written: its description waits until the article goes out.
	 *
	 * @var string
	 */
	const WAIT = '_nsat_wait';

	/**
	 * This request is adding a row by itself right now, so on_alt_row_added() has nothing to settle: whoever adds looks around himself.
	 *
	 * @var bool
	 */
	private static $adding = false;

	/**
	 * Words that programs and themes put into file names. A person writes them too, so they only make the rule stricter.
	 *
	 * @var string[]
	 */
	const FILE_WORDS = array( 'article', 'featured', 'feature', 'cover', 'thumbnail', 'thumb', 'banner', 'header', 'hero', 'background', 'bg', 'post', 'blog', 'generated', 'image', 'images', 'img', 'photo', 'picture', 'pic', 'output', 'result', 'render', 'export', 'default', 'placeholder', 'sample', 'draft', 'temp', 'tmp', 'test', 'version', 'ver', 'preview', 'original', 'resized', 'cropped', 'rotated', 'web', 'webp', 'full', 'main', 'hd' );

	/**
	 * Names of programs whose saved pictures carry them.
	 *
	 * @var string[]
	 */
	const APPS = array( 'chatgpt', 'openai', 'gpt', 'xai', 'grok', 'gemini', 'dall', 'dalle', 'midjourney', 'imagen', 'firefly', 'whatsapp', 'canva', 'photoshop', 'shutterstock', 'istock', 'istockphoto', 'adobestock', 'depositphotos', 'unsplash', 'pexels', 'pixabay', 'freepik' );

	/**
	 * Words too small to describe anything beside a code: small words, «picture» in some languages, short names of months.
	 *
	 * @var string[]
	 */
	const SMALL_WORDS = array( 'of', 'in', 'on', 'at', 'to', 'by', 'for', 'and', 'or', 'with', 'from', 'the', 'an', 'am', 'pm', 'de', 'la', 'le', 'el', 'und', 'der', 'die', 'das', 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'sept', 'oct', 'nov', 'dec', 'зображення', 'изображение', 'фото', 'foto', 'obraz', 'bild', 'imagen', 'immagine', 'imagem', 'gambar', 'image', 'صورة', 'תמונה', 'चित्र', '图像', '图片', '画像', '이미지' );

	/**
	 * How phones and computers name a picture of the screen, in the languages of this plugin.
	 *
	 * @var string[]
	 */
	const SCREENSHOTS = array( 'screenshot', 'screen shot', 'screen recording', 'знімок екрана', 'скріншот', 'снимок экрана', 'скриншот', 'zrzut ekranu', 'bildschirmfoto', 'captura de pantalla', 'captura de ecr', 'captura de tela', 'capture d’écran', "capture d'écran", 'capture d écran', 'schermata', 'tangkapan layar', 'スクリーンショット', '스크린샷', '屏幕截图', '屏幕快照', '截屏', 'स्क्रीनशॉट', 'צילום מסך', 'لقطة شاشة', 'لقطة الشاشة' );

	/**
	 * The one instance.
	 *
	 * @var Ajax|null
	 */
	private static $instance = null;

	/**
	 * Get the instance, creating and booting it on first call.
	 *
	 * @return Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}

		return self::$instance;
	}

	/**
	 * Register the AJAX action and, if enabled, the upload hook.
	 *
	 * @return void
	 */
	private function hooks() {
		add_action( 'wp_ajax_nsat_generate', array( $this, 'generate' ) );
		Names::hooks();

		// Another writer may add an alt text row a moment after ours; see write_if_empty().
		add_action( 'added_post_meta', array( __CLASS__, 'on_alt_row_added' ), 10, 4 );

		if ( get_option( 'nsat_auto_apply', 0 ) ) {
			add_action( 'add_attachment', array( $this, 'maybe_apply_on_upload' ) );
			add_action( 'wp_after_insert_post', array( $this, 'apply_with_article' ), 20, 2 );
		}
	}

	/**
	 * Generate alt text for an attachment.
	 *
	 * @return void Sends a JSON response and exits.
	 */
	public function generate() {
		check_ajax_referer( 'nsat_ajax', 'nonce' );

		if ( ! get_option( 'nsat_enabled', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'This button is switched off in the settings of the plugin Alt Text.', 'newsagent-alt-text' ) ) );
		}

		$attach_id = isset( $_POST['attach_id'] ) ? absint( wp_unslash( $_POST['attach_id'] ) ) : 0;
		if ( ! $attach_id || 'attachment' !== get_post_type( $attach_id ) || ! wp_attachment_is_image( $attach_id ) ) {
			wp_send_json_error( array( 'message' => __( 'There is no such picture on the site.', 'newsagent-alt-text' ) ) );
		}

		if ( ! current_user_can( 'edit_post', $attach_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ) ) );
		}

		$existing = trim( (string) get_post_meta( $attach_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $existing ) {
			wp_send_json_error(
				array(
					'message' => __( 'This picture already has a description. The plugin does not change it.', 'newsagent-alt-text' ),
					'advice'  => true, // Nothing went wrong: no «Write to the developer» under it.
				)
			);
		}

		$alt = self::build_alt( $attach_id );
		if ( '' === $alt ) {
			wp_send_json_error(
				array(
					'message' => self::no_name_message( self::why( $attach_id ), $attach_id ),
					'advice'  => true,
				)
			);
		}

		// Only a proposal: it goes into the field, the user checks it and saves with Update.
		wp_send_json_success( array( 'alt' => $alt ) );
	}

	/**
	 * Why no alt text could be proposed.
	 *
	 * @param string $why Answer of why().
	 * @param int    $id  Picture, for 'table'.
	 * @return string
	 */
	public static function no_name_message( $why = '', $id = 0 ) {
		if ( 'table' === $why ) {
			/* translators: %s: letters or signs, for example «ř ☕» */
			return sprintf( __( 'The name of the picture has letters this site cannot keep: %s. Write the description yourself, without these letters.', 'newsagent-alt-text' ), Words::listed( (array) Words::lost( self::proposal( $id ) ) ) );
		}
		if ( 'letters' === $why ) {
			return __( 'The name of the picture is written in other letters than your site, so it tells your readers nothing. Write the description yourself: one short sentence about what is in the picture.', 'newsagent-alt-text' );
		}
		if ( 'same' === $why ) {
			return __( 'Several pictures on your site have the same name, only the number may differ. It does not say what is in this very picture. Write the description yourself: one short sentence about what is in the picture.', 'newsagent-alt-text' );
		}
		return __( 'The name of the picture does not say what is in it. Write the description yourself: one short sentence about what is in the picture.', 'newsagent-alt-text' );
	}

	/**
	 * Fill in alt text for a freshly uploaded image.
	 *
	 * Only when the user turned auto-apply on, and only for images that have no
	 * alt text yet: an existing description is never overwritten. An image uploaded into an article that is being
	 * written waits until the article goes out: its headline may stand only on the screen of the writer so far, or
	 * change before that, and a headline is not a description of the image.
	 *
	 * @param int $attachment_id New attachment.
	 * @return void
	 */
	public function maybe_apply_on_upload( $attachment_id ) {
		$mime = get_post_mime_type( $attachment_id );
		if ( ! is_string( $mime ) || 0 !== strpos( $mime, 'image/' ) ) {
			return;
		}

		$existing = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		if ( '' !== trim( (string) $existing ) ) {
			return;
		}

		if ( self::is_being_written( (int) wp_get_post_parent_id( $attachment_id ) ) ) {
			update_post_meta( $attachment_id, self::WAIT, '1' ); // refused: the image waits in the list, nothing is lost
			return;
		}
		$this->apply_new( $attachment_id );
	}

	/**
	 * Is somebody still at work on this article, so that its headline is not known for certain?
	 *
	 * Yes until it is published or scheduled, and later while it is open in an editor. The name of a shop product is
	 * no headline (see is_headline()), so products do not count.
	 *
	 * @param int $post_id Article, 0 for none.
	 * @return bool
	 */
	private static function is_being_written( $post_id ) {
		if ( ! $post_id || ! get_post( $post_id ) || 'product' === get_post_type( $post_id ) ) {
			return false;
		}
		if ( ! in_array( get_post_field( 'post_status', $post_id ), array( 'publish', 'private', 'future' ), true ) ) {
			return true;
		}
		/** This filter is documented in wp-admin/includes/post.php */
		$window = (int) apply_filters( 'wp_check_post_lock_window', 150 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
		return (int) strtok( (string) get_post_meta( $post_id, '_edit_lock', true ), ':' ) > time() - $window;
	}

	/**
	 * An article goes out or is updated: now its headline is known, and the images uploaded into it are looked at.
	 *
	 * What a person did with such an image meanwhile stands: a description of any kind, also one taken away again.
	 *
	 * @param int      $post_id Article.
	 * @param \WP_Post $post    The same.
	 * @return void
	 */
	public function apply_with_article( $post_id, $post ) {
		if ( ! in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) || in_array( $post->post_type, array( 'attachment', 'revision' ), true ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_parent'    => $post_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => self::WAIT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only the images of one article.
			)
		);
		foreach ( $ids as $id ) {
			if ( ! delete_post_meta( $id, self::WAIT ) ) {
				continue; // another request of the same moment has taken it, or the database refused
			}
			wp_cache_delete( $id, 'post_meta' );
			if ( ! metadata_exists( 'post', $id, self::ALT_KEY ) && ! metadata_exists( 'post', $id, History::MADE ) && ! metadata_exists( 'post', $id, History::GONE ) ) {
				$this->apply_new( $id );
			}
		}
	}

	/**
	 * Describe one new image from its name, if the name is of use without a person.
	 *
	 * @param int $attachment_id Attachment.
	 * @return void
	 */
	private function apply_new( $attachment_id ) {
		if ( Names::counted( $attachment_id ) ) {
			return; // The first of a series: whether the number is only a counter is not known before the others are here. It waits in the list.
		}
		$alt = self::build_alt( $attachment_id );
		if ( self::is_headline( $attachment_id, $alt ) ) {
			return; // Nobody is here to say that the headline of the article also describes the image.
		}
		// Whose words these are is kept first: else the list would call them a person's.
		if ( '' === $alt || ! History::keep( History::MADE, $attachment_id, $alt ) || ! self::write_if_empty( $attachment_id, $alt ) ) {
			return;
		}

		History::log( 'upload', $attachment_id, array( 'alt' => $alt ) );

		/**
		 * Fires after alt text has been written to an attachment.
		 *
		 * @param int    $attachment_id Attachment the text was written to.
		 * @param string $alt           The text written.
		 */
		do_action( 'nsat_after_apply', $attachment_id, $alt );
	}

	/**
	 * Write a text of this plugin only if the field is still empty at the moment of writing. For the words of a person: write_person().
	 *
	 * A person may save alt text in another tab between our check and our write.
	 * The empty-row case is one conditional UPDATE, so a text that appeared in
	 * the meantime is never matched. WordPress cannot add a missing row
	 * atomically (its "unique" add is a count followed by an insert, and the
	 * table has no unique key), so the no-row case is guarded on both sides:
	 * right after our insert we look at ALL alt rows of the image and take our
	 * own row back if someone else has one (the person's text wins), and when
	 * the person's row arrives after ours, on_alt_row_added() takes ours back.
	 * Only a row this plugin inserted itself is ever removed.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $alt           Text to write.
	 * @return bool True only when this call wrote the text and it is still the only alt row.
	 */
	public static function write_if_empty( $attachment_id, $alt ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );
		$key           = self::ALT_KEY;
		if ( ! Words::keeps( $alt ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One conditional UPDATE is the only way to write "only if still empty"; the cache is cleared right below.
		$rows = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key = %s AND TRIM(meta_value) = ''", $alt, $attachment_id, $key ) );
		if ( $rows ) {
			wp_cache_delete( $attachment_id, 'post_meta' );
			clean_post_cache( $attachment_id );
			return true;
		}

		$mid = self::add( $attachment_id, $alt );
		if ( ! $mid ) {
			return false;
		}

		// Remember our row first, so a person's row that arrives later can find it.
		set_transient( self::OWN_PREFIX . $attachment_id, $mid, 2 * MINUTE_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must see the rows of this very moment.
		$other = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND meta_id <> %d", $attachment_id, $key, $mid ) );
		foreach ( (array) $other as $row ) {
			// The very same text: this plugin at work in another window. Of two such rows the older one stays, so they never both go.
			if ( (string) $row->meta_value !== (string) $alt || (int) $row->meta_id < $mid ) {
				self::drop_row( $mid, $attachment_id, $alt );
				delete_transient( self::OWN_PREFIX . $attachment_id );
				return false;
			}
		}

		return true;
	}

	/**
	 * Write the words of a person into a field that was empty when he saw it. His words win over a description this plugin made
	 * from the name, whichever of the two is quicker; the words of another person stay, and he is told.
	 *
	 * Without a row in the database the two can cross each other (see write_if_empty()). Then the row of the plugin goes, never his:
	 * the plugin steps back by itself when it sees his row, and here its row is taken away if it was first. Only when a text that is
	 * not the plugin's stands there and stays, his own row is taken back, and the caller tells him so.
	 *
	 * @param int    $id   Attachment.
	 * @param string $text His words.
	 * @return string What stands there now.
	 */
	public static function write_person( $id, $text ) {
		global $wpdb;
		$id = absint( $id );
		if ( '' === trim( $text ) || ! Words::keeps( $text ) ) {
			return Words::now( $id );
		}
		for ( $try = 0; $try < 3; $try++ ) {
			$now = Words::now( $id );
			if ( self::is_from_name( $id, $now ) && $now !== $text ) {
				if ( Words::replace( $id, $now, $text ) === $text ) {
					delete_transient( self::OWN_PREFIX . $id ); // the row is his now
					History::forget( $id, $now );
				}
				return Words::now( $id );
			}
			if ( '' !== trim( $now ) ) {
				return $now;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- As in write_if_empty(): one statement, "only if still empty".
			$rows = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key = %s AND TRIM(meta_value) = ''", $text, $id, self::ALT_KEY ) );
			if ( $rows ) {
				clean_post_cache( $id );
				return Words::now( $id );
			}
			$mid = self::add( $id, $text );
			if ( $mid ) {
				self::settle( $id, $mid, $text );
			}
			$now = Words::now( $id );
			if ( $now === $text ) {
				return $now;
			}
		}
		return $now;
	}

	/**
	 * The words of a person have a row of their own: is it the only one?
	 *
	 * @param int    $id   Attachment.
	 * @param int    $mid  His row.
	 * @param string $text His words.
	 * @return void
	 */
	private static function settle( $id, $mid, $text ) {
		global $wpdb;
		$own = (int) get_transient( self::OWN_PREFIX . $id ); // a row this plugin has just added in another request
		set_transient( self::OWN_PREFIX . $id, 'p' . $mid, 2 * MINUTE_IN_SECONDS );
		for ( $look = 0; $look < 10; $look++ ) {
			$else = false;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must see the rows of this very moment.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND meta_id <> %d ORDER BY meta_id", $id, self::ALT_KEY, $mid ) );
			foreach ( (array) $rows as $row ) {
				$there = (string) $row->meta_value;
				if ( $there === $text ) { // the same words twice: the older row stays
					if ( (int) $row->meta_id < $mid ) {
						self::drop_row( $mid, $id, $text );
						return;
					}
				} elseif ( '' === trim( $there ) || (int) $row->meta_id === $own || self::is_from_name( $id, $there ) ) {
					self::drop_row( (int) $row->meta_id, $id, $there );
					History::forget( $id, $there );
				} else {
					$else = true;
				}
			}
			if ( ! $else ) {
				return;
			}
			usleep( 100000 ); // another row that is not his: if it is of a plugin or of a slower window, it goes by itself in a moment
		}
		self::drop_row( $mid, $id, $text ); // it stays: somebody else has described the picture
	}

	/**
	 * Is this the description this plugin made from the name of the picture?
	 *
	 * @param int    $id   Attachment.
	 * @param string $text Description that stands there.
	 * @return bool
	 */
	public static function is_from_name( $id, $text ) {
		return '' !== trim( $text ) && History::one( History::MADE, $id ) === $text;
	}

	/**
	 * Add a row for the alt text, unless there is one.
	 *
	 * @param int    $id   Attachment.
	 * @param string $text Text.
	 * @return int Its id, 0 when there is a row already or the database refused.
	 */
	private static function add( $id, $text ) {
		self::$adding = true;
		$mid          = add_post_meta( $id, self::ALT_KEY, wp_slash( $text ), true ); // WordPress takes one layer of backslashes off
		self::$adding = false;
		return (int) $mid;
	}

	/**
	 * Take one row away, only while it still holds these words: a person may have put his own into it meanwhile.
	 *
	 * @param int    $mid  Row.
	 * @param int    $id   Attachment.
	 * @param string $text Words.
	 * @return void
	 */
	private static function drop_row( $mid, $id, $text ) {
		global $wpdb;
		list( $same, $values ) = Words::same( array( $text ) );
		// phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter -- One statement, so a text put there at the same moment is not removed; the piece from same() holds only placeholders; the cache is cleared right below.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_id = %d AND {$same}", array_merge( array( $mid ), $values ) ) );
		wp_cache_delete( $id, 'post_meta' );
		clean_post_cache( $id );
	}

	/**
	 * A row for the alt text was added by someone: if ours is still there, take ours back.
	 *
	 * This is the other order of the same collision: the person's save started
	 * before ours, our write finished first, and then the person's insert made a
	 * second row (which would hide the person's text behind ours). Only the row
	 * this plugin remembered is removed, and its entry is taken out of
	 * the list of actions so the counter stays true. Rows this plugin adds itself
	 * never come here: write_if_empty() and write_person() look around themselves.
	 *
	 * @param int    $meta_id    Id of the row just added.
	 * @param int    $object_id  Post id.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Value added.
	 * @return void
	 */
	public static function on_alt_row_added( $meta_id, $object_id, $meta_key, $meta_value ) {
		if ( self::ALT_KEY !== $meta_key || self::$adding ) {
			return;
		}

		$own = (int) ltrim( (string) get_transient( self::OWN_PREFIX . $object_id ), 'p' );
		if ( ! $own || $own === (int) $meta_id ) {
			return;
		}

		$row = get_metadata_by_mid( 'post', $own );
		if ( ! $row || self::ALT_KEY !== $row->meta_key || (int) $row->post_id !== (int) $object_id ) {
			delete_transient( self::OWN_PREFIX . $object_id );
			return;
		}
		if ( (string) $row->meta_value === (string) $meta_value ) {
			return; // the same text from another window of this plugin: write_if_empty() leaves one of the two
		}

		self::drop_row( $own, (int) $object_id, (string) $row->meta_value );
		delete_transient( self::OWN_PREFIX . $object_id );
		History::forget( $object_id, (string) $row->meta_value );
	}

	/**
	 * The title in plain letters, as it is stored: on its way to a page WordPress turns «1024x768» into «1024×768» and an apostrophe
	 * into a code like «&#8217;».
	 *
	 * @param int $attach_id Attachment id.
	 * @return string
	 */
	private static function title( $attach_id ) {
		return html_entity_decode( (string) get_post_field( 'post_title', $attach_id, 'raw' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Build alt text from the attachment title.
	 *
	 * WordPress usually fills the attachment title from the file name, so a file called
	 * red-bicycle_02.jpg arrives as "red-bicycle_02". Separators have to become
	 * spaces - "Red-bicycle_02" is not a description a screen reader can read
	 * out, and that is the whole point of the field.
	 *
	 * @param int $attach_id Attachment id.
	 * @return string Alt text, or an empty string when nothing usable is left.
	 */
	public static function build_alt( $attach_id ) {
		$alt = self::proposal( $attach_id );
		return '' !== $alt && Words::keeps( $alt ) ? $alt : ''; // a name with letters the site cannot keep is not offered: why() says so
	}

	/**
	 * What the name of the picture says, whether the site can keep it or not.
	 *
	 * @param int $attach_id Attachment id.
	 * @return string
	 */
	public static function proposal( $attach_id ) {
		$title = self::clean( Words::plain( self::title( $attach_id ) ) );
		if ( '' === $title || ! Names::readable( $title ) || Names::repeated( $attach_id ) ) {
			return '';
		}

		/*
		 * Sentence case, not Title Case: alt text is read aloud as a phrase,
		 * and "Red Bicycle Against A Wall" is not how a phrase sounds.
		 * ucfirst() is byte-based, so use the multibyte path when it exists -
		 * otherwise a Cyrillic or Greek first letter comes back unchanged.
		 */
		if ( preg_match( '/^\p{Ll}+\p{Lu}/u', $title ) ) {
			$title = (string) $title; // «iPhone», «eBay»: such a name begins with a small letter.
		} elseif ( function_exists( 'mb_strtoupper' ) && function_exists( 'mb_substr' ) ) {
			$title = mb_strtoupper( mb_substr( $title, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $title, 1, null, 'UTF-8' );
		} else {
			$title = ucfirst( $title );
		}

		/**
		 * Filters the alt text before it is saved.
		 *
		 * Lets a site developer change the proposed text before it is used.
		 *
		 * @param string $title     Alt text built from the image title.
		 * @param int    $attach_id Attachment id.
		 */
		$title = apply_filters( 'nsat_alt_text', $title, $attach_id );

		return Words::plain( $title );
	}

	/**
	 * Why there is no proposal for a picture: its name says nothing, is in other letters than the site, or stands on several pictures.
	 *
	 * @param int $attach_id Attachment id.
	 * @return string nothing | letters | same | table
	 */
	public static function why( $attach_id ) {
		$alt = self::proposal( $attach_id );
		if ( '' !== $alt && ! Words::keeps( $alt ) ) {
			return 'table';
		}
		$title = self::clean( self::title( $attach_id ) );
		if ( '' === $title ) {
			return 'nothing';
		}
		return Names::readable( $title ) ? ( Names::repeated( $attach_id ) ? 'same' : 'nothing' ) : 'letters';
	}

	/**
	 * A title without what programs put into it.
	 *
	 * @param string $title Title in plain letters.
	 * @return string '' when nothing usable is left.
	 */
	public static function clean( $title ) {
		// «fresh%20bread»: a file saved from a page of the internet. «50% off» stays.
		$title = str_replace( '%20', ' ', $title );
		if ( preg_match( '/^\S*%[0-9a-f]{2}\S*$/i', $title ) && ! preg_match( '/%(?![0-9a-f]{2})/i', $title ) ) {
			$open  = rawurldecode( $title );
			$title = '' !== wp_check_invalid_utf8( $open ) ? $open : $title;
		}

		// Drop a trailing extension if the title still carries one.
		$title = preg_replace( '/\.(jpe?g|png|gif|webp|avif|bmp|svg)$/i', '', $title );

		// «cat_600x400@2x»: the mark of a picture for sharp screens.
		$title = preg_replace( '/@[1-4]x(?![\p{L}\p{N}])/iu', '', $title );

		// Separators to spaces, then collapse repeats.
		$title = preg_replace( '/[\s_\-–—]+(copy|копія|копия|kopia|kopie|copia|cópia|copie|salinan|副本|コピー|사본|نسخة|עותק|प्रतिलिपि)(\s*\(?\d+\)?)?\s*$/iu', '', $title ); // «sunset — копія (2)»: so computers name a second file
		$title = str_replace( array( '-', '_', '.' ), ' ', $title );
		$title = preg_replace( '/\s+/u', ' ', $title );
		$title = trim( $title );

		// Size and copy markers carry no meaning: "sunset-1024x768-scaled" is a sunset.
		$title = preg_replace( '/\b(\d{2,5}[x×х]\d{2,5}|scaled) \d{1,2}(?=$| (?:scaled|edited|e\d{10,13})\b)/iu', '$1', $title ); // «white-dog-1024x768-1-scaled»: the number WordPress gives a second file of this name
		$title = preg_replace( '/\b(\d+[x×х]\d+|scaled|copy|final|edited|e\d{10,13})\b/iu', ' ', $title );
		$title = trim( preg_replace( '/\s+/u', ' ', $title ) );

		return self::without_file_names( $title );
	}

	/**
	 * Whether a proposal is only the headline of the article the image belongs to.
	 *
	 * A headline says what the article is about, not what the image shows. "Its article" is the one the image was
	 * uploaded to and every one that uses it as the featured image. The name of a shop product does name what the
	 * image shows, so products are left out.
	 *
	 * @param int    $attach_id Attachment id.
	 * @param string $proposal  Text made by build_alt().
	 * @return bool
	 */
	public static function is_headline( $attach_id, $proposal ) {
		if ( '' === self::bare( $proposal ) ) {
			return false;
		}
		// The title as it stands too: build_alt() may have taken words like "final" out of it.
		$mine = array_filter( array( self::bare( $proposal ), self::bare( self::title( $attach_id ) ) ) );
		$posts = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin list of 20 images.
				'meta_value'     => (string) absint( $attach_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Admin list of 20 images.
			)
		);
		$posts[] = (int) wp_get_post_parent_id( $attach_id );
		foreach ( array_filter( $posts ) as $post_id ) {
			if ( 'product' === get_post_type( $post_id ) ) {
				continue;
			}
			$headline = self::bare( (string) get_post_field( 'post_title', $post_id ) );
			$address  = self::bare( rawurldecode( (string) get_post_field( 'post_name', $post_id ) ) );
			foreach ( array( $headline, $address ) as $text ) {
				foreach ( '' === $text ? array() : $mine as $words ) {
					// The same words, perhaps with a counter behind them, or the headline cut short by whoever named the file.
					if ( $text === $words || preg_replace( '/ \d{1,3}$/', '', $words ) === $text
						|| ( strlen( $words ) >= 20 && 0 === strpos( $text, $words ) ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Only the letters and digits of a text, in lower case, one space between words.
	 *
	 * @param string $text Any text.
	 * @return string
	 */
	private static function bare( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		return trim( (string) preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', ' ', $text ) );
	}

	/**
	 * The title without the parts a machine made, or '' when nothing a person would say is left.
	 *
	 * Programs name files "cover-214-sa357-v2", "article-featured-s6zbpqnmrg" or "ChatGPT Image 14 Dec". Codes are cut
	 * out. A title that holds a code or a word programs use for files ("cover", "featured") must have at least two real
	 * words left, one of them of four letters or more; an ordinary title only has to say something.
	 *
	 * @param string $text Title with separators already turned into spaces.
	 * @return string
	 */
	public static function without_file_names( $text ) {
		$low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		foreach ( self::SCREENSHOTS as $name ) {
			if ( 0 === strpos( $low, $name ) ) {
				return '';
			}
		}

		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$keep  = array();
		$codes = 0;
		$files = 0;
		$apps  = 0;
		$real  = 0;
		$long  = 0;
		foreach ( (array) $words as $word ) {
			$bare = preg_replace( '/^[^\p{L}\p{N}]+|[^\p{L}\p{M}\p{N}]+$/u', '', $word );
			$low  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $bare, 'UTF-8' ) : strtolower( $bare );
			if ( self::is_code( $bare ) ) {
				++$codes;
				continue;
			}
			if ( in_array( $low, self::APPS, true ) ) {
				++$apps;
				continue;
			}
			$keep[] = $word;
			if ( in_array( $low, self::FILE_WORDS, true ) ) {
				++$files;
			} elseif ( ! in_array( $low, self::SMALL_WORDS, true ) && self::is_meaningful( $bare ) ) {
				++$real;
				// Chinese and Japanese write a whole phrase without spaces: such a phrase is more than one word.
				if ( preg_match( '/[\p{Han}\p{Hiragana}\p{Katakana}]{3,}/u', $bare ) ) {
					++$real;
				}
				if ( preg_match( '/\p{L}[\p{L}\p{M}]{3,}|[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]{2,}/u', $bare ) ) {
					++$long;
				}
			}
		}

		if ( 0 === $codes + $files + $apps ) {
			return self::is_meaningful( $text ) ? $text : '';
		}
		if ( $real < 2 || $long < 1 ) {
			return '';
		}
		if ( $codes + $apps > 0 ) {
			// Beside a code or the name of a program, bare numbers are dates, times and counters.
			$keep = array_filter(
				$keep,
				static function ( $word ) {
					return ! preg_match( '/^[\p{N}\p{P}]+$/u', $word );
				}
			);
		}
		$out = implode( ' ', $keep );
		return trim( (string) preg_replace( '/\b(article featured|featured image|generated image|image generated)\b[\s:,]*/iu', '', $out ) );
	}

	/**
	 * Whether one word is a code a machine made: "s6zbpqnmrg", "sa357", "v2", "qxjwvbnk".
	 *
	 * Names people do write stay: "A4", "FH16", "3D", "20th", "100km", "iPhone15".
	 *
	 * @param string $word One word of the title.
	 * @return bool
	 */
	public static function is_code( $word ) {
		if ( ! preg_match( '/^[A-Za-z0-9]+$/', $word ) || ctype_digit( $word ) ) {
			return false;
		}
		$low = strtolower( $word );
		if ( preg_match( '/\d/', $word ) ) {
			if ( in_array( $low, array( 'mp3', 'mp4', 'h2o', 'co2', 'b2b', 'b2c', 'g7', 'g20', '3d', '2d' ), true )
				|| preg_match( '/^[A-Z]{1,4}\d{1,4}$/', $word )
				|| preg_match( '/^\d+(st|nd|rd|th|s|m|km|cm|mm|kg|g|t|l|ml|k|kw|kwh|hp|h|min|x)$/', $low )
				|| preg_match( '/^(img|dsc[nfi]?|pxl|mvimg|wp|cimg|gopr|dji)\d+$/', $low ) ) {
				return false;
			}
			// A real word with a number behind it, "iphone15": only the word is looked at.
			if ( ! preg_match( '/^([a-z]{4,})\d{1,3}$/', $low, $m ) ) {
				return true;
			}
			$low = $m[1];
		}
		$n = strlen( $low );
		if ( $n < 6 || preg_match( '/^[A-Z]+$/', $word ) ) {
			return false;
		}
		// Letters no word of the languages written in Latin letters puts side by side, or hardly a vowel.
		if ( preg_match( '/bq|bx|cx|dx|f[qvxz]|gq|gx|hx|j[jqvxy]|k[qx]|m[qx]|p[qx]|q[b-hj-tv-z]|t[qx]|v[bfqwx]|w[qvx]|x[dgjkrvwz]|yq|z[qx]/', $low )
			|| preg_match_all( '/[aeiouy]/', $low ) < $n / 9
			|| preg_match( '/[bcdfghjklmnpqrstvwxz]{7,}/', $low ) ) {
			return true;
		}
		// Two pairs that are rare in those languages in one word.
		return 2 <= preg_match_all( '/(?=b[dfhkpvwz]|c[bfgmnpvw]|d[bfhpqv]|f[bcdhjmpwy]|g[cjvwyz]|h[dfhjpqvz]|j[fghy]|k[bjmpvwy]|lx|m[dfhjrvwz]|n[xq]|p[bgjmv]|q[ai]|r[xq]|s[xq]|t[bgjv]|u[qj]|v[cdghjklmnpsz]|w[bfjmp]|x[bflmnsuy]|y[hvx]|z[fjv])/', $low );
	}

	/**
	 * Whether a cleaned title says anything about the image.
	 *
	 * Camera and phone names (IMG_2345, DSC0001, PXL_2026..., Screenshot 1), bare
	 * numbers, dates and hashes would give screen-reader users noise, which is
	 * worse than no alt text at all.
	 *
	 * @param string $text Title with separators already turned into spaces.
	 * @return bool
	 */
	public static function is_meaningful( $text ) {
		$noise = array( 'img', 'image', 'images', 'dsc', 'dscn', 'dscf', 'dsci', 'pxl', 'mvimg', 'wp', 'photo', 'photos', 'pic', 'picture', 'screenshot', 'screen', 'shot', 'capture', 'scan', 'untitled', 'file', 'download', 'unnamed', 'whatsapp', 'signal', 'vid', 'gopr', 'dji', 'cimg', 'jpg', 'jpeg', 'png', 'at', 'a', 'an', 'the', 'new' );
		$text  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( $words as $word ) {
			$word = preg_replace( '/^(img|dsc[nfi]?|pxl|mvimg|wp|cimg|gopr|dji)(?=\d)/u', '', $word );
			if ( in_array( $word, $noise, true ) || preg_match( '/^\d+$|^(?=.*\d)[0-9a-f]{6,}$|^[0-9a-f]{8,}$/u', $word ) ) {
				continue;
			}
			if ( preg_match( '/\p{L}[\p{L}\p{M}]/u', $word ) ) { // in Hindi a vowel is a mark on its letter
				return true;
			}
		}
		return false;
	}
}
