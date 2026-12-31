<?php
/**
 * «All descriptions»: every picture that has a description, whoever wrote it, in one list with one search.
 *
 * Whose a description is, is seen from what stands beside the picture: exactly the words this plugin made from the name = the plugin;
 * anything else = a person (or another plugin). A plugin that has this one inside may know more: see the filters nsat_all_rows,
 * nsat_all_by, nsat_all_remove, nsat_all_back and nsat_all_change.
 *
 * @package NewsagentAltText
 */

namespace NSAT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The list and its answers.
 */
class All {

	/** Beside a picture: the removed description was a person's, so it comes back as a person's. */
	const PERSON = '_nsat_gone_person';

	/** Beside a picture: who wrote its description here in the plugin, and a short mark of the words. */
	const HAND = '_nsat_hand';

	/** Hook in. */
	public static function boot() {
		add_action( 'wp_ajax_nsat_all', array( __CLASS__, 'ajax' ) );
	}

	/* ------------------------------------------------------------ whose is what */

	/**
	 * Remember that this person wrote these words here.
	 *
	 * @param int    $id   Picture.
	 * @param string $text Description.
	 * @return void
	 */
	public static function signed( $id, $text ) {
		update_post_meta( $id, self::HAND, get_current_user_id() . '|' . md5( trim( $text ) ) );
	}

	/**
	 * Everything the list holds, newest pictures first.
	 *
	 * @return array Picture id => text, file, by (mine | names), hand (user id, 0 = not known), gone (removed, can be brought back).
	 */
	private static function rows() {
		global $wpdb;
		History::made(); // after an update from an old version its records are taken apart first
		$mine = current_user_can( 'edit_others_posts' ) ? '' : $wpdb->prepare( ' AND p.post_author = %d', get_current_user_id() );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $mine is prepared above; one admin list, it must show this very moment.
		$found = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, a.meta_value AS alt, m.meta_value AS made, g.meta_value AS gone, h.meta_value AS hand, i.meta_value AS origin, f.meta_value AS file
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = %s AND TRIM(a.meta_value) <> ''
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
				LEFT JOIN {$wpdb->postmeta} g ON g.post_id = p.ID AND g.meta_key = %s AND g.meta_value <> ''
				LEFT JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = %s
				LEFT JOIN {$wpdb->postmeta} i ON i.post_id = p.ID AND i.meta_key = %s
				LEFT JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_wp_attached_file'
				WHERE p.post_type = 'attachment' AND p.post_status <> 'trash' AND p.post_mime_type LIKE %s{$mine}
				ORDER BY p.ID DESC",
				Ajax::ALT_KEY,
				History::MADE,
				History::GONE,
				self::HAND,
				Words::FROM,
				'image/%'
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$out = array();
		foreach ( (array) $found as $r ) {
			if ( isset( $out[ (int) $r->ID ] ) ) {
				continue; // two rows of one record: the first one is what WordPress shows
			}
			$text = (string) $r->alt;
			$gone = '' === $text;
			$hand = explode( '|', (string) $r->hand );
			$text = $gone ? (string) $r->gone : $text;
			$ai   = ! $gone && 'ai|' . Words::mark( $text ) === (string) $r->origin;

			$out[ (int) $r->ID ] = array(
				'text' => $text,
				'file' => wp_basename( (string) $r->file ),
				'by'   => ! $gone && $text === (string) $r->made ? 'names' : ( $ai ? 'ai' : 'mine' ),
				'hand' => ! $gone && isset( $hand[1] ) && md5( trim( $text ) ) === $hand[1] ? (int) $hand[0] : 0,
				'who'  => $ai ? __( 'the AI', 'newsagent-alt-text' ) : '',
				'gone' => $gone,
			);
		}
		/**
		 * Filters the descriptions the list holds. A plugin that writes descriptions of its own names them here (by, who) and adds its removed
		 * ones (gone, text). A picture without a text is not shown.
		 *
		 * @param array[] $out Picture id => text, file, by, hand, who, gone.
		 */
		$out = (array) apply_filters( 'nsat_all_rows', $out );
		return array_filter(
			$out,
			static function ( $r ) {
				return '' !== trim( $r['text'] );
			}
		);
	}

