/**
 * Smart Remarketing for WooCommerce admin scripts.
 *
 * @package Advanced_Reports
 */

(function ($) {
	'use strict';

	$(function () {

		// Shared AJAX runner for test buttons: always surfaces the real
		// server-side error message, even on non-2xx responses.
		function arRunTest($button, data) {
			if ($button.hasClass('is-busy')) {
				return;
			}

			$button.addClass('is-busy');

			$.post(advancedReports.ajaxUrl, $.extend({ nonce: advancedReports.nonce }, data))
				.done(function (response) {
					$button.removeClass('is-busy');
					window.alert(
						response && response.data && response.data.message
							? response.data.message
							: advancedReports.i18n.testError
					);
				})
				.fail(function (xhr) {
					$button.removeClass('is-busy');
					var message = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
						? xhr.responseJSON.data.message
						: advancedReports.i18n.testError;
					window.alert(message);
				});
		}

		// ---- Report tab -------------------------------------------------

		// Refresh button spinner.
		$('#refresh-data').on('click', function () {
			$(this).addClass('is-busy').find('.dashicons').addClass('ar-spin');
		});

		// Prevent double CSV export submissions.
		$('#export-csv').closest('form').on('submit', function () {
			var $button = $(this).find('#export-csv');

			if ($button.hasClass('is-busy')) {
				return false;
			}

			$button.addClass('is-busy').find('.dashicons').addClass('ar-spin');

			setTimeout(function () {
				$button.removeClass('is-busy').find('.dashicons').removeClass('ar-spin');
			}, 5000);
		});

		// Compose panel toggle.
		$('#toggle-compose').on('click', function () {
			$('#advanced-reports-compose').slideToggle(150);
		});

		// Select-all checkbox.
		$('.ar-select-all').on('change', function () {
			$('.ar-user-checkbox').prop('checked', $(this).prop('checked'));
		});

		// Swap the message template when the channel changes.
		$('#advanced-reports-compose input[name="ar_channel"]').on('change', function () {
			var $message = $('#ar-message');
			var channel  = $(this).val();

			$('.ar-email-only').toggle(channel === 'email');

			var template = (channel === 'email')
				? $message.data('email-template')
				: $message.data('sms-template');

			if (template) {
				$message.val(template);
			}
		});

		// A/B test toggle.
		$('#ar-ab-toggle').on('change', function () {
			$('#ar-message-b-wrap').toggle($(this).prop('checked'));
		});

		// Send a test message to the current admin.
		$('#ar-test-send').on('click', function () {
			arRunTest($(this), {
				action:  'advanced_reports_test_send',
				channel: $('#advanced-reports-compose input[name="ar_channel"]:checked').val(),
				subject: $('#ar-subject').val(),
				message: $('#ar-message').val()
			});
		});

		// Require a selection when scope is "selected users".
		$('#advanced-reports-campaign-form').on('submit', function () {
			var scope = $(this).find('input[name="ar_scope"]:checked').val();

			if (scope === 'selected' && $('.ar-user-checkbox:checked').length === 0) {
				window.alert(window.advancedReports ? advancedReports.i18n.selectUser : '');
				return false;
			}

			return true;
		});

		// Follow-up status / note quick save.
		$(document).on('click', '.ar-followup-save', function () {
			var $button = $(this);
			var $cell   = $button.closest('.column-followup');
			var $status = $cell.find('.ar-followup-status');

			$button.prop('disabled', true);

			$.post(advancedReports.ajaxUrl, {
				action:        'advanced_reports_followup',
				nonce:         advancedReports.nonce,
				user_id:       $status.data('user'),
				status:        $status.val(),
				note:          $cell.find('.ar-followup-note').val(),
				followup_date: $cell.find('.ar-followup-date').val()
			}).done(function (response) {
				$button.prop('disabled', false);
				window.wp && window.wp.a11y && window.wp.a11y.speak(advancedReports.i18n.saved);
				$cell.addClass('ar-saved');
				setTimeout(function () {
					$cell.removeClass('ar-saved');
				}, 1200);

				if (!response || !response.success) {
					window.alert(advancedReports.i18n.error);
				}
			}).fail(function () {
				$button.prop('disabled', false);
				window.alert(advancedReports.i18n.error);
			});
		});

		// Live search: filters the visible rows of the target table as you
		// type; submitting the form still runs a full server-side search.
		$('.ar-live-search').on('input', function () {
			var query = $(this).val().toLowerCase();
			$($(this).data('target')).find('tbody tr').each(function () {
				$(this).toggle(-1 !== $(this).text().toLowerCase().indexOf(query));
			});
		});

		// ---- Automation tab --------------------------------------------

		// Add-rule panel toggle.
		$('#ar-add-rule-toggle').on('click', function () {
			$('#ar-rule-form-panel').slideToggle(150);
		});

		// Show only the timing field that matches the selected trigger and
		// swap its label + the plain-language explanation.
		function arUpdateTriggerFields() {
			var $option = $('#ar-rule-segment option:selected');
			var timing  = $option.data('timing');

			$('#ar-days-field').toggle(timing === 'days');
			$('#ar-hours-field').toggle(timing === 'hours');

			if ($option.data('days-label')) {
				$('#ar-days-label').text($option.data('days-label'));
			}

			$('#ar-trigger-hint').text($option.data('hint') || '');
		}

		if ($('#ar-rule-segment').length) {
			arUpdateTriggerFields();
			$('#ar-rule-segment').on('change', arUpdateTriggerFields);
		}

		// ---- Notifications tab -----------------------------------------

		// Add-notification panel toggle.
		$('#ar-add-notify-toggle').on('click', function () {
			$('#ar-notify-form-panel').slideToggle(150);
		});

		// Ready-made templates panel toggle.
		$('#ar-presets-toggle').on('click', function () {
			$('#ar-presets-panel').slideToggle(150);
		});

		// "Use this template": fill the add-notification form with the preset
		// values, open it, and focus the chat ID (the only required blank).
		$('.ar-preset-use').on('click', function () {
			var $preset = $(this).closest('.ar-preset');
			var events  = $preset.data('events') || [];
			var $form   = $('#ar-notify-form-panel');

			// Always create a new rule, even when the page is in edit mode.
			$form.find('input[name="ar_rule_id"]').val('');

			$('#ar-notify-name').val($preset.data('name') || '');
			$('#ar-notify-keyword').val($preset.data('keyword') || '');
			$('#ar-notify-source').val($preset.data('source') || '');
			$('#ar-notify-coupon').val($preset.data('coupon') || '');
			$('#ar-notify-template').val($preset.attr('data-template') || '');

			$form.find('input[name="ar_events[]"]').each(function () {
				$(this).prop('checked', -1 !== $.inArray($(this).val(), events));
			});

			$form.slideDown(150);
			$('html, body').animate({ scrollTop: $form.offset().top - 60 }, 250);
			$('#ar-notify-chat').trigger('focus');
		});

		// Send a test message to the entered chat ID — optionally rendered
		// against a real order, including a rule-conditions match check.
		$('#ar-notify-test').on('click', function () {
			arRunTest($(this), {
				action:        'advanced_reports_test_send',
				channel:       $('#ar-notify-channel').val() || 'telegram',
				recipient:     $('#ar-notify-chat').val(),
				subject:       '',
				message:       $('#ar-notify-template').val(),
				order_id:      $('#ar-notify-test-order').val() || 0,
				source:        $('#ar-notify-source').val() || '',
				coupon_filter: $('#ar-notify-coupon').val() || ''
			});
		});

		// ---- Settings tab ----------------------------------------------

		// Test send with a custom recipient.
		$('#ar-test-send-settings').on('click', function () {
			arRunTest($(this), {
				action:    'advanced_reports_test_send',
				channel:   $('#ar-test-channel').val(),
				recipient: $('#ar-test-recipient').val(),
				subject:   '',
				message:   $('#ar-test-message').val()
			});
		});

		// Verify the Telegram bot token typed in the field.
		$('#ar-telegram-check').on('click', function () {
			arRunTest($(this), {
				action: 'advanced_reports_telegram_check',
				token:  $('#ar-telegram-token').val()
			});
		});

		// Show only the fields of the selected SMS provider.
		function toggleProviderFields() {
			var provider = $('#ar-sms-provider').val();

			$('.ar-provider-fields').each(function () {
				$(this).toggle($(this).data('provider') === provider);
			});
		}

		if ($('#ar-sms-provider').length) {
			toggleProviderFields();
			$('#ar-sms-provider').on('change', toggleProviderFields);
		}

		// Live plain-language summary under the quiet-hours inputs.
		function updateQuietSummary() {
			var $summary = $('#ar-quiet-summary');
			var start = $('#ar-quiet-start').val();
			var end = $('#ar-quiet-end').val();
			var text;

			function pad(v) {
				v = parseInt(v, 10);
				return (v < 10 ? '0' + v : String(v)) + ':00';
			}

			if (start === '' || end === '' || parseInt(start, 10) === parseInt(end, 10)) {
				text = $summary.data('off');
			} else {
				text = $summary.data('active').replace(/%1\$s/g, pad(start)).replace(/%2\$s/g, pad(end));
			}

			$summary.find('strong').text(text);
		}

		if ($('#ar-quiet-summary').length) {
			$('#ar-quiet-start, #ar-quiet-end').on('input change', updateQuietSummary);
		}
	});

})(jQuery);
