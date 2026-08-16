(function () {
	'use strict';
	document.addEventListener('DOMContentLoaded', function () {
		var form = document.querySelector('[data-nva-filter-form]');
		var grid = document.querySelector('[data-nva-results-grid]');
		var count = document.querySelector('[data-nva-results-count]');
		var pagination = document.querySelector('[data-nva-pagination]');
		var panel = document.querySelector('[data-nva-filter-panel]');
		if (!form || !grid) { return; }
		var timer;
		var controller;

		function urlFromForm(page) {
			var url = new URL(form.action, window.location.origin);
			new FormData(form).forEach(function (value, key) { if (String(value).trim()) { url.searchParams.set(key, value); } });
			if (page > 1) { url.searchParams.set('paged', String(page)); }
			return url;
		}

		function syncFormFromUrl() {
			var params = new URLSearchParams(window.location.search);
			Array.from(form.elements).forEach(function (control) { if (control.name) { control.value = params.get(control.name) || ''; } });
		}

		function fetchResults(page, push) {
			var url = urlFromForm(page || 1);
			if (controller) { controller.abort(); }
			controller = new AbortController();
			grid.setAttribute('aria-busy', 'true'); grid.classList.add('is-loading');
			var data = Object.fromEntries(new FormData(form).entries()); data.paged = page || 1;
			NVAApp.request('nva_filter_anime', data, controller.signal).then(function (result) {
				grid.innerHTML = result.cards; if (pagination) { pagination.innerHTML = result.pagination || ''; }
				if (count) { count.innerHTML = '<strong>' + Number(result.count).toLocaleString('tr-TR') + '</strong> anime bulundu'; }
				if (push !== false) { window.history.pushState({}, '', url); }
				NVAApp.update();
				if (window.innerWidth < 960) { closePanel(); }
			}).catch(function (error) { if (error.name !== 'AbortError') { NVAApp.toast(error.message, 'error'); } }).finally(function () { grid.setAttribute('aria-busy', 'false'); grid.classList.remove('is-loading'); });
		}

		form.addEventListener('submit', function (event) { event.preventDefault(); fetchResults(1, true); });
		form.querySelectorAll('select').forEach(function (select) { select.addEventListener('change', function () { fetchResults(1, true); }); });
		var search = form.querySelector('input[type="search"]');
		if (search) { search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { fetchResults(1, true); }, 450); }); }

		document.addEventListener('click', function (event) {
			var link = event.target.closest('[data-nva-pagination] a');
			if (link) {
				event.preventDefault(); var href = new URL(link.href); var match = href.pathname.match(/sayfa\/(\d+)/); fetchResults(Number(href.searchParams.get('paged') || (match && match[1]) || 1), true); window.scrollTo({ top: grid.getBoundingClientRect().top + window.scrollY - 130, behavior: 'smooth' }); return;
			}
			var remove = event.target.closest('[data-nva-remove-filter]');
			if (remove) { var field = form.elements[remove.dataset.nvaRemoveFilter]; if (field) { field.value = ''; fetchResults(1, true); remove.remove(); } }
		});

		function openPanel() { if (!panel) { return; } panel.classList.add('is-open'); document.body.classList.add('nva-filter-open'); document.querySelector('[data-nva-filter-toggle]')?.setAttribute('aria-expanded', 'true'); }
		function closePanel() { if (!panel) { return; } panel.classList.remove('is-open'); document.body.classList.remove('nva-filter-open'); document.querySelector('[data-nva-filter-toggle]')?.setAttribute('aria-expanded', 'false'); }
		document.querySelector('[data-nva-filter-toggle]')?.addEventListener('click', openPanel); document.querySelector('[data-nva-filter-close]')?.addEventListener('click', closePanel);
		window.addEventListener('popstate', function () { syncFormFromUrl(); fetchResults(Number(new URLSearchParams(location.search).get('paged') || 1), false); });
	});
})();

