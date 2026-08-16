(function () {
	'use strict';

	var STORAGE_KEY = 'nva-library-v1';
	var DEFAULT_STATE = { version: 1, favorites: [], watchlist: [], watched: [], progress: {}, history: [], ratings: {} };

	function cloneDefault() {
		return JSON.parse(JSON.stringify(DEFAULT_STATE));
	}

	function safeParse(value, fallback) {
		try {
			return JSON.parse(value);
		} catch (error) {
			return fallback;
		}
	}

	function safeStorageGet(key) {
		try { return localStorage.getItem(key); } catch (error) { return null; }
	}

	function uniqueIds(items) {
		return Array.from(new Set((Array.isArray(items) ? items : []).map(Number).filter(function (id) { return id > 0; })));
	}

	function normalizeState(input) {
		var state = cloneDefault();
		if (!input || typeof input !== 'object') {
			return state;
		}
		['favorites', 'watchlist', 'watched'].forEach(function (key) { state[key] = uniqueIds(input[key]); });
		state.progress = input.progress && typeof input.progress === 'object' ? input.progress : {};
		state.history = Array.isArray(input.history) ? input.history.slice(0, 500) : [];
		state.ratings = input.ratings && typeof input.ratings === 'object' ? input.ratings : {};
		return state;
	}

	var library = {
		state: normalizeState(safeParse(safeStorageGet(STORAGE_KEY), null)),
		read: function () { return this.state; },
		write: function () {
			try { localStorage.setItem(STORAGE_KEY, JSON.stringify(this.state)); } catch (error) { /* Private mode may block storage. */ }
			document.dispatchEvent(new CustomEvent('nva:library-change', { detail: this.state }));
		},
		merge: function (incoming) {
			var normalized = normalizeState(incoming);
			var current = this.state;
			['favorites', 'watchlist', 'watched'].forEach(function (key) { current[key] = uniqueIds(current[key].concat(normalized[key])); });
			Object.keys(normalized.progress).forEach(function (id) {
				var remote = normalized.progress[id];
				var local = current.progress[id];
				if (!local || Number(remote.updated || 0) >= Number(local.updated || 0)) { current.progress[id] = remote; }
			});
			current.history = normalized.history.length ? normalized.history : current.history;
			current.ratings = Object.assign({}, current.ratings, normalized.ratings);
			this.write();
			return current;
		},
		toggle: function (list, id, forced) {
			id = Number(id);
			if (!['favorites', 'watchlist', 'watched'].includes(list) || !id) { return false; }
			var items = uniqueIds(this.state[list]);
			var active = typeof forced === 'boolean' ? forced : !items.includes(id);
			this.state[list] = active ? uniqueIds(items.concat([id])) : items.filter(function (item) { return item !== id; });
			this.write();
			return active;
		},
		clear: function (list) {
			if (Array.isArray(this.state[list])) { this.state[list] = []; }
			if (list === 'history' || list === 'progress') { this.state[list] = list === 'history' ? [] : {}; }
			this.write();
		},
		setRating: function (animeId, score) {
			this.state.ratings[String(animeId)] = Number(score);
			this.write();
		},
		updateProgress: function (episodeId, data) {
			episodeId = Number(episodeId);
			if (!episodeId) { return; }
			var entry = Object.assign({}, this.state.progress[String(episodeId)] || {}, data, { episode_id: episodeId, updated: Math.floor(Date.now() / 1000) });
			if (entry.duration > 0) { entry.percent = Math.min(100, Math.round((entry.position / entry.duration) * 10000) / 100); }
			this.state.progress[String(episodeId)] = entry;
			this.state.history = this.state.history.filter(function (item) { return Number(item.episode_id) !== episodeId; });
			this.state.history.unshift({ episode_id: episodeId, anime_id: Number(entry.anime_id || 0), viewed_at: entry.updated });
			this.state.history = this.state.history.slice(0, 500);
			this.write();
		},
		removeProgress: function (episodeId) {
			episodeId = Number(episodeId);
			if (!episodeId) { return; }
			delete this.state.progress[String(episodeId)];
			this.state.history = this.state.history.filter(function (item) { return Number(item.episode_id) !== episodeId; });
			this.write();
		},
		reset: function () { this.state = cloneDefault(); this.write(); }
	};

	window.NVALibrary = library;

	function request(action, data, signal) {
		var body = new URLSearchParams(Object.assign({ action: action, nonce: NVATheme.nonce }, data || {}));
		return fetch(NVATheme.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-NVA-Request': '1' }, body: body.toString(), signal: signal })
			.then(function (response) { return response.json().then(function (json) { if (!response.ok || !json.success) { throw new Error(json.data && json.data.message ? json.data.message : NVATheme.strings.error); } return json.data; }); });
	}

	function toast(message, tone) {
		var region = document.querySelector('[data-nva-toasts]');
		if (!region || !message) { return; }
		var element = document.createElement('div');
		element.className = 'nva-toast' + (tone ? ' nva-toast--' + tone : '');
		element.setAttribute('role', tone === 'error' ? 'alert' : 'status');
		element.textContent = message;
		region.appendChild(element);
		requestAnimationFrame(function () { element.classList.add('is-visible'); });
		setTimeout(function () { element.classList.remove('is-visible'); setTimeout(function () { element.remove(); }, 250); }, 3800);
	}

	function resetAuthCaptcha(form) {
		if (!form || typeof window.hCaptchaReset !== 'function') { return; }
		var widget = form.querySelector('.h-captcha');
		if (widget) { try { window.hCaptchaReset(widget); } catch (error) { /* The form remains usable if the provider cannot reset. */ } }
	}

	function setTheme(theme, persist) {
		if (!['dark', 'light'].includes(theme)) { return; }
		document.documentElement.dataset.theme = theme;
		if (persist) { try { localStorage.setItem('nva-theme', theme); } catch (error) {} }
		document.querySelectorAll('[data-nva-theme-toggle]').forEach(function (button) {
			button.setAttribute('aria-label', theme === 'dark' ? NVATheme.strings.lightTheme : NVATheme.strings.darkTheme);
			var icon = button.querySelector('[data-nva-theme-icon]');
			if (icon) { icon.innerHTML = theme === 'dark' ? iconSvg('sun') : iconSvg('moon'); }
		});
	}

	function iconSvg(name) {
		var path = name === 'moon' ? '<path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"></path>' : '<circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"></path>';
		return '<svg class="nva-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">' + path + '</svg>';
	}

	function initTheme() {
		var current = document.documentElement.dataset.theme || 'dark';
		setTheme(current, false);
		document.querySelectorAll('[data-nva-theme-toggle]').forEach(function (button) { button.addEventListener('click', function () { setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark', true); }); });
	}

	var activeOverlay = null;
	var activeTrigger = null;
	function openOverlay(element, trigger) {
		if (!element) { return; }
		var returnTrigger = trigger || document.activeElement;
		if (element.nvaCloseTimer) { window.clearTimeout(element.nvaCloseTimer); element.nvaCloseTimer = null; }
		if (activeOverlay && activeOverlay !== element) {
			if (returnTrigger && activeOverlay.contains(returnTrigger) && activeTrigger) { returnTrigger = activeTrigger; }
			if (activeOverlay.nvaCloseTimer) { window.clearTimeout(activeOverlay.nvaCloseTimer); activeOverlay.nvaCloseTimer = null; }
			activeOverlay.classList.remove('is-open');
			activeOverlay.hidden = true;
		}
		activeOverlay = element; activeTrigger = returnTrigger;
		element.hidden = false; document.body.classList.add('nva-overlay-open');
		requestAnimationFrame(function () { element.classList.add('is-open'); var focusable = element.querySelector('input,button,a,select,textarea'); if (focusable) { focusable.focus(); } });
	}
	function closeOverlay(element) {
		if (!element) { return; }
		element.classList.remove('is-open'); document.body.classList.remove('nva-overlay-open');
		if (element.nvaCloseTimer) { window.clearTimeout(element.nvaCloseTimer); }
		element.nvaCloseTimer = window.setTimeout(function () { element.hidden = true; element.nvaCloseTimer = null; }, 180);
		if (activeTrigger && typeof activeTrigger.focus === 'function' && activeTrigger.getClientRects().length) { activeTrigger.focus(); }
		if (activeOverlay === element) { activeOverlay = null; }
	}

	function initOverlays() {
		var search = document.querySelector('[data-nva-search-overlay]');
		var menu = document.querySelector('[data-nva-menu]');
		var login = document.querySelector('[data-nva-login-modal]');
		var register = document.querySelector('[data-nva-register-modal]');
		document.querySelectorAll('[data-nva-search-open]').forEach(function (button) { button.addEventListener('click', function () { openOverlay(search, button); }); });
		document.querySelectorAll('[data-nva-search-close]').forEach(function (button) { button.addEventListener('click', function () { closeOverlay(search); }); });
		document.querySelectorAll('[data-nva-menu-open]').forEach(function (button) { button.addEventListener('click', function () { button.setAttribute('aria-expanded', 'true'); openOverlay(menu, button); }); });
		document.querySelectorAll('[data-nva-menu-close]').forEach(function (button) { button.addEventListener('click', function () { document.querySelectorAll('[data-nva-menu-open]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); }); closeOverlay(menu); }); });
		document.querySelectorAll('[data-nva-login-open]').forEach(function (button) { button.addEventListener('click', function (event) { event.preventDefault(); document.querySelectorAll('[data-nva-menu-open]').forEach(function (item) { item.setAttribute('aria-expanded', 'false'); }); openOverlay(login, button); }); });
		document.querySelectorAll('[data-nva-login-close]').forEach(function (button) { button.addEventListener('click', function () { closeOverlay(login); }); });
		document.querySelectorAll('[data-nva-register-open]').forEach(function (button) { button.addEventListener('click', function (event) { if (!register) { return; } event.preventDefault(); document.querySelectorAll('[data-nva-menu-open]').forEach(function (item) { item.setAttribute('aria-expanded', 'false'); }); openOverlay(register, button); }); });
		document.querySelectorAll('[data-nva-register-close]').forEach(function (button) { button.addEventListener('click', function () { closeOverlay(register); }); });
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && activeOverlay) { if (activeOverlay === menu) { document.querySelectorAll('[data-nva-menu-open]').forEach(function (item) { item.setAttribute('aria-expanded', 'false'); }); } closeOverlay(activeOverlay); return; }
			if (event.key !== 'Tab' || !activeOverlay) { return; }
			var focusable = Array.from(activeOverlay.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')).filter(function (item) { return !item.hidden && item.getClientRects().length; });
			if (!focusable.length) { return; }
			var first = focusable[0]; var last = focusable[focusable.length - 1];
			if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
			if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
		});

		document.querySelectorAll('[data-nva-password-toggle]').forEach(function (passwordToggle) {
			passwordToggle.addEventListener('click', function () {
				var field = passwordToggle.closest('.nva-login-field')?.querySelector('input[type="password"],input[type="text"]'); if (!field) { return; }
				var visible = field.type === 'text'; field.type = visible ? 'password' : 'text';
				passwordToggle.setAttribute('aria-label', visible ? NVATheme.strings.showPassword : NVATheme.strings.hidePassword);
			});
		});
		var loginForm = login?.querySelector('[data-nva-login-form]');
		if (loginForm) {
			loginForm.addEventListener('submit', function (event) {
				event.preventDefault();
				if (!loginForm.reportValidity()) { return; }
				var submit = loginForm.querySelector('[data-nva-login-submit]');
				var label = submit && submit.querySelector('span');
				var status = loginForm.querySelector('[data-nva-login-status]');
				var data = {};
				new FormData(loginForm).forEach(function (value, key) { data[key] = value; });
				data.nonce = NVATheme.loginNonce;
				data.remember = loginForm.elements.remember.checked ? '1' : '0';
				if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
				if (label) { label.textContent = NVATheme.strings.signingIn; }
				if (status) { status.hidden = true; status.className = 'nva-form-status'; }
				request('nva_frontend_login', data).then(function (result) {
					if (status) { status.textContent = result.message; status.classList.add('is-success'); status.hidden = false; }
					window.setTimeout(function () { window.location.reload(); }, 450);
				}).catch(function (error) {
					if (status) { status.textContent = error.message; status.classList.add('is-error'); status.hidden = false; }
					resetAuthCaptcha(loginForm);
					if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
					if (label) { label.textContent = NVATheme.strings.signIn; }
				});
			});
		}

		var registerForm = register?.querySelector('[data-nva-register-form]');
		if (registerForm) {
			registerForm.addEventListener('submit', function (event) {
				event.preventDefault();
				if (!registerForm.reportValidity()) { return; }
				var submit = registerForm.querySelector('[data-nva-register-submit]');
				var label = submit && submit.querySelector('span');
				var status = registerForm.querySelector('[data-nva-register-status]');
				if (registerForm.elements.password.value !== registerForm.elements.confirm_password.value) {
					if (status) { status.textContent = NVATheme.strings.passwordMismatch; status.className = 'nva-form-status is-error'; status.hidden = false; }
					return;
				}
				var data = {};
				new FormData(registerForm).forEach(function (value, key) { data[key] = value; });
				data.nonce = NVATheme.registerNonce;
				if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
				if (label) { label.textContent = NVATheme.strings.registering; }
				if (status) { status.hidden = true; status.className = 'nva-form-status'; }
				request('nva_frontend_register', data).then(function (result) {
					if (status) { status.textContent = result.message; status.classList.add('is-success'); status.hidden = false; }
					if (result.loggedIn === false) {
						window.setTimeout(function () {
							openOverlay(login, activeTrigger);
							var loginField = login?.querySelector('input[name="login"]'); if (loginField && result.login) { loginField.value = result.login; }
						}, 1200);
						return;
					}
					window.setTimeout(function () { window.location.reload(); }, 550);
				}).catch(function (error) {
					if (status) { status.textContent = error.message; status.classList.add('is-error'); status.hidden = false; }
					resetAuthCaptcha(registerForm);
					if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
					if (label) { label.textContent = NVATheme.strings.register; }
				});
			});
		}
	}

	function initHeader() {
		var header = document.querySelector('[data-nva-header]');
		if (!header) { return; }
		var adminBar = document.getElementById('wpadminbar');
		var frame = 0;
		function updateHeader() {
			frame = 0;
			header.classList.toggle('is-scrolled', window.scrollY > 20);
			if (adminBar && window.innerWidth <= 600) {
				header.style.setProperty('--nva-header-admin-offset', Math.max(0, adminBar.getBoundingClientRect().bottom) + 'px');
			} else {
				header.style.removeProperty('--nva-header-admin-offset');
			}
		}
		function scheduleHeaderUpdate() {
			if (frame) { return; }
			frame = window.requestAnimationFrame(updateHeader);
		}
		window.addEventListener('scroll', scheduleHeaderUpdate, { passive: true });
		window.addEventListener('resize', scheduleHeaderUpdate, { passive: true });
		updateHeader();
	}

	function initHero() {
		var hero = document.querySelector('[data-nva-hero]');
		if (!hero) { return; }
		var slides = Array.from(hero.querySelectorAll('[data-nva-hero-slide]'));
		var dots = Array.from(hero.querySelectorAll('[data-nva-hero-dot]'));
		var index = 0;
		var timer;
		function show(next) {
			if (!slides.length) { return; }
			index = (next + slides.length) % slides.length;
			slides.forEach(function (slide, i) { var active = i === index; slide.classList.toggle('is-active', active); slide.setAttribute('aria-hidden', active ? 'false' : 'true'); });
			dots.forEach(function (dot, i) { var active = i === index; dot.classList.toggle('is-active', active); dot.setAttribute('aria-pressed', active ? 'true' : 'false'); });
		}
		function play() { if (slides.length > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) { clearInterval(timer); timer = setInterval(function () { show(index + 1); }, 8000); } }
		hero.querySelector('[data-nva-hero-prev]')?.addEventListener('click', function () { show(index - 1); play(); });
		hero.querySelector('[data-nva-hero-next]')?.addEventListener('click', function () { show(index + 1); play(); });
		dots.forEach(function (dot) { dot.addEventListener('click', function () { show(Number(dot.dataset.nvaHeroDot)); play(); }); });
		hero.addEventListener('mouseenter', function () { clearInterval(timer); });
		hero.addEventListener('mouseleave', play);
		hero.addEventListener('focusin', function () { clearInterval(timer); });
		hero.addEventListener('focusout', function (event) { if (!hero.contains(event.relatedTarget)) { play(); } });
		play();
	}

	function initCarousels() {
		var rails = Array.from(document.querySelectorAll('[data-nva-horizontal]'));
		var buttons = Array.from(document.querySelectorAll('[data-nva-scroll-prev],[data-nva-scroll-next]'));
		var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

		function railButtons(rail) {
			return buttons.filter(function (button) {
				return (button.dataset.nvaScrollPrev || button.dataset.nvaScrollNext) === rail.id;
			});
		}

		function updateControls(rail) {
			var max = Math.max(0, rail.scrollWidth - rail.clientWidth);
			railButtons(rail).forEach(function (button) {
				var disabled = max < 7 || (button.dataset.nvaScrollPrev ? rail.scrollLeft <= 6 : rail.scrollLeft >= max - 6);
				button.disabled = disabled;
				button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
			});
		}

		function stopRailAnimation(rail) {
			if (rail.nvaAnimationFrame) { window.cancelAnimationFrame(rail.nvaAnimationFrame); rail.nvaAnimationFrame = 0; }
			rail.classList.remove('is-animating');
		}

		function easeOutCubic(progress) {
			return 1 - Math.pow(1 - progress, 3);
		}

		function easeInOutSine(progress) {
			return (1 - Math.cos(Math.PI * progress)) / 2;
		}

		function animateRailTo(rail, target, duration, easing) {
			stopRailAnimation(rail);
			var max = Math.max(0, rail.scrollWidth - rail.clientWidth);
			target = Math.max(0, Math.min(max, target));
			var start = rail.scrollLeft;
			var distance = target - start;
			if (reducedMotion.matches || Math.abs(distance) < 2) { rail.scrollLeft = target; updateControls(rail); return; }
			easing = typeof easing === 'function' ? easing : easeOutCubic;
			var started = performance.now();
			rail.classList.add('is-animating');
			function step(now) {
				var progress = Math.min(1, (now - started) / duration);
				var eased = easing(progress);
				rail.scrollLeft = start + distance * eased;
				updateControls(rail);
				if (progress < 1) { rail.nvaAnimationFrame = window.requestAnimationFrame(step); return; }
				rail.nvaAnimationFrame = 0;
				rail.scrollLeft = target;
				updateControls(rail);
				rail.classList.remove('is-animating');
			}
			rail.nvaAnimationFrame = window.requestAnimationFrame(step);
		}

		function closestItemOffset(rail, target) {
			var items = Array.from(rail.children).filter(function (item) { return !item.classList.contains('nva-empty-state'); });
			if (!items.length) { return target; }
			var railBox = rail.getBoundingClientRect();
			return items.reduce(function (best, item) {
				var left = item.getBoundingClientRect().left - railBox.left + rail.scrollLeft;
				return Math.abs(left - target) < Math.abs(best - target) ? left : best;
			}, items[0].getBoundingClientRect().left - railBox.left + rail.scrollLeft);
		}

		function snapToClosest(rail) {
			var nearest = closestItemOffset(rail, rail.scrollLeft);
			animateRailTo(rail, nearest, 380);
		}

		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				var id = button.dataset.nvaScrollPrev || button.dataset.nvaScrollNext;
				var rail = document.getElementById(id);
				if (!rail) { return; }
				var direction = button.dataset.nvaScrollPrev ? -1 : 1;
				var target = closestItemOffset(rail, rail.scrollLeft + direction * Math.max(280, rail.clientWidth * 0.68));
				var duration = Math.min(760, Math.max(520, Math.abs(target - rail.scrollLeft) * 0.72));
				animateRailTo(rail, target, duration, easeInOutSine);
			});
		});

		rails.forEach(function (rail) {
			var pointerId = null;
			var startX = 0;
			var startScroll = 0;
			var moved = false;
			var suppressClick = false;
			var frame = 0;

			function finishDrag(event, cancelled) {
				if (pointerId === null || (event && event.pointerId !== pointerId)) { return; }
				if (rail.hasPointerCapture && rail.hasPointerCapture(pointerId)) { rail.releasePointerCapture(pointerId); }
				pointerId = null;
				rail.classList.remove('is-dragging');
				if (moved && !cancelled) {
					suppressClick = true;
					window.setTimeout(function () { suppressClick = false; }, 120);
					snapToClosest(rail);
				}
				moved = false;
				updateControls(rail);
			}

			rail.addEventListener('pointerdown', function (event) {
				stopRailAnimation(rail);
				if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('button,input,select,textarea')) { return; }
				pointerId = event.pointerId;
				startX = event.clientX;
				startScroll = rail.scrollLeft;
				moved = false;
			});
			rail.addEventListener('dragstart', function (event) {
				if (event.target.closest('a,img')) { event.preventDefault(); }
			});
			rail.addEventListener('pointermove', function (event) {
				if (pointerId === null || event.pointerId !== pointerId) { return; }
				var delta = event.clientX - startX;
				if (!moved && Math.abs(delta) > 6) {
					moved = true;
					rail.setPointerCapture(pointerId);
					rail.classList.add('is-dragging');
				}
				if (moved) {
					event.preventDefault();
					rail.scrollLeft = startScroll - delta;
				}
			});
			rail.addEventListener('pointerup', function (event) { finishDrag(event, false); });
			rail.addEventListener('pointercancel', function (event) { finishDrag(event, true); });
			rail.addEventListener('click', function (event) {
				if (!suppressClick) { return; }
				event.preventDefault();
				event.stopImmediatePropagation();
				suppressClick = false;
			}, true);
			rail.addEventListener('scroll', function () {
				if (frame) { return; }
				frame = window.requestAnimationFrame(function () { frame = 0; updateControls(rail); });
			}, { passive: true });
			rail.addEventListener('wheel', function () { stopRailAnimation(rail); }, { passive: true });

			new MutationObserver(function () { updateControls(rail); }).observe(rail, { childList: true });
			if ('ResizeObserver' in window) {
				new ResizeObserver(function () { updateControls(rail); }).observe(rail);
			}
			updateControls(rail);
		});
	}

	function updateActionButtons() {
		var state = library.read();
		document.querySelectorAll('[data-nva-library-action]').forEach(function (button) {
			var list = button.dataset.nvaLibraryAction;
			var id = Number(button.dataset.itemId);
			var active = Array.isArray(state[list]) && state[list].includes(id);
			button.classList.toggle('is-active', active); button.setAttribute('aria-pressed', active ? 'true' : 'false');
			var label = button.querySelector('[data-nva-action-label]');
			if (label) {
				if (list === 'favorites') { label.textContent = active ? 'Favorilerden Çıkar' : 'Favorilere Ekle'; }
				if (list === 'watchlist') { label.textContent = active ? 'Listeden Çıkar' : 'Listeme Ekle'; }
				if (list === 'watched') { label.textContent = active ? 'İzlendi' : 'İzlendi Olarak İşaretle'; }
			}
		});

		document.querySelectorAll('[data-nva-rating]').forEach(function (control) {
			var score = Number(state.ratings[String(control.dataset.animeId)] || 0);
			control.querySelectorAll('[data-score]').forEach(function (button) { button.classList.toggle('is-active', Number(button.dataset.score) <= score); button.setAttribute('aria-pressed', Number(button.dataset.score) === score ? 'true' : 'false'); });
		});

		document.querySelectorAll('[data-episode-id]').forEach(function (element) {
			var progress = state.progress[String(element.dataset.episodeId)];
			var bar = element.querySelector('[data-nva-progress-bar]');
			if (bar && progress && Number(progress.percent) > 0) { bar.hidden = false; bar.querySelector('span').style.width = Math.min(100, Number(progress.percent)) + '%'; }
			var label = element.querySelector('[data-nva-progress-label]');
			if (label && progress) { label.textContent = Math.round(Number(progress.percent || 0)) + '%'; }
		});
	}

	function initLibraryActions() {
		document.addEventListener('click', function (event) {
			var removeProgressButton = event.target.closest('[data-nva-remove-progress]');
			if (removeProgressButton) {
				event.preventDefault();
				var episodeId = Number(removeProgressButton.dataset.nvaRemoveProgress);
				var finishRemoval = function () {
					library.removeProgress(episodeId);
					var card = removeProgressButton.closest('.nva-episode-card');
					var container = card ? card.parentElement : null;
					if (card) { card.remove(); }
					if (container && !container.querySelector('.nva-episode-card')) {
						var empty = document.createElement('div');
						empty.className = 'nva-empty-state';
						var message = document.createElement('p');
						message.textContent = NVATheme.strings.empty;
						empty.appendChild(message);
						container.appendChild(empty);
					}
					toast(NVATheme.strings.removed);
				};

				if (NVATheme.loggedIn) {
					removeProgressButton.disabled = true;
					request('nva_remove_progress', { episode_id: episodeId }).then(finishRemoval).catch(function (error) {
						removeProgressButton.disabled = false;
						toast(error.message, 'error');
					});
				} else {
					finishRemoval();
				}
				return;
			}

			var button = event.target.closest('[data-nva-library-action]');
			if (!button) { return; }
			var list = button.dataset.nvaLibraryAction; var id = Number(button.dataset.itemId); var active = library.toggle(list, id);
			updateActionButtons(); toast(active ? NVATheme.strings.added : NVATheme.strings.removed);
			if (NVATheme.loggedIn) {
				request('nva_user_library', { list: list, item_id: id, active: active ? '1' : '0' }).catch(function (error) { library.toggle(list, id, !active); updateActionButtons(); toast(error.message, 'error'); });
			}
		});

		document.querySelectorAll('[data-nva-rating]').forEach(function (control) {
			control.addEventListener('click', function (event) {
				var button = event.target.closest('[data-score]'); if (!button) { return; }
				var animeId = Number(control.dataset.animeId); var score = Number(button.dataset.score);
				library.setRating(animeId, score); updateActionButtons();
				if (NVATheme.loggedIn) { request('nva_rate_anime', { anime_id: animeId, score: score }).then(function (data) { toast(data.message); }).catch(function (error) { toast(error.message, 'error'); }); } else { toast('Puanınız bu tarayıcıda kaydedildi.'); }
			});
		});
	}

	function initSeasonTabs() {
		document.querySelectorAll('[data-nva-season-tab]').forEach(function (tab) {
			tab.addEventListener('click', function () {
				var id = tab.dataset.nvaSeasonTab;
				document.querySelectorAll('[data-nva-season-tab]').forEach(function (item) { var active = item === tab; item.classList.toggle('is-active', active); item.setAttribute('aria-selected', active ? 'true' : 'false'); });
				document.querySelectorAll('[data-nva-season-panel]').forEach(function (panel) { var active = panel.dataset.nvaSeasonPanel === id; panel.hidden = !active; panel.classList.toggle('is-active', active); });
			});
		});
	}

	function initCopyLinks() {
		document.querySelectorAll('[data-nva-copy-url]').forEach(function (button) { button.addEventListener('click', function () { navigator.clipboard.writeText(button.dataset.nvaCopyUrl).then(function () { toast('Bağlantı kopyalandı.'); }).catch(function () { toast(NVATheme.strings.error, 'error'); }); }); });
	}

	function loadLocalContinue() {
		if (NVATheme.loggedIn) { return; }
		var section = document.querySelector('[data-nva-local-section="continue"]');
		if (!section) { return; }
		var ids = Object.keys(library.state.progress).sort(function (a, b) { return Number(library.state.progress[b].updated || 0) - Number(library.state.progress[a].updated || 0); }).slice(0, 16);
		if (!ids.length) { return; }
		request('nva_public_cards', { ids: JSON.stringify(ids), context: 'continue' }).then(function (data) { var container = section.querySelector('[data-nva-local-cards]'); if (container && data.cards) { container.innerHTML = data.cards; updateActionButtons(); } });
	}

	function mergeSignedInState() {
		if (!NVATheme.loggedIn) { return; }
		library.merge(NVATheme.userState || {});
		var hasLocal = library.state.favorites.length || library.state.watchlist.length || library.state.watched.length || Object.keys(library.state.progress).length;
		if (!hasLocal) { updateActionButtons(); return; }
		request('nva_merge_local', { state: JSON.stringify(library.state) }).then(function (data) { if (data.state) { library.merge(data.state); updateActionButtons(); } }).catch(function () { /* Local data remains intact and can retry next visit. */ });
	}

	function initViewCount() {
		var element = document.querySelector('[data-nva-view-post]'); if (!element) { return; }
		var id = Number(element.dataset.nvaViewPost); var key = 'nva-viewed-' + id;
		try { if (sessionStorage.getItem(key)) { return; } sessionStorage.setItem(key, '1'); } catch (error) {}
		request('nva_count_view', { post_id: id }).catch(function () {});
	}

	function initAnimations() {
		if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
		var observer = new IntersectionObserver(function (entries) { entries.forEach(function (entry) { if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); } }); }, { rootMargin: '80px 0px', threshold: 0.08 });
		document.querySelectorAll('.nva-home-section,.nva-detail-body > section,.nva-anime-card').forEach(function (element) { element.classList.add('nva-reveal'); observer.observe(element); });
	}

	window.NVAApp = { request: request, toast: toast, library: library, update: updateActionButtons, openOverlay: openOverlay, closeOverlay: closeOverlay };

	document.addEventListener('DOMContentLoaded', function () {
		initTheme(); initOverlays(); initHeader(); initHero(); initCarousels(); initLibraryActions(); initSeasonTabs(); initCopyLinks(); mergeSignedInState(); updateActionButtons(); loadLocalContinue(); initViewCount(); initAnimations();
		document.addEventListener('nva:library-change', updateActionButtons);
	});
})();
