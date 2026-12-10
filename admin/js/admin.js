(function ($) {
	'use strict';

	var $button = $('#librizent-run-scan');
	var $wrap = $('#librizent-scan-progress');
	var $track = $wrap.find('[role="progressbar"]');
	var $bar = $wrap.find('.librizent-progress-bar');
	var $text = $wrap.find('.librizent-progress-text');
	var activeScanId = '';
	var config = typeof window.LibrizentAdmin !== 'undefined' ? window.LibrizentAdmin : {};

	$('.librizent-history-clear-form').on('submit', function (event) {
		var message = config.clearHistoryConfirm || '';
		if (message && !window.confirm(message)) {
			event.preventDefault();
		}
	});

	if (!$button.length || typeof window.LibrizentAdmin === 'undefined') {
		return;
	}

	function setProgress(percent, message) {
		percent = Math.max(0, Math.min(100, parseInt(percent, 10) || 0));
		$wrap.prop('hidden', false);
		$track.attr('aria-valuenow', percent);
		$bar.css('width', percent + '%');
		$text.text(message || (percent + '%'));
	}

	function fail(message) {
		$button.prop('disabled', false).removeClass('is-busy').attr('aria-busy', 'false');
		setProgress(parseInt($track.attr('aria-valuenow'), 10) || 0, message || LibrizentAdmin.scanFailed);
	}

	function processBatch() {
		$.post(LibrizentAdmin.ajaxUrl, {
			action: 'librizent_process_scan',
			nonce: LibrizentAdmin.nonce,
			scan_id: activeScanId
		}).done(function (response) {
			if (!response || !response.success) {
				fail(response && response.data && response.data.message ? response.data.message : LibrizentAdmin.scanFailed);
				return;
			}

			var data = response.data || {};
			var message = data.message || (data.processed + ' / ' + data.total);
			setProgress(data.progress, message);

			if (data.complete) {
				setProgress(100, LibrizentAdmin.scanDone);
				window.location.reload();
				return;
			}

			processBatch();
		}).fail(function (xhr) {
			var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : LibrizentAdmin.scanFailed;
			fail(message);
		});
	}

	$button.on('click', function () {
		$button.prop('disabled', true).addClass('is-busy').attr('aria-busy', 'true');
		setProgress(0, LibrizentAdmin.scanStarted);

		$.post(LibrizentAdmin.ajaxUrl, {
			action: 'librizent_start_scan',
			nonce: LibrizentAdmin.nonce
		}).done(function (response) {
			if (!response || !response.success) {
				fail(response && response.data && response.data.message ? response.data.message : LibrizentAdmin.scanFailed);
				return;
			}

			if (response.data && response.data.complete) {
				setProgress(100, LibrizentAdmin.scanDone);
				window.location.reload();
				return;
			}

			activeScanId = response.data && response.data.scanId ? response.data.scanId : '';
			if (!activeScanId) {
				fail(LibrizentAdmin.scanFailed);
				return;
			}

			processBatch();
		}).fail(function (xhr) {
			var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : LibrizentAdmin.scanFailed;
			fail(message);
		});
	});
}(jQuery));
