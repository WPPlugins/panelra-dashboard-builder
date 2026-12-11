/* Open a separate preview request: never submit the Settings API form. */
(function () {
	'use strict';
	const link = document.getElementById('pnlrdb-maintenance-preview');
	if (!link) return;
	const settings = link.closest('form');
	if (!settings) return;

	link.addEventListener('click', function (event) {
		if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
		const url = new URL(link.href);
		const form = document.createElement('form');
		form.method = 'post';
		form.action = url.origin + url.pathname;
		form.target = '_blank';
		form.setAttribute('rel', 'noopener');
		form.hidden = true;

		function add(name, value) {
			const input = document.createElement('input');
			input.type = 'hidden';
			input.name = name;
			input.value = value;
			form.appendChild(input);
		}

		add('action', 'pnlrdb_maintenance_preview');
		add('_wpnonce', url.searchParams.get('_wpnonce') || '');
		add('pnlrdb_maintenance_preview_draft', '1');
		['title', 'message', 'animated', 'branding'].forEach(function (key) {
			const name = 'pnlrdb_maintenance_' + key;
			const input = settings.elements.namedItem(name);
			if (input) add(name, input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value);
		});
		event.preventDefault();
		document.body.appendChild(form);
		form.submit();
		form.remove();
	});
}());
