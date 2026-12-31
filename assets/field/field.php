<?php
/**
 * Text field block 1.1.0: files, words and the field itself. What it does: the head of field.js.
 *
 *   nsat_field_assets( plugins_url( 'assets/field/', MY_FILE ) );      in admin_enqueue_scripts, on the plugin's own screen
 *   <label for="my-text">…</label>
 *   <?php nsat_field( array( 'id' => 'my-text', 'name' => 'my_text', 'value' => $text, 'placeholder' => $example, 'max' => 500 ) ); ?>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nsat_field' ) ) {

	/** Style and script. $url: the address of this folder, with the slash at the end. */
	function nsat_field_assets( $url ) {
		wp_enqueue_style( 'nsat-field', $url . 'field.css', array(), '1.1.0-9533886b' );
		wp_enqueue_script( 'nsat-field', $url . 'field.js', array(), '1.1.0-b0b0b446', true );
	}

	/** Every word the block can say. */
	function nsat_field_labels() {
		return array(
			'mic'        => __( 'Dictate', 'newsagent-alt-text' ),
			'stop'       => __( 'Stop dictating', 'newsagent-alt-text' ),
			'listening'  => __( 'Listening', 'newsagent-alt-text' ),
			'speak'      => __( 'Speak: the words appear in the field. Press again to stop.', 'newsagent-alt-text' ),
			'where'      => __( 'The browser turns the voice into text; Chrome, for example, sends the sound to Google. The plugin does not get the sound.', 'newsagent-alt-text' ),
			'clear'      => __( 'Clear the field', 'newsagent-alt-text' ),
			'cleared'    => __( 'The field is empty.', 'newsagent-alt-text' ),
			'back'       => __( 'Bring the text back', 'newsagent-alt-text' ),
			'first'      => __( 'Bring back the first request', 'newsagent-alt-text' ),
			'save'       => __( 'Save', 'newsagent-alt-text' ),
			'saving'     => __( 'Saving…', 'newsagent-alt-text' ),
			'saved'      => __( 'Saved', 'newsagent-alt-text' ),
			'newer'      => __( 'Saved. What you wrote after that is not saved yet.', 'newsagent-alt-text' ),
			'refused'    => __( 'Not saved. Your text is still here, try again.', 'newsagent-alt-text' ),
			'kept'       => __( 'This text is not saved yet.', 'newsagent-alt-text' ),
			'full'       => __( 'The field is full. The words after this did not fit in.', 'newsagent-alt-text' ),
			'denied'     => __( 'The browser does not let this page use the microphone. Allow it next to the address of the page and press again.', 'newsagent-alt-text' ),
			'failed'     => __( 'The browser could not turn the voice into text.', 'newsagent-alt-text' ),
			'none'       => __( 'This browser cannot turn the voice into text.', 'newsagent-alt-text' ),
			'keys-win'   => __( 'In Windows, click in the field, press Win + H and speak.', 'newsagent-alt-text' ),
			'keys-mac'   => __( 'On a Mac, click in the field, open the Edit menu, choose Start Dictation and speak.', 'newsagent-alt-text' ),
			'keys-phone' => __( 'You can dictate with the microphone on the keyboard of the phone.', 'newsagent-alt-text' ),
		);
	}

	/** Prints the field. Not for keys, passwords and sums of money. */
	function nsat_field( $args ) {
		$a = array_merge(
			array(
				'id'          => '',
				'name'        => '',
				'value'       => '',
				'placeholder' => '',
				'type'        => 'textarea', // or «text»: one line
				'max'         => 0,
				'lang'        => str_replace( '_', '-', get_user_locale() ),
				'keep'        => '',
				'saved'       => false,
				'first'       => null, // a ready request made by us: «Bring back the first text» stands under the field
				'describedby' => '',
			),
			$args
		);
		echo '<div class="nsat-field" data-nsat-field data-lang="' . esc_attr( $a['lang'] ) . '"';
		if ( $a['max'] ) {
			echo ' data-max="' . esc_attr( (int) $a['max'] ) . '"';
		}
		if ( '' !== (string) $a['keep'] ) {
			echo ' data-keep="' . esc_attr( $a['keep'] ) . '"';
		}
		if ( $a['saved'] ) {
			echo ' data-saved="1"';
		}
		if ( null !== $a['first'] ) {
			echo ' data-first="' . esc_attr( $a['first'] ) . '"';
		}
		foreach ( nsat_field_labels() as $name => $text ) {
			echo ' data-label-' . esc_attr( $name ) . '="' . esc_attr( $text ) . '"';
		}
		echo '>';
		echo 'text' === $a['type'] ? '<input type="text" value="' . esc_attr( $a['value'] ) . '"' : '<textarea rows="2"';
		echo ' id="' . esc_attr( $a['id'] ) . '" dir="auto" placeholder="' . esc_attr( $a['placeholder'] ) . '"';
		if ( '' !== $a['name'] ) {
			echo ' name="' . esc_attr( $a['name'] ) . '"';
		}
		if ( $a['max'] ) {
			echo ' maxlength="' . esc_attr( (int) $a['max'] ) . '"';
		}
		if ( '' !== $a['describedby'] ) {
			echo ' aria-describedby="' . esc_attr( $a['describedby'] ) . '"';
		}
		// A textarea drops the first line break of its text: the one printed here is dropped instead of the person's own.
		echo 'text' === $a['type'] ? '>' : ">\n" . esc_textarea( $a['value'] ) . '</textarea>';
		echo '</div>';
	}
}
