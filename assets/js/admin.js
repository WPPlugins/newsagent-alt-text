/**
 * Newsagent Alt Text - admin JS.
 *
 * Runs on the Edit Media screen, where WordPress renders the alt text field as
 * #attachment_alt. The previous version appended the button to #alt_text, an
 * element that does not exist on that screen - so the button was never added
 * and the plugin appeared to do nothing at all.
 */
(function ($) {
	'use strict';

	/**
	 * Fall back to the key itself if a string is missing, never to undefined.
	 */
	function t(key) {
		if (typeof nsatAlt !== 'undefined' && nsatAlt.i18n && nsatAlt.i18n[key]) {
			return nsatAlt.i18n[key];
		}
		return key;
	}

	$(document).ready(function () {
		var $field = $('#attachment_alt');
		if (!$field.length) {
			return;
		}

		var $button = $('<button type="button" class="button button-small nsat-button"></button>').text(t('generate'));
		var $message = $('<p class="nsat-message" role="status"></p>');

		$field.after($message).after($('<span class="nsat-under" data-nsat-motion></span>').append($button));

		// Something went wrong: the message, and under it a link to the developer. It opens only when it is pressed.
		function wrong(text) {
			$message.text(text);
			if (!nsatAlt.write) {
				return;
			}
			$('<a class="button newsagent-write" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer"></a>')
				.attr('href', nsatAlt.write)
				.text(t('write'))
				.append($('<span class="screen-reader-text"></span>').text(' ' + t('tab')))
				.appendTo($('<span class="newsagent-write-line"></span>').appendTo($message));
		}

		var busy = false;
		var touched = false;

		// Anything a person does in the field while the answer is on its way.
		$field.on('input change keyup paste cut', function () {
			if (busy) {
				touched = true;
			}
		});

		$button.on('click', function (e) {
			e.preventDefault();

			if (busy) {
				return;
			}

			var attachId = $('#post_ID').val();
			if (!attachId) {
				return;
			}
			// Text a person typed is never replaced, saved or not.
			if (String($field.val() || '').trim() !== '') {
				$message.text(t('hasText'));
				return;
			}

			busy = true;
			touched = false;
			var sign = window.NsatMotion.beside($button[0], t('generating'));
			$message.text('');

			$.post(nsatAlt.ajaxUrl, {
				action: 'nsat_generate',
				nonce: nsatAlt.nonce,
				attach_id: attachId
			}).done(function (res) {
				// Look at the field again now that the answer is here: the person
				// may have typed, or typed and deleted, while we waited.
				if (touched || String($field.val() || '').trim() !== '') {
					$message.text(t('typed'));
				} else if (res && res.success && res.data && res.data.alt) {
					$field.val(res.data.alt).trigger('change');
					$message.text(t('done'));
				} else if (res && res.data && res.data.message && res.data.advice) {
					$message.text(res.data.message);
				} else {
					wrong((res && res.data && res.data.message) || t('error'));
				}
			}).fail(function (xhr) {
				// -1: the page has been open too long; 0: the person is signed out.
				var why = { '-1': 'old', '0': 'out' }[String(xhr.responseText || '').trim()];
				if (why) {
					$message.text(t(why));
					return;
				}
				wrong(t('error'));
			}).always(function () {
				busy = false;
				sign.remove();
			});
		});
	});
})(jQuery);
