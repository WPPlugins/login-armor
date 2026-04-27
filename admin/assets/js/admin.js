/*!
 * LoginArmor v2.0.0 admin JS
 * Vanilla, no dependency.
 */
(function () {
	'use strict';

	const root = document.getElementById('la-root');
	if (!root) {
		return;
	}

	const ajaxUrl = root.getAttribute('data-la-ajax') || '';

	/* ---------- Overview tab live refresh ---------- */
	const activeTab     = root.getAttribute('data-la-active-tab') || '';
	const overviewNonce = root.getAttribute('data-la-overview-nonce') || '';
	const POLL_INTERVAL = 10000;
	const MAX_FAILURES  = 3;

	if (activeTab === 'overview' && overviewNonce) {
		let paused       = false;
		let failureCount = 0;
		let timer        = null;

		const pauseBtn = document.querySelector('[data-la-live-pause]');
		const liveBox  = document.querySelector('[data-la-live-events]');
		const lastMeta = document.querySelector('.la-topbar__meta > span');

		function escapeHtml(str) {
			return String(str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#039;');
		}

		function statusInfo(status) {
			if (status === 'success') { return { cls: 'ok',   txt: 'OK'   }; }
			if (status === 'locked')  { return { cls: 'lock', txt: 'LOCK' }; }
			return { cls: 'fail', txt: 'FAIL' };
		}

		function renderEvents(events) {
			if (!liveBox) { return; }
			if (!events || events.length === 0) {
				liveBox.innerHTML = '<div class="la-live-events__empty">No events recorded yet.</div>';
				return;
			}
			var globeSvg = '<svg class="la-live-events__globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>';
			const parts = events.map(function (ev) {
				const info = statusInfo(ev.status);
				return '<div class="la-live-events__row" data-la-event-id="' + (parseInt(ev.id, 10) || 0) + '">' +
					'<span class="la-live-events__time">' + escapeHtml(ev.time_short) + '</span>' +
					'<span class="la-badge la-badge--' + info.cls + '">' + info.txt + '</span>' +
					'<span class="la-live-events__ip">' + globeSvg + escapeHtml(ev.ip) + '</span>' +
					'<span class="la-live-events__user">' + escapeHtml(ev.username === '' ? '—' : ev.username) + '</span>' +
					'<span class="la-live-events__ago">' + escapeHtml(ev.ago || '') + '</span>' +
				'</div>';
			});
			liveBox.innerHTML = parts.join('');
		}

		function updateLastEvent(text) {
			if (lastMeta) {
				lastMeta.textContent = 'last event: ' + text;
			}
		}

		function fetchOnce() {
			if (paused) { return; }
			const body = new URLSearchParams();
			body.append('action', 'login_armor_overview_data');
			body.append('nonce', overviewNonce);

			fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			})
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (!json || !json.success || !json.data) {
						throw new Error('bad-payload');
					}
					failureCount = 0;
					renderEvents(json.data.recent_events);
					if (json.data.last_event_ago) {
						updateLastEvent(json.data.last_event_ago);
					}
				})
				.catch(function () {
					failureCount += 1;
					if (failureCount >= MAX_FAILURES) {
						if (timer) { clearInterval(timer); timer = null; }
					}
				});
		}

		if (pauseBtn) {
			pauseBtn.addEventListener('click', function () {
				paused = !paused;
				pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
				pauseBtn.textContent = paused ? 'resume' : 'pause';
			});
		}

		// Kick off: first fetch immediately so the "last event" counter updates on load,
		// then schedule the polling loop.
		fetchOnce();
		timer = setInterval(fetchOnce, POLL_INTERVAL);
	}

	/* ---------- Admin actions (Incidents + Events) ---------- */
	const adminNonce = root.getAttribute('data-la-admin-nonce') || '';

	function ensureToastZone() {
		let zone = document.querySelector('.la-toast-zone');
		if (!zone) {
			zone = document.createElement('div');
			zone.className = 'la-toast-zone';
			document.body.appendChild(zone);
		}
		return zone;
	}

	function toast(message, kind) {
		const zone = ensureToastZone();
		const el = document.createElement('div');
		el.className = 'la-toast la-toast--' + (kind || 'success');
		el.textContent = message;
		zone.appendChild(el);
		setTimeout(function () {
			el.style.transition = 'opacity 200ms';
			el.style.opacity = '0';
			setTimeout(function () { el.remove(); }, 220);
		}, 3000);
	}

	function postAction(actionName, payload) {
		if (!adminNonce) {
			toast('Missing nonce, reload the page.', 'error');
			return Promise.reject(new Error('no-nonce'));
		}
		const body = new URLSearchParams();
		body.append('action', actionName);
		body.append('nonce', adminNonce);
		Object.keys(payload || {}).forEach(function (k) {
			body.append(k, payload[k]);
		});
		return fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}

	var updateHardeningScoreGlobal = null;

	document.addEventListener('click', function (e) {
		const btn = e.target.closest('[data-la-action]');
		if (!btn) { return; }
		const action = btn.getAttribute('data-la-action');

		if (action === 'resolve' || action === 'ignore') {
			const id = parseInt(btn.getAttribute('data-la-id'), 10) || 0;
			if (id <= 0) { return; }
			btn.disabled = true;
			const endpoint = action === 'resolve' ? 'login_armor_incident_resolve' : 'login_armor_incident_ignore';
			postAction(endpoint, { id: id }).then(function (json) {
				if (json && json.success) {
					toast('Incident ' + (action === 'resolve' ? 'resolved' : 'ignored') + '.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Action failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'subnet-block' || action === 'ip-unblock') {
			const ip = btn.getAttribute('data-la-ip') || '';
			if (!ip) { return; }
			if (action === 'subnet-block' && !window.confirm('Block the /24 subnet containing ' + ip + '?')) { return; }
			if (action === 'ip-unblock'   && !window.confirm('Unblock IP ' + ip + '?')) { return; }
			btn.disabled = true;
			const endpoint = action === 'subnet-block' ? 'login_armor_subnet_block' : 'login_armor_ip_unblock_v2';
			postAction(endpoint, { ip: ip }).then(function (json) {
				if (json && json.success) {
					toast(action === 'subnet-block' ? 'Subnet blocked.' : 'IP unblocked.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Action failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'events-export') {
			// CSV export uses a form POST so the browser handles the download prompt.
			const form = document.createElement('form');
			form.method = 'POST';
			form.action = ajaxUrl;
			form.style.display = 'none';
			function addField(name, value) {
				const i = document.createElement('input');
				i.type = 'hidden';
				i.name = name;
				i.value = value;
				form.appendChild(i);
			}
			addField('action', 'login_armor_events_export');
			addField('nonce', adminNonce);
			addField('status',   btn.getAttribute('data-la-status') || '');
			addField('ip',       btn.getAttribute('data-la-ip') || '');
			addField('username', btn.getAttribute('data-la-username') || '');
			addField('period',   btn.getAttribute('data-la-period') || '');
			document.body.appendChild(form);
			form.submit();
			document.body.removeChild(form);
			return;
		}

		/* ---------- Lot 5 — Hide Login actions ---------- */

		if (action === 'hide-copy') {
			const sel = btn.getAttribute('data-la-copy-target');
			const el  = sel ? document.querySelector(sel) : null;
			if (el && navigator.clipboard) {
				const val = (el.value !== undefined) ? el.value : el.textContent;
				navigator.clipboard.writeText(val).then(function () {
					btn.classList.add('la-lab__btn--copied');
					var origText = btn.textContent;
					btn.textContent = 'Copied!';
					setTimeout(function() {
						btn.classList.remove('la-lab__btn--copied');
						btn.textContent = origText;
					}, 1500);
					toast('Copied.', 'success');
				}).catch(function () {
					toast('Copy failed.', 'error');
				});
			}
			return;
		}

		if (action === 'hide-regenerate') {
			if (!window.confirm('Generate a new URL? Your current URL will stop working immediately. Make sure to bookmark the new one before closing this tab.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_regenerate_slug', {}).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					const slugInput = document.getElementById('la-hide-slug');
					if (slugInput) { slugInput.value = json.data.slug; }
					const urlEl = document.querySelector('[data-la-hide-url]');
					if (urlEl) { urlEl.textContent = json.data.url; }
					toast('Regenerated. New URL emailed to admin.', 'success');
				} else {
					toast('Regenerate failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'hide-save') {
			const hideForm = btn.closest('form');
			if (!hideForm) { return; }
			const slugInput     = hideForm.querySelector('[name="slug"]');
			const typeInput     = hideForm.querySelector('[name="redirect_type"]:checked');
			const urlInput      = hideForm.querySelector('[name="redirect_url"]');
			const payload = {
				slug: slugInput ? slugInput.value : '',
				redirect_type: typeInput ? typeInput.value : 'notfound',
				redirect_url: urlInput ? urlInput.value : ''
			};
			btn.disabled = true;
			postAction('login_armor_save_hide_settings', payload).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					const urlEl = document.querySelector('[data-la-hide-url]');
					if (urlEl) { urlEl.textContent = json.data.url; }
					toast('Hide Login settings saved.', 'success');
					if (window._laStickyHide) { window._laStickyHide(); }
				} else {
					const msg = (json && json.data && json.data.message) ? json.data.message : 'Save failed.';
					toast(msg, 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'hide-reset') {
			if (!window.confirm('Reset Hide Login to defaults? This generates a new random URL and switches the redirect to 404.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_regenerate_slug', {}).then(function (regen) {
				if (!regen || !regen.success) {
					btn.disabled = false;
					toast('Reset failed.', 'error');
					return;
				}
				postAction('login_armor_save_hide_settings', {
					slug: regen.data.slug,
					redirect_type: 'notfound',
					redirect_url: ''
				}).then(function (save) {
					btn.disabled = false;
					if (save && save.success) {
						const slugInput = document.getElementById('la-hide-slug');
						if (slugInput) { slugInput.value = regen.data.slug; }
						const urlEl = document.querySelector('[data-la-hide-url]');
						if (urlEl) { urlEl.textContent = regen.data.url; }
						const radio = document.querySelector('[name="redirect_type"][value="notfound"]');
						if (radio) { radio.checked = true; }
						const urlInput = document.querySelector('[name="redirect_url"]');
						if (urlInput) { urlInput.value = ''; }
						toast('Reset to defaults. New URL emailed to admin.', 'success');
					} else {
						toast('Reset failed.', 'error');
					}
				}).catch(function () {
					btn.disabled = false;
					toast('Network error.', 'error');
				});
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'hide-enable') {
			if (!window.confirm('Enable Hide Login? Your /wp-login.php will return a 404 and /wp-admin will redirect anonymous visitors. Make sure you bookmark the new URL on the next screen.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_enable_hide', {}).then(function (json) {
				if (json && json.success) {
					toast('Hide Login enabled. Bookmark your new URL on the next screen.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Enable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'hide-disable') {
			if (!window.confirm('Disable Hide Login? /wp-login.php will become reachable again at its default location. Your slug is kept so you can re-enable later with one click.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_disable_hide', {}).then(function (json) {
				if (json && json.success) {
					toast('Hide Login disabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Disable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'hide-email') {
			const originalText = btn.textContent;
			btn.disabled = true;
			btn.textContent = 'Sending...';
			postAction('login_armor_email_slug', {}).then(function (json) {
				btn.disabled = false;
				btn.textContent = originalText;
				if (json && json.success) {
					toast('Email sent to ' + (json.data && json.data.to ? json.data.to : 'admin'), 'success');
				} else {
					toast('Email failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				btn.textContent = originalText;
				toast('Network error.', 'error');
			});
			return;
		}

		/* ---------- Lot 5bis — Hardening actions ---------- */

		if (action === 'hardening-save') {
			var hardeningForm = document.querySelector('[data-la-hardening-form]');
			if (!hardeningForm) { return; }
			var checked = hardeningForm.querySelectorAll('input[type="checkbox"]:checked');
			var toggles = [];
			checked.forEach(function (cb) { toggles.push(cb.name); });
			btn.disabled = true;

			var body = new URLSearchParams();
			body.append('action', 'login_armor_save_hardening');
			body.append('nonce', adminNonce);
			toggles.forEach(function (t) { body.append('toggles[]', t); });

			fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			}).then(function (r) { return r.json(); }).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					toast('Hardening settings saved.', 'success');
					if (updateHardeningScoreGlobal) { updateHardeningScoreGlobal(); }
					if (window._laStickyHide) { window._laStickyHide(); }
				} else {
					toast('Save failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		/* ---------- Hardening: toggle card states + score ring ---------- */

		if (action === 'hardening-toggle') {
			// This is handled by the checkbox onchange, not the click listener
			return;
		}

		/* ---------- Lot 6 — Limit Login actions ---------- */

		if (action === 'limit-enable') {
			if (!window.confirm('Enable brute force protection? IPs with too many failed logins will be temporarily locked out.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_enable_limit', {}).then(function (json) {
				if (json && json.success) {
					toast('Brute force protection enabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Enable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'limit-disable') {
			if (!window.confirm('Disable brute force protection? Your site will no longer rate-limit login attempts.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_disable_limit', {}).then(function (json) {
				if (json && json.success) {
					toast('Brute force protection disabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Disable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'limit-add-ip') {
			btn.disabled = true;
			postAction('login_armor_get_current_ip', {}).then(function (json) {
				btn.disabled = false;
				if (json && json.success && json.data && json.data.ip) {
					var textarea = document.querySelector('[data-la-limit-form] textarea[name="whitelist_ips"]');
					if (textarea) {
						var val = textarea.value.trim();
						if (val && val.indexOf(json.data.ip) === -1) {
							textarea.value = val + '\n' + json.data.ip;
						} else if (!val) {
							textarea.value = json.data.ip;
						}
						if (typeof window._laStickyShow === 'function') { window._laStickyShow(); }
						toast('IP ' + json.data.ip + ' added.', 'success');
					}
				} else {
					toast('Could not detect IP.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'limit-recommend' || action === 'limit-reset') {
			if (action === 'limit-reset' && !window.confirm('Reset all brute force settings to defaults?')) {
				return;
			}
			var defaults = { allowed_retries: 4, lockout_duration: 20, max_lockouts: 4, long_duration: 24, valid_duration: 24 };
			var limitFormAction = document.querySelector('[data-la-limit-form]');
			if (limitFormAction) {
				Object.keys(defaults).forEach(function (key) {
					var input = limitFormAction.querySelector('[name="' + key + '"]');
					if (input) { input.value = defaults[key]; }
				});
				var thresholdInput = limitFormAction.querySelector('[name="notify_threshold"]');
				if (thresholdInput) { thresholdInput.value = 5; }
				if (typeof window._laUpdateLimitSummary === 'function') { window._laUpdateLimitSummary(); }
				if (typeof window._laStickyShow === 'function') { window._laStickyShow(); }
			}
			toast(action === 'limit-recommend' ? 'Recommended values applied.' : 'Defaults restored.', 'success');
			return;
		}

		/* ---------- Lot 6 — Detection & Logs actions ---------- */

		if (action === 'detection-enable') {
			btn.disabled = true;
			postAction('login_armor_enable_detection', {}).then(function (json) {
				if (json && json.success) {
					toast('Detection & logs enabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Enable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'detection-disable') {
			if (!window.confirm('Disable detection & logging? Login attempts will no longer be recorded.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_disable_detection', {}).then(function (json) {
				if (json && json.success) {
					toast('Detection & logs disabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Disable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'detection-purge') {
			var retentionSelect = document.querySelector('[data-la-detection-form] select[name="retention_days"]');
			var days = retentionSelect ? retentionSelect.value : '90';
			if (!window.confirm('Delete all logs and incidents older than ' + days + ' days? This cannot be undone.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_purge_logs_manual', {}).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					toast('Purged ' + (json.data.deleted || 0) + ' old records.', 'success');
				} else {
					toast('Purge failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		/* ---------- Lot 9 — Activity Log actions ---------- */

		if (action === 'activity-enable') {
			btn.disabled = true;
			postAction('login_armor_enable_activity', {}).then(function (json) {
				if (json && json.success) {
					toast('Activity logging enabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Enable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'activity-disable') {
			if (!window.confirm('Disable activity logging? Existing logs will be preserved.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_disable_activity', {}).then(function (json) {
				if (json && json.success) {
					toast('Activity logging disabled.', 'success');
					setTimeout(function () { window.location.reload(); }, 600);
				} else {
					btn.disabled = false;
					toast('Disable failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'activity-purge') {
			var actRetSelect = document.querySelector('[data-la-activity-form] select[name="activity_retention"]');
			var actDays = actRetSelect ? actRetSelect.value : '90';
			if (!window.confirm('Delete all activity logs older than ' + actDays + ' days? This cannot be undone.')) {
				return;
			}
			btn.disabled = true;
			postAction('login_armor_purge_activity', {}).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					toast('Purged ' + (json.data.deleted || 0) + ' old activity records.', 'success');
				} else {
					toast('Purge failed.', 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		if (action === 'notif-test') {
			btn.disabled = true;
			var resultEl = document.querySelector('[data-la-notif-test-result]');
			if (resultEl) { resultEl.textContent = ''; resultEl.className = 'la-notif-test-result'; }
			postAction('login_armor_test_notification', {}).then(function (json) {
				btn.disabled = false;
				if (json && json.success) {
					if (resultEl) { resultEl.textContent = json.data.message; resultEl.className = 'la-notif-test-result la-notif-test-result--ok'; }
					toast('Test notification sent.', 'success');
				} else {
					var msg = (json && json.data && json.data.message) ? json.data.message : 'Test failed.';
					if (resultEl) { resultEl.textContent = msg; resultEl.className = 'la-notif-test-result la-notif-test-result--err'; }
					toast(msg, 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}

		/* ---------- Sticky bar actions ---------- */

		if (action === 'discard') {
			window.location.reload();
			return;
		}

		if (action === 'save-all') {
			btn.disabled = true;
			var promises = [];

			// Save Hide Login settings if the form exists
			var hideForm = document.querySelector('[data-la-hide-form]');
			if (hideForm) {
				var slugInput     = hideForm.querySelector('[name="slug"]');
				var typeInput     = hideForm.querySelector('[name="redirect_type"]:checked');
				var urlInput      = hideForm.querySelector('[name="redirect_url"]');
				promises.push(postAction('login_armor_save_hide_settings', {
					slug: slugInput ? slugInput.value : '',
					redirect_type: typeInput ? typeInput.value : 'notfound',
					redirect_url: urlInput ? urlInput.value : ''
				}));
			}

			// Save Hardening toggles
			var hardeningForm = document.querySelector('[data-la-hardening-form]');
			if (hardeningForm) {
				var checked = hardeningForm.querySelectorAll('input[type="checkbox"]:checked');
				var toggles = [];
				checked.forEach(function (cb) { toggles.push(cb.name); });
				var hBody = new URLSearchParams();
				hBody.append('action', 'login_armor_save_hardening');
				hBody.append('nonce', adminNonce);
				toggles.forEach(function (t) { hBody.append('toggles[]', t); });
				promises.push(
					fetch(ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
						body: hBody.toString()
					}).then(function (r) { return r.json(); })
				);
			}

			// Save Limit Login settings if the form exists
			var limitForm = document.querySelector('[data-la-limit-form]');
			if (limitForm) {
				var limitPayload = {};
				['allowed_retries', 'lockout_duration', 'max_lockouts', 'long_duration', 'valid_duration', 'notify_threshold'].forEach(function (name) {
					var el = limitForm.querySelector('[name="' + name + '"]');
					if (el) { limitPayload[name] = el.value; }
				});
				var emailEl = limitForm.querySelector('[name="notify_email"]');
				if (emailEl) { limitPayload.notify_email = emailEl.value; }
				var whitelistEl = limitForm.querySelector('[name="whitelist_ips"]');
				if (whitelistEl) { limitPayload.whitelist_ips = whitelistEl.value; }
				var ipMethodEl = limitForm.querySelector('[name="ip_method"]');
				if (ipMethodEl) { limitPayload.ip_method = ipMethodEl.value; }
				promises.push(postAction('login_armor_save_limit_settings', limitPayload));
			}

			// Save Detection & Logs settings if the form exists
			var detectionForm = document.querySelector('[data-la-detection-form]');
			if (detectionForm) {
				var retSelect = detectionForm.querySelector('[name="retention_days"]');
				var autoPurge = detectionForm.querySelector('[name="auto_purge"]');
				promises.push(postAction('login_armor_save_detection_settings', {
					retention_days: retSelect ? retSelect.value : '90',
					auto_purge: autoPurge && autoPurge.checked ? '1' : '0'
				}));
			}

			// Save Activity Log settings if the form exists
			var activityForm = document.querySelector('[data-la-activity-form]');
			if (activityForm) {
				var actRetention = activityForm.querySelector('[name="activity_retention"]');
				promises.push(postAction('login_armor_save_activity_settings', {
					activity_retention: actRetention ? actRetention.value : '90'
				}));
			}

			// Save Notifications settings if the form exists
			var notifForm = document.querySelector('[data-la-notifications-form]');
			if (notifForm) {
				var notifPayload = {};
				var channelEl = notifForm.querySelector('[name="notif_channel"]');
				var urlEl = notifForm.querySelector('[name="notif_webhook_url"]');
				var emailEl = notifForm.querySelector('[name="notif_email_to"]');
				var sevEl = notifForm.querySelector('[name="notif_min_severity"]');
				var rateEl = notifForm.querySelector('[name="notif_rate_limit"]');
				if (channelEl) { notifPayload.notif_channel = channelEl.value; }
				// Send email address OR webhook URL in the same backend field.
				if (channelEl && channelEl.value === 'email') {
					notifPayload.notif_webhook_url = emailEl ? emailEl.value : '';
				} else if (urlEl) {
					notifPayload.notif_webhook_url = urlEl.value;
				}
				if (sevEl) { notifPayload.notif_min_severity = sevEl.value; }
				if (rateEl) { notifPayload.notif_rate_limit = rateEl.value; }
				promises.push(postAction('login_armor_save_notifications', notifPayload));
			}

			Promise.all(promises).then(function (results) {
				btn.disabled = false;
				var allOk = results.every(function (r) { return r && r.success; });
				if (allOk) {
					toast('All changes saved.', 'success');
					if (updateHardeningScoreGlobal) { updateHardeningScoreGlobal(); }
					if (window._laStickyHide) { window._laStickyHide(); }
					// Update the URL preview after saving hide settings
					for (var i = 0; i < results.length; i++) {
						if (results[i] && results[i].data && results[i].data.url) {
							var urlEl = document.querySelector('[data-la-hide-url]');
							if (urlEl) {
								urlEl.textContent = results[i].data.url;
								urlEl.href = results[i].data.url;
							}
							break;
						}
					}
				} else {
					// Extract error message from first failed result
					var errMsg = 'Some settings failed to save.';
					for (var i = 0; i < results.length; i++) {
						if (results[i] && !results[i].success && results[i].data && results[i].data.message) {
							errMsg = results[i].data.message;
							break;
						}
					}
					toast(errMsg, 'error');
				}
			}).catch(function () {
				btn.disabled = false;
				toast('Network error.', 'error');
			});
			return;
		}
	});
	/* ---------- Score ring (Hardening section) ---------- */
	(function initScoreRing() {
		var scoreCircle = document.getElementById('la-score-circle');
		var scoreValue = document.getElementById('la-score-value');
		if (!scoreCircle || !scoreValue) { return; }

		function updateHardeningScore() {
			var toggles = document.querySelectorAll('[data-la-toggle]');
			var checked = document.querySelectorAll('[data-la-toggle] input[type="checkbox"]:checked');
			var total = toggles.length;
			var on = checked.length;
			if (total === 0) { return; }

			var pct = Math.round((on / total) * 100);
			var circumference = 283;
			var offset = circumference - (circumference * pct / 100);
			scoreCircle.style.strokeDashoffset = offset;

			// Animate the number
			var current = parseInt(scoreValue.textContent, 10) || 0;
			var range = pct - current;
			var startTime = performance.now();
			var duration = 500;

			function step(now) {
				var elapsed = now - startTime;
				var progress = Math.min(elapsed / duration, 1);
				var eased = 1 - Math.pow(1 - progress, 3);
				scoreValue.textContent = Math.round(current + range * eased) + '%';
				if (progress < 1) { requestAnimationFrame(step); }
			}
			requestAnimationFrame(step);
		}

		// Expose for use from the hardening-save handler
		updateHardeningScoreGlobal = updateHardeningScore;

		// Listen for toggle changes
		document.querySelectorAll('[data-la-toggle] input[type="checkbox"]').forEach(function(cb) {
			cb.addEventListener('change', function() {
				var card = this.closest('[data-la-toggle]');
				if (card) {
					card.classList.toggle('la-harden-card--on', this.checked);
					card.classList.toggle('la-harden-card--off', !this.checked);
				}
				updateHardeningScore();
			});
		});

		// Initial render
		updateHardeningScore();

		// "Apply recommended defaults" button — sets EXACTLY the 7 recommended toggles.
		var defaultsBtn = document.querySelector('[data-la-hardening-defaults]');
		var defaultsHint = document.querySelector('.la-hardening-defaults__hint');
		if (defaultsBtn) {
			var recommendedKeys = [
				'disable_xmlrpc', 'disable_file_editor', 'hide_wp_version',
				'mask_login_errors', 'block_php_uploads', 'prevent_author_enum',
				'disable_directory_listing'
			];

			function isRecommendedState() {
				var allBoxes = document.querySelectorAll('[data-la-hardening-form] input[type="checkbox"]');
				var ok = true;
				allBoxes.forEach(function (cb) {
					var isRec = recommendedKeys.indexOf(cb.name) !== -1;
					if (isRec && !cb.checked) { ok = false; }
					if (!isRec && cb.checked) { ok = false; }
				});
				return ok;
			}

			function updateDefaultsHint() {
				if (!defaultsHint) { return; }
				if (isRecommendedState()) {
					defaultsHint.textContent = '7 recommended defaults active.';
				} else {
					defaultsHint.textContent = 'Enables the 7 most common security toggles at once.';
				}
			}

			// Update hint on page load and on any toggle change
			updateDefaultsHint();
			document.querySelectorAll('[data-la-hardening-form] input[type="checkbox"]').forEach(function (cb) {
				cb.addEventListener('change', updateDefaultsHint);
			});

			defaultsBtn.addEventListener('click', function() {
				if (isRecommendedState()) {
					toast('All 7 recommended defaults are already active.', 'success');
					return;
				}

				// Enable recommended, disable non-recommended
				var allBoxes = document.querySelectorAll('[data-la-hardening-form] input[type="checkbox"]');
				allBoxes.forEach(function (cb) {
					var isRec = recommendedKeys.indexOf(cb.name) !== -1;
					var shouldBeOn = isRec;
					if (cb.checked !== shouldBeOn) {
						cb.checked = shouldBeOn;
						var card = cb.closest('[data-la-toggle]');
						if (card) {
							if (shouldBeOn) {
								card.classList.add('la-harden-card--on');
								card.classList.remove('la-harden-card--off');
							} else {
								card.classList.add('la-harden-card--off');
								card.classList.remove('la-harden-card--on');
							}
						}
						cb.dispatchEvent(new Event('change', { bubbles: true }));
					}
				});
				updateHardeningScore();
				updateDefaultsHint();
			});
		}
	})();

	/* ---------- Slug input: real-time normalization ---------- */
	(function initSlugNormalize() {
		var slugInput = document.getElementById('la-hide-slug');
		if (!slugInput) { return; }

		function normalizeSlug(value, trim) {
			var out = value
				.normalize('NFD').replace(/[\u0300-\u036f]/g, '')  // strip accents
				.toLowerCase()
				.replace(/\s+/g, '-')              // spaces → hyphens
				.replace(/[^a-z0-9\-]/g, '')       // keep only a-z, 0-9, hyphens
				.replace(/-{2,}/g, '-');            // collapse multiple hyphens
			if (trim) {
				out = out.replace(/^-|-$/g, '');    // trim leading/trailing hyphens
			}
			return out;
		}

		// While typing: normalize but keep trailing hyphen so user can type "my-slug"
		slugInput.addEventListener('input', function () {
			var raw = this.value;
			var normalized = normalizeSlug(raw, false);
			if (normalized !== raw) {
				var pos = this.selectionStart;
				var diff = raw.length - normalized.length;
				this.value = normalized;
				this.setSelectionRange(Math.max(0, pos - diff), Math.max(0, pos - diff));
			}
		});

		// On blur: trim leading/trailing hyphens
		slugInput.addEventListener('blur', function () {
			this.value = normalizeSlug(this.value, true);
		});
	})();

	/* ---------- Radio card selection (Hide Login redirect type) ---------- */
	document.querySelectorAll('.la-radio-opt').forEach(function(card) {
		card.addEventListener('click', function() {
			document.querySelectorAll('.la-radio-opt').forEach(function(c) {
				c.classList.remove('la-radio-opt--active');
			});
			this.classList.add('la-radio-opt--active');
			// Sync the hidden radio input
			var radio = this.querySelector('input[type="radio"]');
			if (radio) {
				radio.checked = true;
				// Update the redirect note text
				var noteEl = document.querySelector('[data-la-redirect-note]');
				if (noteEl) {
					noteEl.textContent = radio.value === 'url'
						? noteEl.getAttribute('data-note-url')
						: noteEl.getAttribute('data-note-404');
				}
			}
		});
	});

	/* ---------- Sticky bar dirty state tracking ---------- */
	(function initStickyBar() {
		var stickyBar = document.querySelector('[data-la-sticky-bar]');
		if (!stickyBar) { return; }

		function showBar() {
			stickyBar.classList.add('la-sticky-bar--visible');
		}

		function hideBar() {
			stickyBar.classList.remove('la-sticky-bar--visible');
		}

		// Track changes on all Settings tab inputs
		var settingsInputs = document.querySelectorAll(
			'[data-la-hide-form] input, [data-la-hide-form] select, ' +
			'[data-la-hardening-form] input, ' +
			'[data-la-limit-form] input, [data-la-limit-form] textarea, ' +
			'[data-la-detection-form] select, [data-la-detection-form] input, ' +
			'[data-la-activity-form] select, ' +
			'[data-la-notifications-form] select, [data-la-notifications-form] input'
		);
		settingsInputs.forEach(function(input) {
			input.addEventListener('change', showBar);
			input.addEventListener('input', showBar);
		});

		// Radio cards also trigger dirty state
		document.querySelectorAll('.la-radio-opt').forEach(function(card) {
			card.addEventListener('click', showBar);
		});

		// Expose showBar and hideBar so actions can call them
		window._laStickyShow = showBar;
		window._laStickyHide = hideBar;
	})();

	/* ---------- Limit Login summary (Lot 6) ---------- */
	(function initLimitSummary() {
		var summaryEl = document.querySelector('[data-la-limit-summary]');
		if (!summaryEl) { return; }
		var form = document.querySelector('[data-la-limit-form]');
		if (!form) { return; }

		function updateLimitSummary() {
			var retries  = form.querySelector('[name="allowed_retries"]');
			var lockout  = form.querySelector('[name="lockout_duration"]');
			var maxLock  = form.querySelector('[name="max_lockouts"]');
			var longDur  = form.querySelector('[name="long_duration"]');
			var validDur = form.querySelector('[name="valid_duration"]');
			if (!retries || !lockout || !maxLock || !longDur || !validDur) { return; }

			summaryEl.innerHTML =
				'After <strong>' + (parseInt(retries.value, 10) || 4) + '</strong> failed attempts, the IP is locked for <strong>' +
				(parseInt(lockout.value, 10) || 20) + ' minutes</strong>. After <strong>' +
				(parseInt(maxLock.value, 10) || 4) + '</strong> lockouts within <strong>' +
				(parseInt(validDur.value, 10) || 24) + ' hours</strong>, the ban extends to <strong>' +
				(parseInt(longDur.value, 10) || 24) + ' hours</strong>. Failed attempts reset after <strong>' +
				(parseInt(validDur.value, 10) || 24) + ' hours</strong> of inactivity.';
		}

		// Expose globally for the recommend/reset handlers
		window._laUpdateLimitSummary = updateLimitSummary;

		// Listen for input changes
		form.querySelectorAll('input[type="number"]').forEach(function (input) {
			input.addEventListener('input', updateLimitSummary);
		});

		// Initial render
		updateLimitSummary();
	})();

	/* ---------- Collapsible settings sections ---------- */
	(function initCollapsibleSections() {
		if (activeTab !== 'settings') { return; }

		var sections = document.querySelectorAll('.la-card--section[data-la-section]');
		if (!sections.length) { return; }

		var STORAGE_KEY = 'la_collapsed_sections';

		function getSavedState() {
			try {
				var raw = sessionStorage.getItem(STORAGE_KEY);
				return raw ? JSON.parse(raw) : null;
			} catch (e) { return null; }
		}

		function saveState() {
			var state = {};
			sections.forEach(function (s) {
				var name = s.getAttribute('data-la-section');
				if (name) { state[name] = s.classList.contains('la-collapsed'); }
			});
			try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) { /* noop */ }
		}

		// Inject chevron into each card header
		var chevronSvg = '<svg class="la-card-header__chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>';

		var saved = getSavedState();

		sections.forEach(function (section) {
			var header = section.querySelector('.la-card-header');
			if (!header) { return; }

			// Chevron always last in the header (after Disable button if present)
			header.insertAdjacentHTML('beforeend', chevronSvg);

			var sectionName = section.getAttribute('data-la-section');

			// Restore saved state, or default: hide-login open, others collapsed
			if (saved && saved.hasOwnProperty(sectionName)) {
				if (saved[sectionName]) { section.classList.add('la-collapsed'); }
			} else if (sectionName !== 'hide-login') {
				section.classList.add('la-collapsed');
			}

			// Toggle on header click — persist state
			header.addEventListener('click', function (e) {
				// Don't toggle if clicking a button inside the header (disable/enable)
				if (e.target.closest('button')) { return; }
				section.classList.toggle('la-collapsed');
				saveState();
			});
		});
	})();

	/* ---------- Scroll to section from URL hash or ?section= param ---------- */
	(function initScrollToSection() {
		var hash = window.location.hash.replace('#', '');
		if (!hash) {
			var params = new URLSearchParams(window.location.search);
			hash = params.get('section') || '';
		}
		if (!hash) { return; }
		var section = document.querySelector('[data-la-section="' + hash + '"]');
		if (section) {
			// Expand the target section if collapsed
			section.classList.remove('la-collapsed');
			setTimeout(function () {
				section.scrollIntoView({ behavior: 'smooth', block: 'start' });
				section.classList.add('la-highlight');
			}, 300);
		}
	})();

	/* ---------- Notifications: channel enable/disable toggle ---------- */
	(function initNotifToggle() {
		var channelSelect = document.querySelector('[data-la-notif-channel-select]');
		if (!channelSelect) { return; }

		var emailField   = document.querySelector('[data-la-notif-email-field]');
		var webhookField = document.querySelector('[data-la-notif-webhook-field]');

		function toggleNotifFields() {
			var value      = channelSelect.value;
			var isDisabled = value === 'disabled';
			var isEmail    = value === 'email';

			// Disable all fields when disabled.
			var fields = document.querySelectorAll('[data-la-notif-field] input, [data-la-notif-field] select, [data-la-notif-field] button');
			fields.forEach(function (el) {
				el.disabled = isDisabled;
			});

			// Show/hide email vs webhook field.
			if (emailField)   { emailField.style.display   = isEmail && !isDisabled ? '' : 'none'; }
			if (webhookField) { webhookField.style.display  = !isEmail && !isDisabled ? '' : 'none'; }
		}

		channelSelect.addEventListener('change', toggleNotifFields);
		toggleNotifFields(); // Initial state.
	})();
})();