	/**
	 * What can be chosen above the list.
	 *
	 * @return array[] [ code, words ]
	 */
	private static function kinds() {
		/**
		 * Filters whose descriptions can be chosen.
		 *
		 * @param array[] $by [ code, words ]; «all» stands first and «gone» last.
		 */
		return (array) apply_filters(
			'nsat_all_by',
			array(
				array( 'all', __( 'All', 'newsagent-alt-text' ) ),
				array( 'mine', __( 'Yours', 'newsagent-alt-text' ) ),
				array( 'names', __( 'From names', 'newsagent-alt-text' ) ),
				array( 'ai', __( 'By the AI', 'newsagent-alt-text' ) ), // seen only when there are such descriptions
				array( 'gone', __( 'Removed', 'newsagent-alt-text' ) ),
			)
		);
	}

	/**
	 * How many descriptions stand on the pictures now.
	 *
	 * @return int
	 */
	public static function count() {
		return self::counts( self::rows() )['all'];
	}

	/** How many of each kind. */
	private static function counts( array $rows ) {
		$n = array_fill_keys( array_column( self::kinds(), 0 ), 0 );
		foreach ( $rows as $r ) {
			if ( $r['gone'] ) {
				++$n['gone'];
				continue;
			}
			++$n['all'];
			$n[ $r['by'] ] = ( $n[ $r['by'] ] ?? 0 ) + 1;
		}
		return $n;
	}

	/** Who wrote it, in words. */
	private static function who( array $r ) {
		if ( '' !== $r['who'] ) {
			return $r['who'];
		}
		if ( 'names' === $r['by'] ) {
			return __( 'the plugin, from the name of the picture', 'newsagent-alt-text' );
		}
		if ( $r['hand'] ) {
			$user = get_userdata( $r['hand'] );
			/* translators: %s: name of a person */
			return get_current_user_id() === $r['hand'] ? __( 'you', 'newsagent-alt-text' ) : ( $user ? sprintf( __( 'a person: %s', 'newsagent-alt-text' ), $user->display_name ) : __( 'a person', 'newsagent-alt-text' ) );
		}
		return __( 'a person or another plugin', 'newsagent-alt-text' );
	}

	/* ------------------------------------------------------------ the screen */

	/**
	 * The way to this list from the other parts of the plugin.
	 *
	 * @param string $by  Whose descriptions to show there first; '' = all.
	 * @param string $max How many, for the words; -1 = counted here.
	 * @return void
	 */
	public static function way( $by = '', $max = -1 ) {
		$n = $max < 0 ? self::count() : $max;
		/* translators: %s: number of descriptions */
		nsat_go( array( array( self::url( $by ), sprintf( __( 'All descriptions (%s)', 'newsagent-alt-text' ), number_format_i18n( $n ) ) . ' →' ) ) );
	}

	/** Its address. */
	public static function url( $by = '' ) {
		$url = Admin::url( 'all' );
		return '' === $by ? $url : add_query_arg( 'by', $by, $url );
	}

