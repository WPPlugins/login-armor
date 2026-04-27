/**
 * LoginArmor — Activation modal handler.
 *
 * Drives the Hide Login activation warning modal that appears on any
 * wp-admin page after first enable (until user acknowledges).
 *
 * @package LoginArmor
 * @since   2.0.0
 */
(function () {
	'use strict';

	var modal = document.querySelector('[data-la-activation-modal]');
	if (!modal) { return; }

	var ajax  = modal.getAttribute('data-la-ajax');
	var nonce = modal.getAttribute('data-la-nonce');

	function post(action, cb) {
		var b = new URLSearchParams();
		b.append('action', action);
		b.append('nonce', nonce);
		fetch(ajax, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: b.toString()
		}).then(function (r) { return r.json(); }).then(cb).catch(function () {});
	}

	modal.addEventListener('click', function (e) {
		var t = e.target.closest('[data-la-action]');
		if (!t) { return; }
		var a = t.getAttribute('data-la-action');

		if (a === 'activation-close') {
			modal.remove();
			return;
		}

		if (a === 'activation-ack') {
			post('login_armor_ack_activation', function () { modal.remove(); });
			return;
		}

		if (a === 'activation-email') {
			t.disabled = true;
			t.textContent = 'Sending...';
			post('login_armor_email_slug', function (r) {
				t.textContent = (r && r.success) ? 'Sent \u2713' : 'Failed';
			});
		}

		if (a === 'activation-copy') {
			var sel = t.getAttribute('data-la-copy-target');
			var el  = modal.querySelector(sel);
			if (el && navigator.clipboard) {
				navigator.clipboard.writeText(el.textContent).then(function () {
					t.textContent = 'Copied \u2713';
				});
			}
		}
	});
})();
