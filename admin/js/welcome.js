(function () {
	'use strict';

	var overlay = document.getElementById('prc-welcome-overlay');
	if (!overlay || typeof prcWelcome === 'undefined') {
		return;
	}

	document.body.classList.add('prc-welcome-open');

	function dismissModal() {
		var formData = new FormData();
		formData.append('action', 'prc_dismiss_welcome');
		formData.append('nonce', prcWelcome.nonce);

		fetch(prcWelcome.ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		}).finally(function () {
			overlay.remove();
			document.body.classList.remove('prc-welcome-open');
		});
	}

	overlay.querySelector('.prc-welcome-close').addEventListener('click', dismissModal);
	overlay.querySelector('.prc-welcome-dismiss').addEventListener('click', dismissModal);

	overlay.addEventListener('click', function (e) {
		if (e.target === overlay) {
			dismissModal();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			dismissModal();
		}
	});
})();