	/** Script of this screen. */
	public static function assets() {
		nsat_field_assets( NSAT_URL . 'assets/field/' );
		wp_enqueue_script( 'nsat-answer', NSAT_URL . 'assets/js/answer.js', array(), NSAT_VERSION, true );
		nsat_picks_assets( NSAT_URL . 'assets/picks/' );
		wp_enqueue_script( 'nsat-change', NSAT_URL . 'assets/js/change.js', array( 'nsat-answer', 'nsat-picks', 'nsat-field' ), NSAT_VERSION, true );
		wp_enqueue_script( 'nsat-all', NSAT_URL . 'assets/js/all.js', array( 'nsat-change', 'nsat-stay' ), NSAT_VERSION, true );
		wp_localize_script(
			'nsat-all',
			'nsatAll',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( Library::NONCE ),
				'by'    => isset( $_GET['by'] ) ? sanitize_key( wp_unslash( $_GET['by'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which filter is open first.
				't'     => array(
					'ask'     => __( 'What is in the picture?', 'newsagent-alt-text' ),
					'save'    => __( 'Save the description', 'newsagent-alt-text' ),
					'cancel'  => __( 'Close without saving', 'newsagent-alt-text' ),
					'right'   => __( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ),
					'empty'   => __( 'The field is empty. Write what is in the picture.', 'newsagent-alt-text' ),
					'busy'    => __( 'The plugin is working…', 'newsagent-alt-text' ),
					'changed' => __( 'While you were writing, somebody else changed this description. You see the other text above the field, and your text is still in the field. If you press “Save the description”, your text replaces the other one.', 'newsagent-alt-text' ),
					'nosave'  => __( 'Your site could not save the description. Your text is still in the field: press “Save the description” again.', 'newsagent-alt-text' ),
				) + Library::said_words(),
			)
		);
	}

	/**
	 * The screen itself, without the heading.
	 *
	 * @return void
	 */
	public static function body() {
		echo '<div class="nsat-look">';
		Library::field();
		echo '<section class="is-first" id="nsat-every"><h2>' . esc_html__( 'All descriptions of your pictures:', 'newsagent-alt-text' ) . ' <span id="nsat-every-count">' . esc_html( number_format_i18n( self::count() ) ) . '</span></h2>';
		echo '<p>' . esc_html__( 'Here is every picture that has a description, whoever wrote it. Beside each one you see who. You can find a description, change it, remove it and bring it back.', 'newsagent-alt-text' ) . '</p>';
		$rows = self::counts( self::rows() );
		echo '<p class="nsat-quiet" id="nsat-every-how"' . ( $rows['mine'] > 0 && $rows['all'] > $rows['mine'] ? '' : ' hidden' ) . '>' . esc_html__( 'The button that ticks all does not tick descriptions a person wrote. To remove such a description, tick it yourself or open “Yours”.', 'newsagent-alt-text' ) . '</p>';
		nsat_picks(
			array(
				'id'     => 'nsat-every-list',
				'action' => 'nsat_all',
				'nonce'  => wp_create_nonce( Library::NONCE ),
				'by'     => self::kinds(),
				'words'  => Library::made_words(),
			),
			array( __CLASS__, 'plain' )
		);
		echo '</section></div>';
	}

	/**
	 * The same list for a browser without scripts: to read; one is changed on WordPress's own page of the picture.
	 *
	 * @return void
	 */
	public static function plain() {
		echo '<ul class="nsat-pick">';
		foreach ( array_slice( self::rows(), 0, 200, true ) as $id => $r ) {
			$edit = $r['gone'] ? '' : (string) get_edit_post_link( $id );
			echo $r['gone'] ? '' : '<li><label><span dir="auto">' . esc_html( $r['text'] ) . '</span> <small>' . esc_html( self::who( $r ) ) . '</small>' . ( $edit ? ' <a href="' . esc_url( $edit ) . '">' . esc_html__( 'Change', 'newsagent-alt-text' ) . '</a>' : '' ) . '</label></li>';
		}
		echo '</ul>';
	}

	/* ------------------------------------------------------------ the answers */

	/**
	 * One row for the script.
	 *
	 * @param int   $id    Picture.
	 * @param array $r     See rows().
	 * @return array
	 */
	private static function row( $id, array $r ) {
		$in    = Library::article( $id );
		$facts = array(
			array( __( 'Description', 'newsagent-alt-text' ), $r['text'] ),
			array( __( 'Who wrote it', 'newsagent-alt-text' ), self::who( $r ) ),
			array( __( 'Picture', 'newsagent-alt-text' ), $r['file'] ),
		);
		if ( $in ) {
			$facts[] = array( __( 'Where it stands', 'newsagent-alt-text' ), $in['title'], $in['url'] );
		}
		return array(
			'id'    => (int) $id,
			'words' => $r['text'],
			'mark'  => Words::mark( $r['text'] ),
			'by'    => $r['gone'] ? 'gone' : $r['by'],
			'spare' => ! $r['gone'] && 'mine' === $r['by'], // «Tick all» of everything leaves it alone
			'facts' => $facts,
			'pic'   => (string) wp_get_attachment_image_url( $id, 'thumbnail' ),
			/* translators: %s: file name of a picture */
			'told'  => sprintf( __( 'The picture “%s” has no description now.', 'newsagent-alt-text' ), $r['file'] ),
		) + ( $r['gone'] ? array( 'gone' => true ) : array() );
	}

	/**
	 * The answers for the list with ticks.
	 *
	 * @return void
	 */
	public static function ajax() {
		check_ajax_referer( Library::NONCE, 'nonce' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'why' => 'right' ), 403 );
		}
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( 'remove' === $op ) {
			wp_send_json_success( self::remove( nsat_picks_ids() ) );
		}
		if ( 'back' === $op ) {
			wp_send_json_success( self::back( nsat_picks_ids() ) );
		}
		if ( 'change' === $op ) {
			self::change();
		}
		$by    = isset( $_POST['by'] ) ? sanitize_key( wp_unslash( $_POST['by'] ) ) : 'all';
		$q     = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$from  = isset( $_POST['from'] ) ? absint( wp_unslash( $_POST['from'] ) ) : 0;
		$size  = isset( $_POST['size'] ) ? min( 200, absint( wp_unslash( $_POST['size'] ) ) ) : 0;
		$all   = self::rows();
		$here  = array_filter(
			$all,
			static function ( $r ) use ( $by, $q ) {
				$in = 'gone' === $by ? $r['gone'] : ( ! $r['gone'] && ( 'all' === $by || $by === $r['by'] ) );
				return $in && ( '' === $q || Library::has( $q, $r['text'] . ' ' . $r['file'] ) );
			}
		);
		// «Tick all» of everything does not tick what a person wrote; the same number stands on the button.
		$take = 'all' === $by ? array_filter( $here, static fn( $r ) => 'mine' !== $r['by'] ) : $here;
		if ( 'ids' === $op ) {
			wp_send_json_success(
				array(
					'ids'   => array_keys( $take ),
					'marks' => array_map( static fn( $r ) => Words::mark( $r['text'] ), array_values( $take ) ),
					'left'  => count( $here ) - count( $take ),
				)
			);
		}
		$rows = array();
		foreach ( array_slice( $here, $from, $size, true ) as $id => $r ) {
			$rows[] = self::row( $id, $r );
		}
		wp_send_json_success(
			array(
				'rows'   => $rows,
				'total'  => count( $here ),
				'can'    => count( $take ),
				'counts' => self::counts( $all ),
			)
		);
	}

