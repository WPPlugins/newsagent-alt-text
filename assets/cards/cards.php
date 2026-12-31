<?php
/**
 * Cards block 1.0.1: large cards at the top of a long page, right under its heading. Each says what lies there and how it stands now.
 *
 *   nsat_cards_assets( plugins_url( 'assets/cards/', MY_FILE ) );        in admin_enqueue_scripts, on the plugin's own screens
 *   nsat_cards( 'What do you want to do?', array(
 *       array( 'to' => '#describe', 'sign' => 'picture', 'name' => 'Describe pictures', 'state' => '14 pictures without a description', 'tone' => 'work' ),
 *       array( 'to' => '#new', 'sign' => 'camera', 'name' => 'New photos', 'state' => 'Switched on: the AI describes them by itself', 'tone' => 'good' ),
 *       array( 'to' => $url_of_a_tab, 'sign' => 'list', 'name' => 'All descriptions', 'state' => '35 descriptions are ready' ),
 *   ) );                                                                all words are texts of the plugin, translated by it
 *
 *   to      '#id' of a part of this page (the card carries him down, «↑ Back» stands there), or the address of another tab
 *   sign    one of nsat_cards_signs()
 *   state   how it stands NOW, with its number and word; the reason, when there is one. Never only the name of the part
 *   tone    'work' = red, only while there is work for him; 'good' = green: done, or works by itself; '' = blue
 *   id      a name of its own, for scripts: NsatCards.set( 'describe', { state: '…', tone: 'good' } ); left out = made from `to`
 *
 * Two to six cards. A refused reading is no state: the plugin then says «could not read», with tone ''.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_cards_assets' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_cards_assets( $url ) {
		wp_enqueue_style( 'nsat-cards', $url . 'cards.css', array(), '1.0.1-3495625f' );
		wp_enqueue_script( 'nsat-cards', $url . 'cards.js', array(), '1.0.1-6af96371', true );
	}

	/** The signs: name => lines of a drawing 24 by 24. */
	function nsat_cards_signs() {
		return array(
			'picture' => 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 5M15.5 9.5h.01',
			'camera'  => 'M4 8h3l2-3h6l2 3h3v11H4zM12 10.5a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
			'purse'   => 'M4 6h14v3M4 6v12h16V9H4M15.5 13.5h.01',
			'list'    => 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01',
			'chart'   => 'M4 20h16M7 20v-6M12 20V9M17 20V4',
			'idea'    => 'M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9V15h7v-1.1A6 6 0 0 0 12 3z',
			'pencil'  => 'M4 20l1-4L16 5l3 3L8 19zM13.5 7.5l3 3',
			'link'    => 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1',
			'eye'     => 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12zM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
			'file'    => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
			'people'  => 'M9 5a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM3 19c0-3.3 2.7-5 6-5s6 1.7 6 5M16 5.5a3 3 0 0 1 0 5.5M17.5 14.3c2.1.6 3.5 2.2 3.5 4.7',
			'gear'    => 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.2 2.2M16.2 16.2l2.2 2.2M5.6 18.4l2.2-2.2M16.2 7.8l2.2-2.2',
			'key'     => 'M8 11a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM11 12.5L19.5 4M16 7.5l3 3',
			'auto'    => 'M13 3L5 14h6l-1 7 8-11h-6z',
			'search'  => 'M10.5 4a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zM15.5 15.5L20 20',
			'text'    => 'M5 6h14M5 10.5h14M5 15h14M5 19.5h8',
		);
	}

	/**
	 * The cards.
	 *
	 * @param string  $ask   The question above them; '' = none.
	 * @param array[] $cards See the head of this file.
	 */
	function nsat_cards( $ask, array $cards ) {
		$signs = nsat_cards_signs();
		$tones = array(
			'work' => ' is-work',
			'good' => ' is-good',
		);
		echo '<nav class="nsat-cards" aria-label="' . esc_attr( '' === $ask ? __( 'Parts of this page', 'newsagent-alt-text' ) : $ask ) . '" data-label-back="' . esc_attr__( 'Back', 'newsagent-alt-text' ) . '">';
		if ( '' !== $ask ) {
			echo '<p class="nsat-cards__ask">' . esc_html( $ask ) . '</p>';
		}
		echo '<ul class="nsat-cards__all">';
		foreach ( $cards as $c ) {
			$down = '#' === substr( (string) $c['to'], 0, 1 );
			$id   = isset( $c['id'] ) ? $c['id'] : sanitize_key( $down ? substr( $c['to'], 1 ) : md5( $c['to'] ) );
			$tone = isset( $c['tone'], $tones[ $c['tone'] ] ) ? $tones[ $c['tone'] ] : '';
			$sign = isset( $c['sign'], $signs[ $c['sign'] ] ) ? $signs[ $c['sign'] ] : $signs['list'];
			echo '<li><a class="nsat-card' . esc_attr( $tone ) . '" href="' . ( $down ? esc_attr( $c['to'] ) : esc_url( $c['to'] ) ) . '" data-nsat-card="' . esc_attr( $id ) . '">';
			echo '<span class="nsat-card__sign" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="' . esc_attr( $sign ) . '"/></svg></span>';
			echo '<span class="nsat-card__words"><strong class="nsat-card__name">' . esc_html( $c['name'] ) . '</strong> <span class="nsat-card__state">' . esc_html( $c['state'] ) . '</span></span>';
			echo '<span class="nsat-card__go"><span class="nsat-card__verb">' . esc_html( $down ? __( 'Go', 'newsagent-alt-text' ) : __( 'Open', 'newsagent-alt-text' ) ) . '</span><span class="nsat-card__arrow' . ( $down ? '' : ' is-away' ) . '" aria-hidden="true">' . ( $down ? '&darr;' : '&rarr;' ) . '</span></span></a></li>';
		}
		echo '</ul></nav>';
	}
}
