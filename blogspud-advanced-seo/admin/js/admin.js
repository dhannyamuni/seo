/**
 * BlogSpud Advanced SEO Pro Admin JavaScript
 */
/* global jQuery, blogspudSeoData */

(function($) {
	'use strict';

	$(document).ready(function() {
		// 1. Live Google SERP Snippet Previewer.
		const $titleInput = $('#blogspud_seo_title');
		const $descInput  = $('#blogspud_seo_description');
		const $prevTitle  = $('#blogspud-preview-title');
		const $prevDesc   = $('#blogspud-preview-desc');
		const $titleCount = $('#title-count');
		const $descCount  = $('#desc-count');

		if ($titleInput.length) {
			$titleInput.on('input', function() {
				const val = $(this).val();
				$prevTitle.text(val || $(this).attr('placeholder') || '');
				$titleCount.text(val.length);
				$titleCount.css('color', val.length > 60 ? '#d63638' : '#646970');
			});
		}

		if ($descInput.length) {
			$descInput.on('input', function() {
				const val = $(this).val();
				$prevDesc.text(val || $(this).attr('placeholder') || '');
				$descCount.text(val.length);
				$descCount.css('color', val.length > 160 ? '#d63638' : '#646970');
			});
		}

		// 2. Generic Settings Form Submission via AJAX.
		$('form[id^="blogspud-"]').on('submit', function(e) {
			if ($(this).attr('id') === 'blogspud-add-redirect-form' || $(this).attr('id') === 'blogspud-add-keyword-form') {
				return; // Handled separately below.
			}

			e.preventDefault();
			const $form = $(this);
			const $btn = $form.find('button[type="submit"]');
			const originalText = $btn.text();

			$btn.prop('disabled', true).text(blogspudSeoData.strings.saving);

			const formData = $form.serializeArray();
			const settings = {};

			$.each(formData, function(i, field) {
				if (field.name.startsWith('settings[')) {
					const key = field.name.replace('settings[', '').replace(']', '');
					settings[key] = field.value;
				}
			});

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_save_settings',
				nonce: blogspudSeoData.nonce,
				settings: settings
			}).done(function(resp) {
				$btn.prop('disabled', false).text(originalText);
				if (resp.success) {
					alert(blogspudSeoData.strings.saved);
				} else {
					alert(resp.data && resp.data.message ? resp.data.message : blogspudSeoData.strings.error);
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(originalText);
				alert(blogspudSeoData.strings.error);
			});
		});

		// 3. Add Redirect AJAX.
		$('#blogspud-add-redirect-form').on('submit', function(e) {
			e.preventDefault();
			const $btn = $('#btn-add-redirect');
			const source = $('#new_redirect_source').val();
			const target = $('#new_redirect_target').val();
			const type   = $('#new_redirect_type').val();

			$btn.prop('disabled', true);

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_add_redirect',
				nonce: blogspudSeoData.nonce,
				source: source,
				target: target,
				type: type
			}).done(function(resp) {
				$btn.prop('disabled', false);
				if (resp.success) {
					location.reload();
				} else {
					alert(resp.data.message);
				}
			}).fail(function() {
				$btn.prop('disabled', false);
				alert(blogspudSeoData.strings.error);
			});
		});

		// 4. Convert 404 to Redirect.
		$('.btn-convert-404').on('click', function() {
			const url = $(this).data('url');
			$('#new_redirect_source').val(url).focus();
			$('html, body').animate({ scrollTop: $('#blogspud-add-redirect-form').offset().top - 80 }, 300);
		});

		// 5. Ignore 404.
		$('.btn-ignore-404').on('click', function() {
			const $btn = $(this);
			const id = $btn.data('id');

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_ignore_404',
				nonce: blogspudSeoData.nonce,
				id: id
			}).done(function(resp) {
				if (resp.success) {
					$('#row-404-' + id).fadeOut(300, function() { $(this).remove(); });
				}
			});
		});

		// 6. Add Keyword to Rank Tracker.
		$('#blogspud-add-keyword-form').on('submit', function(e) {
			e.preventDefault();
			const $btn = $('#btn-add-kw');
			const kw = $('#new_kw_text').val();
			const target = $('#new_kw_target').val();

			$btn.prop('disabled', true);

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_add_keyword',
				nonce: blogspudSeoData.nonce,
				keyword: kw,
				target_url: target
			}).done(function(resp) {
				$btn.prop('disabled', false);
				if (resp.success) {
					location.reload();
				} else {
					alert(resp.data.message);
				}
			}).fail(function() {
				$btn.prop('disabled', false);
				alert(blogspudSeoData.strings.error);
			});
		});

		// 7. Emergency Reset Settings.
		$('#btn-emergency-reset').on('click', function() {
			if (!confirm(blogspudSeoData.strings.confirm)) {
				return;
			}

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_reset_settings',
				nonce: blogspudSeoData.nonce
			}).done(function(resp) {
				if (resp.success) {
					alert(resp.data.message);
					location.reload();
				}
			});
		});

		// 8. Manual Rebuild Sitemap Action via Secured REST API.
		$('#blogspud-rebuild-sitemap-btn').on('click', function(e) {
			e.preventDefault();
			const $btn = $(this);
			const restUrl = $btn.data('rest-url');
			const nonce = $btn.data('nonce');
			const $status = $('#blogspud-rebuild-status');
			const $results = $('#blogspud-rebuild-results');

			$btn.prop('disabled', true).addClass('updating-message');
			$status.css('color', '#0284c7').text('Rebuilding XML sitemaps and flushing cache...');
			$results.hide().empty();

			// Send POST request to secured REST endpoint with X-WP-Nonce header
			$.ajax({
				url: restUrl,
				method: 'POST',
				beforeSend: function(xhr) {
					xhr.setRequestHeader('X-WP-Nonce', nonce);
				},
				contentType: 'application/json',
				data: JSON.stringify({}),
			}).done(function(response) {
				$btn.prop('disabled', false).removeClass('updating-message');
				$status.css('color', '#10b981').text('✓ ' + response.message + ' (' + response.total_urls + ' total URLs generated in ' + response.execution_time_ms + ' ms)');

				let html = '<div class="notice notice-success inline" style="margin: 10px 0; padding: 12px; background: #ecfdf5; border-left: 4px solid #10b981; border-radius: 4px;">';
				html += '<p><strong>' + response.message + '</strong> Last rebuilt: <code>' + response.timestamp + '</code></p>';
				html += '<ul style="margin: 8px 0 0 20px; list-style: disc;">';
				if (response.sitemaps && response.sitemaps.length) {
					response.sitemaps.forEach(function(sm) {
						html += '<li><a href="' + sm.url + '" target="_blank"><strong>/' + sm.filename + '</strong></a> - ' + sm.url_count + ' items (Priority: ' + sm.priority + ', ' + sm.changefreq + ')</li>';
					});
				}
				html += '</ul></div>';
				$results.html(html).slideDown(200);
			}).fail(function(xhr) {
				$btn.prop('disabled', false).removeClass('updating-message');
				const errorMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error executing sitemap rebuild.';
				$status.css('color', '#ef4444').text('✕ ' + errorMsg);
			});
		});

		// 9. One-Click Auto-Optimize Post SEO (Strips street addresses, generates clean keywords & high-CTR snippet)
		$('#blogspud-btn-autofix-post').on('click', function(e) {
			e.preventDefault();
			const $btn = $(this);
			const postId = $btn.data('post-id');
			const $status = $('#blogspud-autofix-status');

			if (!postId) return;

			$btn.prop('disabled', true).addClass('updating-message');
			$status.css('color', '#0284c7').text('Analyzing and optimizing SEO fields...');

			$.post(blogspudSeoData.ajaxUrl, {
				action: 'blogspud_seo_auto_fix_post',
				nonce: blogspudSeoData.nonce,
				post_id: postId,
				force: 1
			}).done(function(resp) {
				$btn.prop('disabled', false).removeClass('updating-message');
				if (resp.success && resp.data) {
					const data = resp.data;
					if (data.meta_title) {
						$titleInput.val(data.meta_title).trigger('input');
					}
					if (data.meta_description) {
						$descInput.val(data.meta_description).trigger('input');
					}
					if (data.all_8_keywords && data.all_8_keywords.length) {
						$('#blogspud_seo_focus_keyword').val(data.all_8_keywords[0]);
						const secondaryList = data.all_8_keywords.slice(1, 6).join(', ');
						$('#blogspud_seo_secondary_keywords').val(secondaryList);
					}

					$status.css('color', '#16a34a').text('✓ Auto-optimized 5+ keywords, title & description ready.');
					setTimeout(function() {
						$status.text('Click "Update" or "Publish" above to save changes.');
					}, 2500);
				} else {
					$status.css('color', '#dc2626').text('✕ ' + (resp.data && resp.data.message ? resp.data.message : 'Optimization failed.'));
				}
			}).fail(function() {
				$btn.prop('disabled', false).removeClass('updating-message');
				$status.css('color', '#dc2626').text('✕ AJAX communication error.');
			});
		});

		// 10. Chunked AJAX "One-Click Auto Fix All Issues" (12 posts per request to avoid Cloudflare Error 524).
		let autoFixRunning = false;
		let autoFixCancelRequested = false;

		$('#blogspud-autofix-cancel-btn').on('click', function() {
			if (autoFixRunning) {
				autoFixCancelRequested = true;
				$(this).prop('disabled', true).text('Stopping...');
			}
		});

		$('.blogspud-js-autofix-all').on('click', function(e) {
			e.preventDefault();
			if (autoFixRunning) return;

			const $buttons   = $('.blogspud-js-autofix-all');
			const batchSize  = Math.min(15, Math.max(10, parseInt($(this).data('batch-size'), 10) || 12));
			const $panel     = $('#blogspud-autofix-progress');
			const $title     = $('#blogspud-autofix-progress-title');
			const $pct       = $('#blogspud-autofix-progress-pct');
			const $bar       = $('#blogspud-autofix-progress-bar');
			const $meta      = $('#blogspud-autofix-progress-meta');
			const $cancelBtn = $('#blogspud-autofix-cancel-btn');

			autoFixRunning = true;
			autoFixCancelRequested = false;
			$buttons.prop('disabled', true).addClass('updating-message');
			$cancelBtn.show().prop('disabled', false).text('Cancel');
			$panel.css('border-left-color', '#059669').slideDown(150);
			$title.text('Running chunked Auto-Audit & Fix (' + batchSize + ' posts per batch)...');
			$pct.text('0%').css('color', '#059669');
			$bar.css({ width: '0%', background: '#10b981' });
			$meta.text('Starting batch 1...');
			$('html, body').animate({ scrollTop: Math.max(0, $panel.offset().top - 60) }, 250);

			const totals = {
				processed: 0,
				keywords: 0,
				titles: 0,
				descriptions: 0,
				backlinks: 0,
				redirects: 0,
				batches: 0
			};

			function finish(state, message) {
				autoFixRunning = false;
				$buttons.prop('disabled', false).removeClass('updating-message');
				$cancelBtn.hide();
				if (state === 'done') {
					$bar.css({ width: '100%', background: '#10b981' });
					$pct.text('100%').css('color', '#059669');
					$panel.css('border-left-color', '#059669');
					$title.text('✓ Auto-Audit & Fix Complete — Reloading dashboard...');
					$meta.text(message);
					setTimeout(function() { location.reload(); }, 1500);
				} else if (state === 'cancelled') {
					$bar.css('background', '#f59e0b');
					$pct.css('color', '#b45309');
					$panel.css('border-left-color', '#f59e0b');
					$title.text('Auto-Audit & Fix stopped by user.');
					$meta.text(message);
				} else {
					$bar.css('background', '#dc2626');
					$pct.css('color', '#dc2626');
					$panel.css('border-left-color', '#dc2626');
					$title.text('✕ Auto-Audit & Fix interrupted.');
					$meta.text(message);
				}
			}

			function runBatch(offset) {
				if (autoFixCancelRequested) {
					finish('cancelled', 'Processed ' + totals.processed + ' posts before cancelling. ' + totals.descriptions + ' descriptions, ' + totals.titles + ' titles, ' + totals.keywords + ' keyword sets updated.');
					return;
				}

				$.post(blogspudSeoData.ajaxUrl, {
					action: 'blogspud_seo_auto_fix_all',
					nonce: blogspudSeoData.nonce,
					offset: offset,
					batch_size: batchSize,
					force: 0
				}).done(function(resp) {
					if (!resp || !resp.success || !resp.data || !resp.data.report) {
						const errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Unexpected server response during batch.';
						finish('error', errMsg);
						return;
					}

					const report = resp.data.report;
					totals.batches += 1;
					totals.processed += parseInt(report.total_processed || 0, 10);
					totals.keywords += parseInt(report.keywords_updated || 0, 10);
					totals.titles += parseInt(report.titles_updated || 0, 10);
					totals.descriptions += parseInt(report.desc_updated || 0, 10);
					totals.backlinks += parseInt(report.backlinks_linked || 0, 10);
					totals.redirects += parseInt(report.redirects_created || 0, 10);

					const pct = Math.min(100, Math.max(0, parseInt(report.progress_pct || 0, 10)));
					$bar.css('width', pct + '%');
					$pct.text(pct + '%');

					const summary = 'Batch ' + totals.batches + ' • ' + Math.min(report.next_offset || totals.processed, report.total_posts || totals.processed) + ' / ' + (report.total_posts || totals.processed) + ' posts • '
						+ totals.keywords + ' keyword sets, ' + totals.titles + ' titles, ' + totals.descriptions + ' descriptions, ' + totals.backlinks + ' backlinks, ' + totals.redirects + ' 404 redirects.';

					if (report.done) {
						finish('done', summary);
					} else {
						$meta.text(summary);
						runBatch(parseInt(report.next_offset || (offset + batchSize), 10));
					}
				}).fail(function(xhr) {
					finish('error', 'HTTP ' + (xhr.status || 'network') + ' error at offset ' + offset + '. ' + totals.processed + ' posts already processed — click again to continue safely.');
				});
			}

			runBatch(0);
		});
	});
})(jQuery);