	/**
	 * Only pictures this person may change; the others are named with their reason.
	 *
	 * @param int[]   $ids  Pictures.
	 * @param array[] $kept Out: [ id, told ].
	 * @return int[]
	 */
	private static function own( array $ids, array &$kept ) {
		$out = array();
		foreach ( $ids as $id ) {
			$there = 'attachment' === get_post_type( $id );
			if ( $there && current_user_can( 'edit_post', $id ) ) {
				$out[] = $id;
				continue;
			}
			$kept[] = array(
				'id'   => $id,
				'told' => $there ? __( 'You are not allowed to do this. Ask the person who runs the site.', 'newsagent-alt-text' ) : __( 'There is no such picture on the site.', 'newsagent-alt-text' ),
			);
		}
		return $out;
	}

	/** Left alone, because other words stand there now than those the person saw. */
	private static function other( $id, $now ) {
		return array(
			'id'   => (int) $id,
			/* translators: %s: description of a picture */
			'told' => sprintf( __( 'A person has written another description of this picture, so it stays: “%s”.', 'newsagent-alt-text' ), $now ),
		);
	}

	/**
	 * Take descriptions away, whoever wrote them: each text is kept first, word for word, and can be brought back.
	 *
	 * What goes is what the person saw when he ticked it, and nothing else: with every picture comes the mark of its words. However long
	 * he thinks and whatever other windows are open, a text written meanwhile has another mark and stays.
	 *
	 * @param int[] $ids Pictures.
	 * @return array done (ids), kept ([ id, told ]). What is in neither, the database has refused.
	 */
	private static function remove( array $ids ) {
		$out   = array(
			'done' => array(),
			'kept' => array(),
		);
		$sent  = isset( $_POST['marks'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['marks'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ajax() checked it.
		if ( count( $sent ) !== count( $ids ) ) {
			wp_send_json_error( array( 'why' => 'old' ) ); // a page from before an update of the plugin
		}
		$marks = array_combine( $ids, $sent );
		$left  = array();
		foreach ( self::own( $ids, $out['kept'] ) as $id ) {
			$now = Words::now( $id );
			if ( '' === trim( $now ) ) {
				$out['done'][] = $id; // removed already, in another window
			} elseif ( Words::mark( $now ) !== $marks[ $id ] ) {
				$out['kept'][] = self::other( $id, $now );
			} else {
				$left[] = $id;
			}
		}
		/**
		 * Filters who takes these descriptions away. A plugin with its own records does it for its pictures.
		 *
		 * @param int[]    $done  Pictures that have no description now.
		 * @param int[]    $ids   All that are to be removed.
		 * @param string[] $marks Picture => mark of the words the person saw (Words::mark); other words are not removed.
		 */
		$gone        = array_values( array_intersect( $left, (array) apply_filters( 'nsat_all_remove', array(), $left, $marks ) ) );
		$out['done'] = array_merge( $out['done'], $gone );
		/**
		 * Filters which of these pictures have a record in another plugin: what it could not remove just now is not removed past it.
		 *
		 * @param int[] $held Pictures.
		 * @param int[] $ids  All that are to be removed.
		 */
		$held = (array) apply_filters( 'nsat_all_held', array(), $left );
		foreach ( array_diff( $left, $gone, $held ) as $id ) {
			$now = self::take( $id, $marks[ $id ] );
			if ( '' === trim( $now ) ) {
				$out['done'][] = $id;
			} elseif ( Words::mark( $now ) !== $marks[ $id ] ) {
				$out['kept'][] = self::other( $id, $now );
			}
		}
		return $out;
	}

	/**
	 * One description, only while it has this mark.
	 *
	 * @param int    $id   Picture.
	 * @param string $mark Mark of the words.
	 * @return string What stands there now; '' = it is gone.
	 */
	private static function take( $id, $mark ) {
		$rows = Words::rows( $id );
		$now  = $rows ? $rows[0] : '';
		if ( '' === trim( $now ) || Words::mark( $now ) !== $mark ) {
			return $now;
		}
		// What can be brought back is stored before anything is removed.
		$person = History::one( History::MADE, $id ) === $now ? '' : '1';
		if ( ! History::keep( History::GONE, $id, $now ) || ! History::keep( self::PERSON, $id, $person ) ) {
			return $now;
		}
		$left = Words::remove( $id, $now, $rows );
		if ( '' !== trim( $left ) ) {
			History::drop( History::GONE, $id );
			return $left;
		}
		delete_transient( Ajax::OWN_PREFIX . $id );
		return '';
	}

	/**
	 * Bring them back, each only while its picture still has none.
	 *
	 * @param int[] $ids Pictures.
	 * @return array done (ids), kept ([ id, told ]), words. What is in neither done nor kept, the database has refused.
	 */
	private static function back( array $ids ) {
		$out = array(
			'done' => array(),
			'kept' => array(),
		);
		$ids = self::own( $ids, $out['kept'] );
		/**
		 * Filters who brings these descriptions back.
		 *
		 * @param array $out done (ids), kept ([ id, told ]), held (ids it could not bring back now).
		 * @param int[] $ids All that are to come back.
		 */
		$out  = (array) apply_filters( 'nsat_all_back', $out, $ids );
		$seen = array_merge( $out['done'], array_column( $out['kept'], 'id' ), $out['held'] ?? array() );
		unset( $out['held'] );
		foreach ( array_diff( $ids, $seen ) as $id ) {
			$text   = History::one( History::GONE, $id );
			$person = '' !== History::one( self::PERSON, $id );
			$now    = Words::now( $id );
			if ( '' === trim( $now ) && '' === $text ) {
				$out['kept'][] = array(
					'id'   => $id,
					'told' => __( 'The plugin does not have the old words of this picture any more. Write a new description.', 'newsagent-alt-text' ),
				);
				continue;
			}
			if ( $person && '' !== $text && ( '' === trim( $now ) || Ajax::is_from_name( $id, $now ) ) ) {
				$now = Ajax::write_person( $id, $text );
				if ( $now !== $text && Ajax::is_from_name( $id, $now ) ) {
					continue; // the database refused: his words are still kept
				}
			} elseif ( '' === trim( $now ) ) {
				if ( ! $person && History::one( History::MADE, $id ) !== $text && ! History::keep( History::MADE, $id, $text ) ) {
					continue;
				}
				Ajax::write_if_empty( $id, $text );
				$now = Words::now( $id );
			}
			if ( '' === trim( $now ) ) {
				continue; // the database refused
			}
			if ( '' !== $text && $now !== $text ) {
				$out['kept'][] = self::other( $id, $now );
			} else {
				$out['done'][] = $id;
			}
			History::drop( History::GONE, $id );
			History::drop( self::PERSON, $id );
		}
		$out['words'] = array_map( array( __NAMESPACE__ . '\\Words', 'now' ), $out['done'] );
		$out['marks'] = array_map( array( __NAMESPACE__ . '\\Words', 'mark' ), $out['words'] );
		return $out;
	}

	/** «Change»: the new words are a person's from now on. */
	private static function change() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- ajax() checked it.
		$id   = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$text = isset( $_POST['text'] ) ? Words::clean( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Words::clean() is the sanitizer: it keeps every sign of the person's sentence, and code is refused below.
		$mark = isset( $_POST['mark'] ) ? sanitize_key( wp_unslash( $_POST['mark'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! $id || ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array( 'why' => 'right' ), 403 );
		}
		$now = Words::now( $id );
		$why = '' === $text ? 'empty' : ( $now !== $text && Words::is_code( $text ) ? 'code' : ( $now !== $text && Words::mark( $now ) !== $mark ? 'changed' : null ) );
		/**
		 * Filters who stores the new words of a description.
		 *
		 * @param string|null $why  null = nobody has done it yet; '' = stored; changed | database | letters = why not.
		 * @param int         $id   Picture.
		 * @param string      $text New words.
		 * @param string      $now  Words that stand there, letter for letter; the person has seen them.
		 */
		$why = null === $why ? apply_filters( 'nsat_all_change', null, $id, $text, $now ) : $why;
		$why = null === $why ? Library::store( $id, $text, $now ) : $why;
		if ( '' !== $why ) {
			wp_send_json_error( array( 'why' => $why ) + ( 'letters' === $why ? array( 'said' => Words::cannot( $text ) ) : array() ) + Words::told( $id, Words::now( $id ) ) );
		}
		if ( $text !== $now ) {
			self::signed( $id, $text );
		}
		$rows = self::rows();
		wp_send_json_success( array( 'row' => self::row( $id, $rows[ $id ] ) ) );
	}
}
