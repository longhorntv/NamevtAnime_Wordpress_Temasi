(function () {
	'use strict';
	document.addEventListener('DOMContentLoaded', function () {
		var page = document.querySelector('[data-nva-profile-page]'); if (!page) { return; }
		var tabs = Array.from(page.querySelectorAll('[data-nva-profile-tab]'));
		var hashToTab = { '#ayarlar': 'settings', '#gizlilik': 'privacy' };
		var tabToHash = { settings: '#ayarlar', privacy: '#gizlilik' };
		function show(key, updateHash) {
			if (!tabs.some(function (tab) { return tab.dataset.nvaProfileTab === key; })) { key = 'favorites'; }
			tabs.forEach(function (tab) { var active = tab.dataset.nvaProfileTab === key; tab.classList.toggle('is-active', active); tab.setAttribute('aria-selected', active ? 'true' : 'false'); tab.tabIndex = active ? 0 : -1; });
			page.querySelectorAll('[data-nva-profile-panel]').forEach(function (panel) { var active = panel.dataset.nvaProfilePanel === key; panel.hidden = !active; panel.classList.toggle('is-active', active); });
			if (updateHash && window.history && window.history.replaceState) {
				window.history.replaceState(null, '', window.location.pathname + window.location.search + (tabToHash[key] || ''));
			}
		}
		tabs.forEach(function (tab, index) { tab.addEventListener('click', function () { show(tab.dataset.nvaProfileTab, true); }); tab.addEventListener('keydown', function (event) { var forward = event.key === 'ArrowRight' || event.key === 'ArrowDown'; var backward = event.key === 'ArrowLeft' || event.key === 'ArrowUp'; if (forward || backward || event.key === 'Home' || event.key === 'End') { event.preventDefault(); var next = event.key === 'Home' ? 0 : (event.key === 'End' ? tabs.length - 1 : (index + (forward ? 1 : -1) + tabs.length) % tabs.length); tabs[next].focus(); show(tabs[next].dataset.nvaProfileTab, true); } }); });
		window.addEventListener('hashchange', function () { show(hashToTab[window.location.hash] || 'favorites', false); });
		show(hashToTab[window.location.hash] || 'favorites', false);

		function idsFor(key) {
			var state = NVAApp.library.state;
			if (key === 'history') { return (state.history || []).map(function (item) { return Number(item.episode_id); }).filter(Boolean); }
			return Array.isArray(state[key]) ? state[key] : [];
		}
		function updateCounts() { ['favorites', 'watchlist', 'watched', 'history'].forEach(function (key) { var badge = page.querySelector('[data-nva-profile-count="' + key + '"]'); if (badge) { badge.textContent = idsFor(key).length; } }); }
		function emptyMarkup() { return '<div class="nva-empty-state"><h3>Bu liste henüz boş</h3><p>İçerik kartlarındaki liste düğmelerini kullandığınızda burada görünür.</p></div>'; }
		function loadLocalLists() {
			if (NVATheme.loggedIn) { updateCounts(); return; }
			['favorites', 'watchlist', 'watched', 'history'].forEach(function (key) { var ids = idsFor(key); var container = page.querySelector('[data-nva-profile-cards="' + key + '"]'); if (!container || !ids.length) { if (container) { container.innerHTML = emptyMarkup(); } return; } NVAApp.request('nva_public_cards', { ids: JSON.stringify(ids) }).then(function (result) { container.innerHTML = result.cards || emptyMarkup(); NVAApp.update(); }); });
			updateCounts();
		}

		page.querySelectorAll('[data-nva-clear-list]').forEach(function (button) { button.addEventListener('click', function () { var key = button.dataset.nvaClearList; if (!window.confirm('Bu listeyi tamamen temizlemek istediğinizden emin misiniz?')) { return; } NVAApp.library.clear(key); var container = page.querySelector('[data-nva-profile-cards="' + key + '"]'); if (container) { container.innerHTML = emptyMarkup(); } updateCounts(); if (NVATheme.loggedIn) { NVAApp.request('nva_user_library', { list: key, clear: '1' }).then(function (result) { NVAApp.toast(result.message); }).catch(function (error) { NVAApp.toast(error.message, 'error'); }); } }); });

		var accountForm = page.querySelector('[data-nva-account-form]');
		if (accountForm) {
			accountForm.addEventListener('submit', function (event) {
				event.preventDefault();
				if (!accountForm.reportValidity()) { return; }
				var submit = accountForm.querySelector('[data-nva-account-submit]');
				var status = accountForm.querySelector('[data-nva-account-status]');
				var data = { nonce: NVATheme.accountNonce };
				new FormData(accountForm).forEach(function (value, key) { data[key] = value; });
				if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
				if (status) { status.hidden = true; status.className = 'nva-form-status'; }
				NVAApp.request('nva_update_account', data).then(function (result) {
					page.querySelectorAll('[data-nva-profile-name],[data-nva-account-name]').forEach(function (element) { element.textContent = result.displayName; });
					['current_password', 'new_password', 'confirm_password'].forEach(function (name) { var field = accountForm.elements[name]; if (field) { field.value = ''; } });
					if (status) { status.textContent = result.message; status.classList.add('is-success'); status.hidden = false; }
					NVAApp.toast(result.message);
				}).catch(function (error) {
					if (status) { status.textContent = error.message; status.classList.add('is-error'); status.hidden = false; }
					NVAApp.toast(error.message, 'error');
				}).finally(function () { if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); } });
			});
		}

		page.querySelector('[data-nva-clear-local]')?.addEventListener('click', function () { if (window.confirm('Bu tarayıcıdaki tüm Namevt izleme verileri silinsin mi?')) { NVAApp.library.reset(); updateCounts(); page.querySelectorAll('[data-nva-profile-cards]').forEach(function (container) { container.innerHTML = emptyMarkup(); }); NVAApp.toast('Yerel veriler temizlendi.'); } });
		document.addEventListener('nva:library-change', updateCounts); loadLocalLists();
	});
})();
