(function () {
	'use strict';

	function nvaIsUnsafeBrowserMediaHostname(value) {
		var hostname = String(value || '').toLowerCase().replace(/\.$/, '');
		if (!hostname || hostname === 'localhost' || hostname.slice(-10) === '.localhost' ||
			hostname.slice(-6) === '.local' || hostname === 'home.arpa' ||
			hostname.slice(-10) === '.home.arpa' || hostname.slice(-12) === '.localdomain' ||
			hostname.slice(-9) === '.internal' || hostname.slice(-4) === '.lan' ||
			hostname.slice(-5) === '.home' || hostname.indexOf('.') === -1) {
			return true;
		}

		// Reject all IP literals. This subsumes private, loopback, link-local,
		// CGNAT and reserved ranges and avoids browser-side DNS ambiguity.
		return /^\d{1,3}(?:\.\d{1,3}){3}$/.test(hostname) ||
			hostname.charAt(0) === '[' || hostname.indexOf(':') !== -1;
	}

	function nvaGetSafeBrowserMediaUrl(value) {
		var url;
		try {
			url = new URL(String(value || '').trim(), window.location.href);
		} catch (error) {
			return '';
		}

		return url.protocol === 'https:' && !url.username && !url.password &&
			!nvaIsUnsafeBrowserMediaHostname(url.hostname)
			? url.href
			: '';
	}

	function nvaBrowserHostMatches(host, domain) {
		host = String(host || '').toLowerCase().replace(/\.$/, '');
		domain = String(domain || '').toLowerCase().replace(/^\.|\.$/g, '');
		return Boolean(host && domain && (host === domain || host.slice(-(domain.length + 1)) === '.' + domain));
	}

	function nvaHasExplicitHttpsPort(value) {
		var input = String(value || '').trim().replace(/[\t\n\r]/g, '');
		var match = input.match(/^https:\/\/([^/?#]*)/i);
		if (!match) { return true; }
		var authority = match[1].slice(match[1].lastIndexOf('@') + 1);
		return authority.charAt(0) === '[' ? /\]:\d+$/.test(authority) : /:\d+$/.test(authority);
	}

	function nvaGetSafeDailymotionBrowserAssetUrl(value) {
		var safeUrl = nvaGetSafeBrowserMediaUrl(value);
		if (!safeUrl || nvaHasExplicitHttpsPort(value)) { return ''; }
		var parsed = new URL(safeUrl);
		return parsed.hostname.toLowerCase().replace(/\.$/, '') === 'cdndirector.dailymotion.com' ||
			nvaBrowserHostMatches(parsed.hostname, 'dmcdn.net')
			? parsed.href
			: '';
	}

	function nvaIsValidPremiumRequestId(value) {
		return /^[a-f0-9]{32}$/.test(String(value || ''));
	}

	function nvaCreatePremiumRequestId() {
		if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') { return ''; }
		var bytes = new Uint8Array(16);
		window.crypto.getRandomValues(bytes);
		return Array.prototype.map.call(bytes, function (value) {
			return value.toString(16).padStart(2, '0');
		}).join('');
	}

	function nvaRequireSafeBrowserMediaUrl(value) {
		var safeUrl = nvaGetSafeBrowserMediaUrl(value);
		if (!safeUrl) { throw new TypeError('Blocked unsafe media URL'); }
		return safeUrl;
	}

	function nvaHlsXhrSetup(xhr, url) {
		nvaRequireSafeBrowserMediaUrl(url);
	}

	function nvaHlsFetchSetup(context, initParams) {
		return new window.Request(nvaRequireSafeBrowserMediaUrl(context && context.url), initParams);
	}

	document.addEventListener('DOMContentLoaded', function () {
		var page = document.querySelector('[data-nva-player-page]');
		if (!page) { return; }

		var frame = page.querySelector('[data-nva-player-frame]');
		var stage = page.querySelector('[data-nva-player-stage]');
		var episodeDrawer = page.querySelector('[data-nva-player-episodes]');
		var episodeId = Number(page.dataset.episodeId);
		var animeId = Number(page.dataset.animeId);
		var nextUrl = page.dataset.nextUrl;
		var introEnd = Math.max(0, Number(page.dataset.introEnd) || 0);
		var endingStart = Math.max(0, Number(page.dataset.endingStart) || 0);
		var playerIntroUrl = '';
		if (page.dataset.playerIntroEnabled === '1' && page.dataset.playerIntroUrl) {
			playerIntroUrl = nvaGetSafeBrowserMediaUrl(page.dataset.playerIntroUrl);
		}
		var autoNext = page.querySelector('[data-nva-auto-next]');
		var saveTimer = 0;
		var activeVideo = null;
		var activeHls = null;
		var activeRoot = null;
		var activeShowControls = null;
		var controlsTimer = 0;
		var iframeHistorySaved = false;
		var drawerTrigger = null;
		var activeCleanup = [];
		var preferenceKey = 'nva-player-settings-v2';
		var preferenceSaveTimer = 0;
		var lastPreferencePayload = '';
		var introSessionConsumed = false;
		var sessionIntroDuration = 0;
		var sessionIntroState = 'idle';
		var pendingSourceContentTime = null;
		var pendingSourceShouldPlay = null;

		var captionDefaults = {
			captionSize: 50,
			captionOffset: 20,
			captionColor: '#ffffff',
			captionColorLabel: 'Beyaz',
			captionBackground: false,
			captionFont: 'Palatino',
			captionShadow: true,
			captionBold: true
		};
		var defaults = {
			ratio: 'default',
			speed: 1,
			captionsVisible: true,
			captionSize: captionDefaults.captionSize,
			captionOffset: captionDefaults.captionOffset,
			captionColor: captionDefaults.captionColor,
			captionColorLabel: captionDefaults.captionColorLabel,
			captionBackground: captionDefaults.captionBackground,
			captionFont: captionDefaults.captionFont,
			captionShadow: captionDefaults.captionShadow,
			captionBold: captionDefaults.captionBold,
			captionSelection: '',
			skipSeconds: 5,
			numberSeek: true,
			autoSkip: false,
			autoNext: page.dataset.autoNext === '1',
			autoFullscreen: false,
			filter: 'none',
			filterLabel: 'Kapalı'
		};
		var filterStyles = {
			'none': 'none',
			'hollywood': 'contrast(1.16) saturate(1.12) brightness(0.98)',
			'film-noir': 'grayscale(1) contrast(1.5) brightness(0.82)',
			'blockbuster': 'contrast(1.24) saturate(1.28) sepia(0.08)',
			'old-film': 'sepia(0.72) contrast(1.12) brightness(0.9)',
			'vhs': 'saturate(0.72) contrast(1.28) hue-rotate(-8deg)',
			'romance': 'sepia(0.18) saturate(1.22) hue-rotate(-8deg) brightness(1.04)',
			'anime': 'saturate(1.38) contrast(1.1)',
			'comic': 'contrast(1.48) saturate(1.45)',
			'cartoon': 'saturate(1.62) contrast(1.16) brightness(1.03)',
			'warm': 'sepia(0.24) saturate(1.2) brightness(1.02)',
			'high-contrast': 'contrast(1.58) saturate(0.96)'
		};

		function translated(key, fallback) {
			return window.NVATheme && NVATheme.strings && NVATheme.strings[key] ? NVATheme.strings[key] : fallback;
		}

		function clamp(value, minimum, maximum) {
			return Math.min(maximum, Math.max(minimum, Number(value) || 0));
		}

		function loadPreferences() {
			var stored = {};
			try { stored = JSON.parse(localStorage.getItem(preferenceKey) || '{}') || {}; } catch (error) { stored = {}; }
			var loaded = Object.assign({}, defaults);
			loaded.ratio = ['default', '4:3', '16:9'].indexOf(stored.ratio) > -1 ? stored.ratio : defaults.ratio;
			loaded.speed = [0.5, 0.75, 1, 1.05, 1.1, 1.15, 1.2, 1.25, 1.5, 2].indexOf(Number(stored.speed)) > -1 ? Number(stored.speed) : defaults.speed;
			loaded.captionsVisible = typeof stored.captionsVisible === 'boolean' ? stored.captionsVisible : defaults.captionsVisible;
			loaded.captionSize = clamp(typeof stored.captionSize === 'number' ? stored.captionSize : defaults.captionSize, 18, 72);
			loaded.captionOffset = clamp(typeof stored.captionOffset === 'number' ? stored.captionOffset : defaults.captionOffset, 0, 80);
			loaded.captionColor = /^#[0-9a-f]{6}$/i.test(stored.captionColor || '') ? stored.captionColor : defaults.captionColor;
			loaded.captionColorLabel = typeof stored.captionColorLabel === 'string' ? stored.captionColorLabel : defaults.captionColorLabel;
			loaded.captionBackground = typeof stored.captionBackground === 'boolean' ? stored.captionBackground : defaults.captionBackground;
			loaded.captionFont = typeof stored.captionFont === 'string' && stored.captionFont.length < 40 ? stored.captionFont : defaults.captionFont;
			loaded.captionShadow = typeof stored.captionShadow === 'boolean' ? stored.captionShadow : defaults.captionShadow;
			loaded.captionBold = typeof stored.captionBold === 'boolean' ? stored.captionBold : defaults.captionBold;
			loaded.captionSelection = typeof stored.captionSelection === 'string' && stored.captionSelection.length < 180 ? stored.captionSelection : '';
			loaded.skipSeconds = clamp(stored.skipSeconds || defaults.skipSeconds, 5, 30);
			loaded.numberSeek = typeof stored.numberSeek === 'boolean' ? stored.numberSeek : defaults.numberSeek;
			loaded.autoSkip = typeof stored.autoSkip === 'boolean' ? stored.autoSkip : defaults.autoSkip;
			loaded.autoNext = typeof stored.autoNext === 'boolean' ? stored.autoNext : defaults.autoNext;
			loaded.autoFullscreen = typeof stored.autoFullscreen === 'boolean' ? stored.autoFullscreen : defaults.autoFullscreen;
			loaded.filter = Object.prototype.hasOwnProperty.call(filterStyles, stored.filter) ? stored.filter : defaults.filter;
			loaded.filterLabel = typeof stored.filterLabel === 'string' ? stored.filterLabel : defaults.filterLabel;
			return loaded;
		}

		var preferences = loadPreferences();
		lastPreferencePayload = JSON.stringify(preferences);

		function persistPreferences() {
			window.clearTimeout(preferenceSaveTimer);
			preferenceSaveTimer = 0;
			var payload = JSON.stringify(preferences);
			if (payload === lastPreferencePayload) { return; }
			try {
				localStorage.setItem(preferenceKey, payload);
				lastPreferencePayload = payload;
			} catch (error) { /* Current-page settings still work. */ }
		}

		function savePreferences(deferred) {
			if (!deferred) {
				persistPreferences();
				return;
			}
			window.clearTimeout(preferenceSaveTimer);
			preferenceSaveTimer = window.setTimeout(persistPreferences, 140);
		}

		function formatTime(seconds) {
			if (!Number.isFinite(seconds) || seconds < 0) { return '00:00'; }
			var hours = Math.floor(seconds / 3600);
			var minutes = Math.floor((seconds % 3600) / 60);
			var secs = Math.floor(seconds % 60);
			return (hours ? String(hours).padStart(2, '0') + ':' : '') + String(minutes).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
		}

		function formatQuality(level) {
			if (!level) { return translated('qualityAuto', 'Otomatik'); }
			if (level.height === 2160) { return '2160p (4K)'; }
			if (level.height === 1440) { return '1440p (2K)'; }
			if (level.height) { return level.height + 'p'; }
			return Math.round((level.bitrate || 0) / 1000) + ' kbps';
		}

		function speedLabel(value) {
			value = Number(value);
			if (value === 1) { return 'Normal'; }
			if ([1.05, 1.1, 1.15, 1.2].indexOf(value) > -1) { return value.toFixed(2); }
			return String(value);
		}

		function captionPreferenceKey(type, language, label) {
			return [type || '', language || '', label || ''].join('|');
		}

		function saveProgress(video, complete) {
			if (!video || !Number.isFinite(video.currentTime)) { return; }
			var snapshot = typeof video._nvaContentProgress === 'function' ? video._nvaContentProgress() : null;
			if (typeof video._nvaContentProgress === 'function' && !snapshot) { return; }
			var data = {
				anime_id: animeId,
				position: snapshot ? snapshot.position : (video.currentTime || 0),
				duration: snapshot ? snapshot.duration : (Number.isFinite(video.duration) ? video.duration : 0),
				percent: complete ? 100 : undefined
			};
			NVAApp.library.updateProgress(episodeId, data);
			if (complete) { NVAApp.library.toggle('watched', episodeId, true); }
			if (NVATheme.loggedIn) {
				NVAApp.request('nva_save_progress', {
					episode_id: episodeId,
					anime_id: animeId,
					position: data.position,
					duration: data.duration,
					complete: complete ? '1' : '0'
				}).catch(function () {});
			}
		}

		function saveIframeHistory() {
			var existing = NVAApp.library.state.progress[String(episodeId)] || {};
			var position = Math.max(0, Number(existing.position) || 0);
			var duration = Math.max(0, Number(existing.duration) || 0);
			var complete = Number(existing.percent) >= 100;
			NVAApp.library.updateProgress(episodeId, {
				anime_id: animeId,
				position: position,
				duration: duration,
				percent: complete ? 100 : existing.percent
			});
			if (NVATheme.loggedIn && !iframeHistorySaved) {
				iframeHistorySaved = true;
				NVAApp.request('nva_save_progress', {
					episode_id: episodeId,
					anime_id: animeId,
					position: position,
					duration: duration,
					complete: complete ? '1' : '0'
				}).catch(function () { iframeHistorySaved = false; });
			}
		}

		function closeSettings(root, restoreFocus) {
			if (!root) { return; }
			var panel = root.querySelector('[data-nva-settings-panel]');
			var trigger = root.querySelector('[data-nva-settings-toggle]');
			if (!panel || panel.hidden) { return; }
			panel.hidden = true;
			root.classList.remove('has-open-panel');
			if (trigger) {
				trigger.setAttribute('aria-expanded', 'false');
				if (restoreFocus) { trigger.focus(); }
			}
			if (root === activeRoot && activeShowControls) { activeShowControls(); }
		}

		function closeEpisodeDrawer(restoreFocus) {
			if (!episodeDrawer || episodeDrawer.hidden) { return; }
			episodeDrawer.hidden = true;
			stage.classList.remove('has-episode-drawer');
			if (drawerTrigger) {
				drawerTrigger.setAttribute('aria-expanded', 'false');
				if (restoreFocus) { drawerTrigger.focus(); }
			}
			drawerTrigger = null;
			if (activeRoot) {
				activeRoot.classList.remove('has-open-panel');
				if (activeShowControls) { activeShowControls(); }
			}
		}

		function openEpisodeDrawer(trigger) {
			if (!episodeDrawer) { return; }
			closeSettings(activeRoot, false);
			drawerTrigger = trigger;
			episodeDrawer.hidden = false;
			stage.classList.add('has-episode-drawer');
			if (activeRoot) { activeRoot.classList.add('has-open-panel', 'has-visible-controls'); }
			trigger.setAttribute('aria-expanded', 'true');
			var closeButton = episodeDrawer.querySelector('[data-nva-player-episodes-close]:not([tabindex="-1"])');
			if (closeButton) { closeButton.focus(); }
		}

		function destroyActivePlayer() {
			window.clearTimeout(controlsTimer);
			activeShowControls = null;
			activeCleanup.forEach(function (cleanup) { cleanup(); });
			activeCleanup = [];
			if (activeVideo && activeVideo._premiumConnectionTimer) {
				window.clearTimeout(activeVideo._premiumConnectionTimer);
			}
			if (activeVideo && activeVideo._premiumMessageHandler) {
				window.removeEventListener('message', activeVideo._premiumMessageHandler);
			}
			if (activeHls) {
				activeHls.destroy();
				activeHls = null;
			}
			activeVideo = null;
			activeRoot = null;
		}

		function getNextSourceButton() {
			var buttons = Array.prototype.slice.call(page.querySelectorAll('[data-nva-source]'));
			var activeIndex = buttons.findIndex(function (button) { return button.classList.contains('is-active'); });
			return activeIndex > -1 && buttons[activeIndex + 1] ? buttons[activeIndex + 1] : null;
		}

		function bindNativePlayer(root) {
			var video = root.querySelector('[data-nva-video]');
			if (!video) { return; }

			activeVideo = video;
			activeRoot = root;
			var kind = root.dataset.streamKind;
			var streamUrl = root.dataset.streamUrl;
			var playButton = root.querySelector('[data-nva-play]');
			var bigPlay = root.querySelector('[data-nva-big-play]');
			var seek = root.querySelector('[data-nva-seek]');
			var volume = root.querySelector('[data-nva-volume]');
			var muteButton = root.querySelector('[data-nva-mute]');
			var currentTime = root.querySelector('[data-nva-current-time]');
			var duration = root.querySelector('[data-nva-duration]');
			var status = root.querySelector('[data-nva-player-status]');
			var statusText = root.querySelector('[data-nva-status-text]');
			var errorPanel = root.querySelector('[data-nva-player-error]');
			var errorText = root.querySelector('[data-nva-error-text]');
			var tryNext = root.querySelector('[data-nva-try-next]');
			var qualityWrap = root.querySelector('[data-nva-quality-wrap]');
			var qualitySelect = root.querySelector('[data-nva-quality-select]');
			var captionWrap = root.querySelector('[data-nva-caption-wrap]');
			var captionSelect = root.querySelector('[data-nva-caption-select]');
			var audioWrap = root.querySelector('[data-nva-audio-wrap]');
			var audioSelect = root.querySelector('[data-nva-audio-select]');
			var speedSelect = root.querySelector('[data-nva-speed]');
			var settingsPanel = root.querySelector('[data-nva-settings-panel]');
			var settingsToggle = root.querySelector('[data-nva-settings-toggle]');
			var captionsDisplay = root.querySelector('[data-nva-caption-display]');
			var captionsDisplayTop = root.querySelector('[data-nva-caption-display-top]');
			var explicitTrackElements = Array.prototype.slice.call(video.querySelectorAll('track'));
			var resumeApplied = false;
			var mediaRecoveryTried = false;
			var hls = null;
			var probeHls = null;
			var probeVideo = null;
			var probeTimer = 0;
			var probeCleanup = null;
			var activeCaptionTrack = null;
			var activeCaptionHandler = null;
			var captionBindTimer = 0;
			var explicitTracksReloadedForHls = false;
			var selectedCaption = '-1';
			var introSkipped = false;
			var endingSkipped = false;
			var playbackPhase = 'preparing';
			var contentDescriptor = kind === 'premium' ? null : { kind: kind, url: streamUrl };
			var contentDuration = 0;
			var contentIsLive = false;
			var hlsLiveKnown = null;
			var contentMetadataReady = false;
			var introDuration = sessionIntroState === 'available' ? sessionIntroDuration : 0;
			var hasIntroSegment = introSessionConsumed && sessionIntroState === 'available' && sessionIntroDuration > 0;
			var desiredContentTime = null;
			var desiredIntroTime = 0;
			var playWhenReady = false;
			var introPlaybackStarted = false;
			var introLoadTimer = 0;
			var playPromiseGeneration = 0;
			var destroyed = false;
			var savedHlsLevel = null;
			var savedAudioTrack = null;
			var sourceSwitchContentTime = Number.isFinite(pendingSourceContentTime) ? pendingSourceContentTime : null;
			var sourceSwitchShouldPlay = pendingSourceShouldPlay === true;
			var hasSourceSwitchState = sourceSwitchContentTime !== null || pendingSourceShouldPlay !== null;
			var safeIntroEnd = 0;
			var safeEndingStart = 0;
			var lastCurrentLabel = '';
			var lastDurationLabel = '';
			var lastPlayedValue = '';
			var lastBufferedValue = '';
			var lastPointerControlRefresh = 0;
			var pointerInsidePlayer = false;
			var touchControlsActive = false;
			var touchControlsTimer = 0;
			var playerTitle = root.querySelector('[data-nva-player-title]');
			var playerEpisode = root.querySelector('[data-nva-player-episode]');
			var introMarker = root.querySelector('[data-nva-intro-marker]');
			var endingMarker = root.querySelector('[data-nva-ending-marker]');

			var safePlayerPoster = nvaGetSafeBrowserMediaUrl(page.dataset.playerPoster);
			if (safePlayerPoster && !video.getAttribute('poster')) {
				video.setAttribute('poster', safePlayerPoster);
			}
			if (playerTitle && page.dataset.playerTitle) { playerTitle.textContent = page.dataset.playerTitle; }
			if (playerEpisode && page.dataset.playerEpisodeLabel) { playerEpisode.textContent = page.dataset.playerEpisodeLabel; }

			function setStatus(visible, message) {
				if (!status) { return; }
				if (message && statusText && statusText.textContent !== message) { statusText.textContent = message; }
				if (status.hidden === Boolean(visible)) { status.hidden = !visible; }
			}

			function publicPlayerError(message) {
				var fallback = translated('playerError', 'Video kaynağı yüklenemedi.');
				if (typeof message !== 'string' || !message.trim()) { return fallback; }
				if (/(?:daily[\s._-]*motion|dai\.ly|dood(?:[\s._-]*stream|\.(?:watch|video|ws|to|so|la|sh|re|pm))?|playmogo)/i.test(message)) {
					return translated('playerPremiumError', 'Video servisine bağlanılamadı. Lütfen daha sonra tekrar deneyin.');
				}
				return message;
			}

			function showError(message) {
				setStatus(false);
				root.classList.add('has-error');
				if (errorText) { errorText.textContent = publicPlayerError(message); }
				if (errorPanel) { errorPanel.hidden = false; }
				if (bigPlay) { bigPlay.hidden = true; }
				if (tryNext) { tryNext.hidden = !getNextSourceButton(); }
			}

			function updatePlayState() {
				var isPlaying = !video.paused && !video.ended;
				root.classList.toggle('is-playing', isPlaying);
				if (bigPlay) { bigPlay.hidden = isPlaying; }
				if (playButton) {
					playButton.setAttribute('aria-label', isPlaying ? translated('pause', 'Duraklat') : translated('play', 'Oynat'));
					var playIcon = playButton.querySelector('[data-nva-icon-play]');
					var pauseIcon = playButton.querySelector('[data-nva-icon-pause]');
					if (playIcon) { playIcon.hidden = isPlaying; }
					if (pauseIcon) { pauseIcon.hidden = !isPlaying; }
				}
			}

			function updateMuteState() {
				var isMuted = video.muted || video.volume === 0;
				if (!muteButton) { return; }
				muteButton.setAttribute('aria-label', isMuted ? translated('unmute', 'Sesi aç') : translated('mute', 'Sesi kapat'));
				var volumeIcon = muteButton.querySelector('[data-nva-icon-volume]');
				var mutedIcon = muteButton.querySelector('[data-nva-icon-muted]');
				if (volumeIcon) { volumeIcon.hidden = isMuted; }
				if (mutedIcon) { mutedIcon.hidden = !isMuted; }
				if (volume) { volume.value = isMuted ? '0' : String(video.volume); }
			}

			function resetTimelineCache() {
				lastCurrentLabel = '';
				lastDurationLabel = '';
				lastPlayedValue = '';
				lastBufferedValue = '';
			}

			function getContentDuration() {
				if (Number.isFinite(contentDuration) && contentDuration > 0) { return contentDuration; }
				if (playbackPhase === 'content' && Number.isFinite(video.duration) && video.duration > 0) { return video.duration; }
				return 0;
			}

			function hasCombinedTimeline() {
				return hasIntroSegment && !contentIsLive && introDuration > 0 && getContentDuration() > 0;
			}

			function getDisplayDuration() {
				if (hasCombinedTimeline()) { return introDuration + getContentDuration(); }
				return Number.isFinite(video.duration) && video.duration > 0 ? video.duration : 0;
			}

			function getDisplayTime() {
				var mediaTime = Number.isFinite(video.currentTime) ? Math.max(0, video.currentTime) : 0;
				if (!hasCombinedTimeline()) { return mediaTime; }
				return playbackPhase === 'content' ? introDuration + mediaTime : Math.min(introDuration, mediaTime);
			}

			video._nvaContentProgress = function () {
				if (destroyed || playbackPhase !== 'content' || !contentMetadataReady || !Number.isFinite(video.currentTime)) { return null; }
				return {
					position: Math.max(0, video.currentTime),
					duration: getContentDuration()
				};
			};

			function clearVideoSource() {
				playPromiseGeneration += 1;
				try { video.pause(); } catch (error) { /* The source can already be detached. */ }
				video.removeAttribute('src');
				try { video.load(); } catch (error) { /* Loading the next source will recover the element. */ }
				resetTimelineCache();
				if (seek) { seek.style.setProperty('--nva-buffered', '0%'); }
			}

			function destroyLocalHls(rememberSelection) {
				if (!hls) { return; }
				if (rememberSelection) {
					try { savedHlsLevel = hls.manualLevel; } catch (error) { savedHlsLevel = null; }
					try { savedAudioTrack = hls.audioTrack; } catch (error) { savedAudioTrack = null; }
				}
				if (activeHls === hls) { activeHls = null; }
				try { hls.destroy(); } catch (error) { /* A partially initialized HLS instance is still disposable. */ }
				hls = null;
			}

			function stopContentProbe() {
				if (!probeCleanup) { return; }
				var cleanup = probeCleanup;
				probeCleanup = null;
				cleanup();
			}

			function probeContent(descriptor, callback) {
				stopContentProbe();
				var settled = false;
				var probeUrl = descriptor.url;

				function cleanupResources() {
					window.clearTimeout(probeTimer);
					probeTimer = 0;
					if (probeHls) {
						try { probeHls.destroy(); } catch (error) { /* Probe teardown is best effort. */ }
						probeHls = null;
					}
					if (probeVideo) {
						probeVideo.onloadedmetadata = null;
						probeVideo.onerror = null;
						probeVideo.removeAttribute('src');
						try { probeVideo.load(); } catch (error) { /* Detached probes may already be empty. */ }
						probeVideo = null;
					}
				}

				function cancel() {
					if (settled) { return; }
					settled = true;
					cleanupResources();
				}

				function finish(result) {
					if (settled) { return; }
					settled = true;
					cleanupResources();
					if (probeCleanup === cancel) { probeCleanup = null; }
					if (!destroyed) { callback(result); }
				}

				probeCleanup = cancel;
				probeVideo = document.createElement('video');
				probeVideo.preload = 'metadata';
				probeVideo.muted = true;
				probeVideo.playsInline = true;
				probeTimer = window.setTimeout(function () { finish({ duration: 0, live: false, failed: true }); }, 12000);
				if (descriptor.kind === 'hls' || descriptor.kind === 'media') {
					try {
						probeUrl = nvaRequireSafeBrowserMediaUrl(probeUrl);
					} catch (error) {
						finish({ duration: 0, live: false, failed: true });
						return;
					}
				}

				if (descriptor.kind === 'hls' && window.Hls && window.Hls.isSupported()) {
					probeHls = new window.Hls({
						enableWorker: false,
						maxBufferLength: 1,
						backBufferLength: 0,
						startFragPrefetch: false,
						xhrSetup: nvaHlsXhrSetup,
						fetchSetup: nvaHlsFetchSetup
					});
					probeHls.on(window.Hls.Events.LEVEL_LOADED, function (event, data) {
						var details = data && data.details ? data.details : {};
						finish({ duration: Number(details.totalduration) || 0, live: Boolean(details.live), failed: false });
					});
					probeHls.on(window.Hls.Events.ERROR, function (event, data) {
						if (data && data.fatal) { finish({ duration: 0, live: false, failed: true }); }
					});
					try {
						probeHls.attachMedia(probeVideo);
						probeHls.loadSource(probeUrl);
					} catch (error) {
						finish({ duration: 0, live: false, failed: true });
					}
					return;
				}

				probeVideo.onloadedmetadata = function () {
					var mediaDuration = Number.isFinite(probeVideo.duration) ? probeVideo.duration : 0;
					finish({ duration: mediaDuration, live: descriptor.kind === 'hls' && !mediaDuration, failed: false });
				};
				probeVideo.onerror = function () { finish({ duration: 0, live: false, failed: true }); };
				probeVideo.src = probeUrl;
				try { probeVideo.load(); } catch (error) { finish({ duration: 0, live: false, failed: true }); }
			}

			function disableCaptionsForIntro() {
				window.clearTimeout(captionBindTimer);
				explicitTrackElements.forEach(function (element) { element.track.mode = 'disabled'; });
				if (hls) {
					try { hls.subtitleDisplay = false; hls.subtitleTrack = -1; } catch (error) { /* HLS may be detaching. */ }
				}
				bindCaptionTrack(null);
				if (captionsDisplay) { captionsDisplay.hidden = true; }
			}

			function requestPlayback(userInitiated) {
				var generation = ++playPromiseGeneration;
				var result;
				try { result = video.play(); } catch (error) { result = Promise.reject(error); }
				if (!result || typeof result.then !== 'function') {
					if (userInitiated && preferences.autoFullscreen) { requestFullscreen(); }
					return;
				}
				result.then(function () {
					if (destroyed || generation !== playPromiseGeneration) { return; }
					if (userInitiated && preferences.autoFullscreen) { requestFullscreen(); }
				}).catch(function (error) {
					if (destroyed || generation !== playPromiseGeneration || (error && error.name === 'AbortError')) { return; }
					updatePlayState();
					showControls();
					NVAApp.toast('Video oynatılamadı.', 'error');
				});
			}

			function fallbackFromIntro() {
				if (destroyed || playbackPhase !== 'intro') { return; }
				var target = desiredContentTime;
				var autoplay = playWhenReady || introPlaybackStarted;
				hasIntroSegment = false;
				introDuration = 0;
				sessionIntroDuration = 0;
				sessionIntroState = 'failed';
				desiredIntroTime = 0;
				resetTimelineCache();
				startContent(target, autoplay);
			}

			function startContent(position, autoplay) {
				stopContentProbe();
				window.clearTimeout(introLoadTimer);
				introLoadTimer = 0;
				if (!contentDescriptor || !contentDescriptor.url || destroyed) {
					showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
					return;
				}
				playWhenReady = Boolean(autoplay || playWhenReady);
				desiredContentTime = typeof position === 'number' && Number.isFinite(position) ? Math.max(0, position) : null;
				resumeApplied = desiredContentTime !== null;
				contentMetadataReady = false;
				playbackPhase = 'content';
				saveTimer = Date.now();
				introPlaybackStarted = false;
				mediaRecoveryTried = false;
				hlsLiveKnown = null;
				disableCaptionsForIntro();
				destroyLocalHls(false);
				clearVideoSource();
				setStatus(true, translated('playerLoading', 'Video hazırlanıyor…'));
				if (contentDescriptor.kind === 'hls') {
					video.setAttribute('crossorigin', 'anonymous');
					initHls(contentDescriptor.url);
				} else {
					video.removeAttribute('crossorigin');
					var safeMediaUrl = nvaGetSafeBrowserMediaUrl(contentDescriptor.url);
					if (!safeMediaUrl) {
						showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
						return;
					}
					video.src = safeMediaUrl;
					try { video.load(); } catch (error) { showError(translated('playerError', 'Video kaynağı yüklenemedi.')); }
				}
				updateTimeline();
			}

			function startIntro(positionAfterIntro, autoplay, introPosition) {
				if (!playerIntroUrl || destroyed) { startContent(positionAfterIntro, autoplay); return; }
				introSessionConsumed = true;
				hasIntroSegment = true;
				playWhenReady = Boolean(autoplay || playWhenReady);
				desiredContentTime = typeof positionAfterIntro === 'number' && Number.isFinite(positionAfterIntro) ? Math.max(0, positionAfterIntro) : null;
				desiredIntroTime = typeof introPosition === 'number' && Number.isFinite(introPosition) ? Math.max(0, introPosition) : 0;
				playbackPhase = 'intro';
				contentMetadataReady = false;
				introPlaybackStarted = false;
				disableCaptionsForIntro();
				destroyLocalHls(true);
				clearVideoSource();
				setStatus(true, translated('playerLoading', 'Video hazırlanıyor…'));
				video.removeAttribute('crossorigin');
				video.src = playerIntroUrl;
				introLoadTimer = window.setTimeout(function () {
					fallbackFromIntro();
				}, 12000);
				try { video.load(); } catch (error) { fallbackFromIntro(); }
			}

			function prepareResolvedContent(descriptor) {
				contentDescriptor = descriptor;
				playbackPhase = 'preparing';
				contentMetadataReady = false;
				setStatus(true, translated('playerLoading', 'Video hazırlanıyor…'));
				if (!playerIntroUrl || introSessionConsumed) {
					startContent(sourceSwitchContentTime, playWhenReady || sourceSwitchShouldPlay);
					return;
				}
				introSessionConsumed = true;
				startIntro(sourceSwitchContentTime, playWhenReady || sourceSwitchShouldPlay, 0);
				probeContent(descriptor, function (result) {
					contentDuration = Number.isFinite(result.duration) && result.duration > 0 ? result.duration : 0;
					contentIsLive = Boolean(result.live);
					updateTimeline();
					updateBuffered();
					updateChapterMarkers();
				});
			}

			function seekDisplayTime(target) {
				var total = getDisplayDuration();
				if (!Number.isFinite(target) || !total) { return; }
				target = clamp(target, 0, total);
				var continuePlayback = !video.paused || playWhenReady;
				if (hasCombinedTimeline()) {
					if (target < introDuration) {
						if (playbackPhase === 'intro') { video.currentTime = target; }
						else { startIntro(0, continuePlayback, target); }
						return;
					}
					var contentTarget = Math.min(getContentDuration(), Math.max(0, target - introDuration));
					if (playbackPhase === 'content') { video.currentTime = contentTarget; }
					else { startContent(contentTarget, continuePlayback); }
					return;
				}
				if (playbackPhase === 'intro' && introDuration && target >= introDuration - 0.01) {
					startContent(contentIsLive ? null : Math.max(0, target - introDuration), continuePlayback);
					return;
				}
				if (playbackPhase === 'content' || playbackPhase === 'intro') { video.currentTime = target; }
			}

			function skipDisplayTime(delta) {
				if (playbackPhase === 'intro' && !hasCombinedTimeline() && introDuration && getDisplayTime() + delta >= introDuration) {
					var continuePlayback = !video.paused || playWhenReady;
					var overflow = Math.max(0, getDisplayTime() + delta - introDuration);
					startContent(contentIsLive ? null : overflow, continuePlayback);
					return;
				}
				var total = getDisplayDuration();
				if (!total) { return; }
				seekDisplayTime(clamp(getDisplayTime() + delta, 0, total));
			}

			activeCleanup.push(function () {
				destroyed = true;
				playPromiseGeneration += 1;
				window.clearTimeout(introLoadTimer);
				introLoadTimer = 0;
				stopContentProbe();
				destroyLocalHls(false);
				delete video._nvaContentProgress;
				clearVideoSource();
			});

			function updateTimeline() {
				var length = getDisplayDuration();
				var displayTime = getDisplayTime();
				var percent = length ? Math.min(100, Math.max(0, (displayTime / length) * 100)) : 0;
				var playedValue = percent.toFixed(3);
				if (seek) {
					if (playedValue !== lastPlayedValue) {
						seek.value = playedValue;
						seek.style.setProperty('--nva-played', playedValue + '%');
						lastPlayedValue = playedValue;
					}
				}
				var currentLabel = formatTime(displayTime);
				var durationLabel = formatTime(length);
				if (currentTime && currentLabel !== lastCurrentLabel) { currentTime.textContent = currentLabel; lastCurrentLabel = currentLabel; }
				if (duration && durationLabel !== lastDurationLabel) { duration.textContent = durationLabel; lastDurationLabel = durationLabel; }
			}

			function updateBuffered() {
				var length = getDisplayDuration();
				if (!seek) { return; }
				if (!video.buffered.length || !length) {
					if (lastBufferedValue !== '0.00') {
						seek.style.setProperty('--nva-buffered', '0%');
						lastBufferedValue = '0.00';
					}
					return;
				}
				var bufferedEnd = video.buffered.end(video.buffered.length - 1);
				if (hasCombinedTimeline() && playbackPhase === 'content') { bufferedEnd += introDuration; }
				var buffered = Math.min(100, (bufferedEnd / length) * 100);
				var bufferedValue = buffered.toFixed(2);
				if (bufferedValue !== lastBufferedValue) {
					seek.style.setProperty('--nva-buffered', bufferedValue + '%');
					lastBufferedValue = bufferedValue;
				}
			}

			function updateChapterMarkers() {
				var contentLength = getContentDuration();
				var combined = hasCombinedTimeline();
				var offset = combined ? introDuration : 0;
				var timelineLength = combined ? introDuration + contentLength : contentLength;
				if (!timelineLength || contentIsLive) {
					safeIntroEnd = 0;
					safeEndingStart = 0;
					if (introMarker) { introMarker.hidden = true; }
					if (endingMarker) { endingMarker.hidden = true; }
					return;
				}
				safeIntroEnd = introEnd > 0 && introEnd < contentLength - 1 && (!endingStart || introEnd < endingStart) ? introEnd : 0;
				safeEndingStart = endingStart > 0 && endingStart < contentLength - 1 && (!introEnd || introEnd < endingStart) ? endingStart : 0;
				if (introMarker) {
					introMarker.hidden = !safeIntroEnd;
					introMarker.style.left = Math.min(100, (offset / timelineLength) * 100) + '%';
					introMarker.style.width = Math.min(100, (safeIntroEnd / timelineLength) * 100) + '%';
				}
				if (endingMarker) {
					endingMarker.hidden = !safeEndingStart;
					endingMarker.style.left = Math.min(100, ((offset + safeEndingStart) / timelineLength) * 100) + '%';
					endingMarker.style.width = Math.max(0, ((contentLength - safeEndingStart) / timelineLength) * 100) + '%';
				}
			}

			function applyResume() {
				var contentLength = getContentDuration();
				if (resumeApplied || playbackPhase !== 'content' || !contentMetadataReady || !contentLength) { return; }
				resumeApplied = true;
				var progress = NVAApp.library.state.progress[String(episodeId)];
				if (progress && Number(progress.position) > 5 && Number(progress.position) < contentLength - 10) {
					video.currentTime = Number(progress.position);
					NVAApp.toast('Kaldığınız yerden devam ediliyor.');
				}
			}

			function requestFullscreen() {
				if (!document.fullscreenElement && stage && stage.requestFullscreen) {
					stage.requestFullscreen().catch(function () { NVAApp.toast('Tam ekran açılamadı.', 'error'); });
				}
			}

			function togglePlay(userInitiated) {
				if (playbackPhase === 'preparing') {
					playWhenReady = true;
					if (userInitiated && preferences.autoFullscreen) { requestFullscreen(); }
					setStatus(true, translated('playerLoading', 'Video hazırlanıyor…'));
					showControls();
					return;
				}
				if (video.paused || video.ended) {
					requestPlayback(userInitiated);
				} else {
					playPromiseGeneration += 1;
					playWhenReady = false;
					video.pause();
				}
			}

			function toggleFullscreen() {
				if (document.fullscreenElement) {
					document.exitFullscreen().catch(function () {});
				} else {
					requestFullscreen();
				}
			}

			function isPlayerFullscreen() {
				return Boolean(document.fullscreenElement && (document.fullscreenElement === stage || document.fullscreenElement.contains(root)));
			}

			function hasPlayerKeyboardFocus() {
				var activeElement = document.activeElement;
				if (!activeElement || !root.contains(activeElement)) { return false; }
				try {
					return activeElement.matches(':focus-visible');
				} catch (error) {
					return root.matches(':focus-within');
				}
			}

			function updateCaptionViewportSize() {
				var scale = 1;
				if (!isPlayerFullscreen()) {
					var rect = root.getBoundingClientRect();
					var viewportWidth = Math.max(1, window.innerWidth || document.documentElement.clientWidth || rect.width);
					var viewportHeight = Math.max(1, window.innerHeight || document.documentElement.clientHeight || rect.height);
					if (rect.width > 0 && rect.height > 0) {
						scale = Math.min(1, rect.width / viewportWidth, rect.height / viewportHeight);
					}
				}
				setPlayerProperty('--nva-caption-render-size', (preferences.captionSize * scale).toFixed(2) + 'px');
			}

			function syncWindowedControls() {
				root.classList.toggle('has-visible-controls', pointerInsidePlayer || touchControlsActive || hasPlayerKeyboardFocus());
			}

			function showControls() {
				window.clearTimeout(controlsTimer);
				controlsTimer = 0;
				if (!isPlayerFullscreen()) {
					syncWindowedControls();
					return;
				}
				root.classList.add('has-visible-controls');
				if (root.classList.contains('has-open-panel')) { return; }
				controlsTimer = window.setTimeout(function () {
					controlsTimer = 0;
					if (!hasPlayerKeyboardFocus() && !root.classList.contains('has-open-panel')) { root.classList.remove('has-visible-controls'); }
				}, 3000);
			}
			activeShowControls = showControls;

			function addOption(select, value, label) {
				var option = document.createElement('option');
				option.value = value;
				option.textContent = label;
				select.appendChild(option);
			}

			function setSummary(name, label) {
				root.querySelectorAll('[data-nva-setting-summary="' + name + '"]').forEach(function (node) {
					if (node.textContent !== label) { node.textContent = label; }
				});
			}

			function markSelected(name, value) {
				root.querySelectorAll('[data-nva-setting-option="' + name + '"]').forEach(function (button) {
					var selected = button.dataset.value === String(value);
					button.classList.toggle('is-selected', selected);
					var ariaChecked = selected ? 'true' : 'false';
					if (button.getAttribute('aria-checked') !== ariaChecked) { button.setAttribute('aria-checked', ariaChecked); }
				});
			}

			function updateToggle(name, checked) {
				root.querySelectorAll('[data-nva-setting-toggle="' + name + '"]').forEach(function (input) {
					if (input.checked !== Boolean(checked)) { input.checked = Boolean(checked); }
				});
				setSummary(name, checked ? 'Açık' : 'Kapalı');
			}

			function updateRange(name, value, suffix) {
				var inputValue = String(value);
				var outputValue = inputValue + suffix;
				root.querySelectorAll('[data-nva-setting-range="' + name + '"]').forEach(function (input) {
					if (input.value !== inputValue) { input.value = inputValue; }
				});
				root.querySelectorAll('[data-nva-setting-output="' + name + '"]').forEach(function (output) {
					if (output.textContent !== outputValue) { output.textContent = outputValue; }
				});
			}

			function setPlayerProperty(name, value) {
				if (root.style.getPropertyValue(name) !== value) { root.style.setProperty(name, value); }
			}

			function applyVisualPreference(name) {
				if (name === 'ratio') {
					if (root.dataset.nvaRatio !== preferences.ratio) { root.dataset.nvaRatio = preferences.ratio; }
					setSummary('ratio', preferences.ratio === 'default' ? 'Default' : preferences.ratio);
					markSelected('ratio', preferences.ratio);
				} else if (name === 'speed') {
					setSummary('speed', speedLabel(preferences.speed));
					markSelected('speed', preferences.speed);
					if (speedSelect && speedSelect.value !== String(preferences.speed)) { speedSelect.value = String(preferences.speed); }
					if (video.playbackRate !== preferences.speed) { video.playbackRate = preferences.speed; }
				} else if (name === 'captionsVisible') {
					if (captionsDisplay) { captionsDisplay.hidden = playbackPhase !== 'content' || !preferences.captionsVisible || selectedCaption === '-1'; }
					updateToggle(name, preferences[name]);
				} else if (name === 'captionSize') {
					setPlayerProperty('--nva-caption-size', preferences.captionSize + 'px');
					updateCaptionViewportSize();
					updateRange(name, preferences[name], 'px');
				} else if (name === 'captionOffset') {
					setPlayerProperty('--nva-caption-offset', preferences.captionOffset + 'px');
					updateRange(name, preferences[name], 'px');
				} else if (name === 'captionColor') {
					setPlayerProperty('--nva-caption-color', preferences.captionColor);
					setSummary(name, preferences.captionColorLabel);
					markSelected(name, preferences.captionColor);
				} else if (name === 'captionBackground') {
					setPlayerProperty('--nva-caption-background', preferences.captionBackground ? 'rgb(0 0 0 / 76%)' : 'transparent');
					updateToggle(name, preferences[name]);
				} else if (name === 'captionFont') {
					setPlayerProperty('--nva-caption-font', '"' + preferences.captionFont.replace(/"/g, '') + '", sans-serif');
					setSummary(name, preferences.captionFont);
					markSelected(name, preferences.captionFont);
				} else if (name === 'captionShadow') {
					setPlayerProperty('--nva-caption-shadow', preferences.captionShadow ? '0 2px 2px #000, 0 0 5px #000' : 'none');
					updateToggle(name, preferences[name]);
				} else if (name === 'captionBold') {
					setPlayerProperty('--nva-caption-weight', preferences.captionBold ? '800' : '400');
					updateToggle(name, preferences[name]);
				} else if (name === 'filter') {
					if (root.dataset.nvaFilter !== preferences.filter) { root.dataset.nvaFilter = preferences.filter; }
					setPlayerProperty('--nva-video-filter', filterStyles[preferences.filter] || 'none');
					setSummary(name, preferences.filterLabel);
					markSelected(name, preferences.filter);
				} else if (name === 'skipSeconds') {
					updateRange(name, preferences[name], 'sn');
					root.querySelectorAll('[data-nva-skip-label]').forEach(function (node) {
						var value = String(preferences.skipSeconds);
						if (node.textContent !== value) { node.textContent = value; }
					});
				} else if (['numberSeek', 'autoSkip', 'autoNext', 'autoFullscreen'].indexOf(name) > -1) {
					updateToggle(name, preferences[name]);
					if (name === 'autoNext' && autoNext && autoNext.checked !== preferences.autoNext) { autoNext.checked = preferences.autoNext; }
				}
			}

			function applyVisualPreferences() {
				['ratio', 'speed', 'captionsVisible', 'captionSize', 'captionOffset', 'captionColor', 'captionBackground', 'captionFont', 'captionShadow', 'captionBold', 'filter', 'skipSeconds', 'numberSeek', 'autoSkip', 'autoNext', 'autoFullscreen'].forEach(applyVisualPreference);
			}

			function getAssTopMarker(text) {
				var match = String(text || '').match(/^\s*\{\\an8\}\s*/i);
				return match ? match[0] : '';
			}

			function removeCaptionTextPrefix(fragment, length) {
				if (!fragment || !length) { return; }
				var walker = document.createTreeWalker(fragment, window.NodeFilter ? window.NodeFilter.SHOW_TEXT : 4);
				var remaining = length;
				var textNode;
				while (remaining > 0 && (textNode = walker.nextNode())) {
					var value = textNode.nodeValue || '';
					if (remaining >= value.length) {
						remaining -= value.length;
						textNode.nodeValue = '';
					} else {
						textNode.nodeValue = value.slice(remaining);
						remaining = 0;
					}
				}
			}

			function createCaptionLine(cue, marker) {
				var line = document.createElement('span');
				if (typeof cue.getCueAsHTML === 'function') {
					var fragment = cue.getCueAsHTML();
					removeCaptionTextPrefix(fragment, marker.length);
					line.appendChild(fragment);
				} else {
					line.textContent = String(cue.text || '').slice(marker.length);
				}
				return line;
			}

			function clearCaptionDisplay(display) {
				if (!display) { return; }
				if (display.childElementCount) { display.replaceChildren(); }
				display.hidden = true;
			}

			function renderCaptions() {
				if (!captionsDisplay) { return; }
				var captionsEnabled = playbackPhase === 'content' && preferences.captionsVisible && selectedCaption !== '-1';
				clearCaptionDisplay(captionsDisplay);
				clearCaptionDisplay(captionsDisplayTop);
				if (!captionsEnabled || !activeCaptionTrack || !activeCaptionTrack.activeCues) { return; }
				Array.prototype.slice.call(activeCaptionTrack.activeCues).forEach(function (cue) {
					var marker = getAssTopMarker(cue.text);
					var isTopCue = Number(cue.line) === 0 || Boolean(marker);
					var target = isTopCue && captionsDisplayTop ? captionsDisplayTop : captionsDisplay;
					target.appendChild(createCaptionLine(cue, marker));
				});
				captionsDisplay.hidden = !captionsDisplay.childElementCount;
				if (captionsDisplayTop) { captionsDisplayTop.hidden = !captionsDisplayTop.childElementCount; }
			}

			function bindCaptionTrack(track) {
				if (activeCaptionTrack && activeCaptionHandler) { activeCaptionTrack.removeEventListener('cuechange', activeCaptionHandler); }
				activeCaptionTrack = track || null;
				activeCaptionHandler = renderCaptions;
				if (activeCaptionTrack) {
					activeCaptionTrack.mode = 'hidden';
					activeCaptionTrack.addEventListener('cuechange', activeCaptionHandler);
				}
				renderCaptions();
			}

			activeCleanup.push(function () {
				window.clearTimeout(captionBindTimer);
				if (activeCaptionTrack && activeCaptionHandler) { activeCaptionTrack.removeEventListener('cuechange', activeCaptionHandler); }
			});

			function findHlsTextTrack(index) {
				if (!hls || !hls.subtitleTracks[index]) { return null; }
				var info = hls.subtitleTracks[index];
				var uploadedTracks = explicitTrackElements.map(function (element) { return element.track; });
				var tracks = Array.prototype.slice.call(video.textTracks || []).filter(function (track) { return uploadedTracks.indexOf(track) === -1; });
				return tracks.find(function (track) {
					return (info.lang && track.language === info.lang) || (info.name && track.label === info.name);
				}) || tracks[index] || null;
			}

			function reloadExplicitTracksForHls() {
				if (!hls || explicitTracksReloadedForHls || !explicitTrackElements.length) { return; }
				explicitTracksReloadedForHls = true;
				window.clearTimeout(captionBindTimer);
				bindCaptionTrack(null);
				explicitTrackElements = explicitTrackElements.map(function (element) {
					var replacement = element.cloneNode(true);
					if (element.parentNode) { element.parentNode.replaceChild(replacement, element); }
					return replacement;
				});
			}

			function scheduleCaptionTrack(index) {
				window.clearTimeout(captionBindTimer);
				var expectedSelection = 'hls:' + index;
				captionBindTimer = window.setTimeout(function () {
					captionBindTimer = 0;
					if (activeVideo === video && playbackPhase === 'content' && hls && selectedCaption === expectedSelection) { bindCaptionTrack(findHlsTextTrack(index)); }
				}, 80);
			}

			function applyCaptionSelection(value, remember) {
				window.clearTimeout(captionBindTimer);
				selectedCaption = value;
				var captionsAvailable = playbackPhase === 'content';
				explicitTrackElements.forEach(function (element) { element.track.mode = 'disabled'; });
				if (hls) {
					hls.subtitleDisplay = false;
					hls.subtitleTrack = -1;
				}
				bindCaptionTrack(null);
				var label = translated('captionsOff', 'Altyazı Kapalı');
				var language = '';
				if (value.indexOf('native:') === 0) {
					var nativeIndex = Number(value.split(':')[1]);
					if (explicitTrackElements[nativeIndex]) {
						label = explicitTrackElements[nativeIndex].label || explicitTrackElements[nativeIndex].srclang || ('Altyazı ' + (nativeIndex + 1));
						language = explicitTrackElements[nativeIndex].srclang || label;
						if (captionsAvailable) { bindCaptionTrack(explicitTrackElements[nativeIndex].track); }
					}
				} else if (hls && captionsAvailable && value.indexOf('hls:') === 0) {
					var hlsIndex = Number(value.split(':')[1]);
					hls.subtitleTrack = hlsIndex;
					hls.subtitleDisplay = true;
					if (hls.subtitleTracks[hlsIndex]) {
						label = hls.subtitleTracks[hlsIndex].name || hls.subtitleTracks[hlsIndex].lang || ('Altyazı ' + (hlsIndex + 1));
						language = hls.subtitleTracks[hlsIndex].lang || label;
					}
					scheduleCaptionTrack(hlsIndex);
				}
				if (captionSelect) { captionSelect.value = value; }
				setSummary('caption', value === '-1' ? 'Kapalı' : label);
				markSelected('caption', value);
				if (remember) {
					preferences.captionSelection = value === '-1' ? 'off' : captionPreferenceKey(value.split(':')[0], language, label);
					savePreferences();
				}
				if (captionsDisplay) { captionsDisplay.hidden = !captionsAvailable || !preferences.captionsVisible || selectedCaption === '-1'; }
			}

			function buildChoice(container, setting, value, label, onSelect) {
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'nva-player-menu__choice';
				button.dataset.nvaSettingOption = setting;
				button.dataset.value = value;
				button.setAttribute('role', 'radio');
				button.setAttribute('aria-checked', 'false');
				var check = document.createElement('span');
				check.className = 'nva-player-menu__check';
				check.setAttribute('aria-hidden', 'true');
				var text = document.createElement('span');
				text.textContent = label;
				button.appendChild(check);
				button.appendChild(text);
				button.addEventListener('click', function () { onSelect(value, label); });
				container.appendChild(button);
				return button;
			}

			function refreshQualityMenu() {
				if (!qualitySelect || !qualityWrap) { return; }
				qualitySelect.replaceChildren();
				addOption(qualitySelect, '-1', translated('qualityAuto', 'Otomatik'));
				var container = root.querySelector('[data-nva-quality-options]');
				if (container) {
					container.replaceChildren();
					buildChoice(container, 'quality', '-1', translated('qualityAuto', 'Otomatik'), function (value) {
						if (hls) { hls.currentLevel = Number(value); }
						qualitySelect.value = value;
						setSummary('quality', translated('qualityAuto', 'Otomatik'));
						markSelected('quality', value);
					});
				}
				if (hls) {
					hls.levels.forEach(function (level, index) {
						var label = formatQuality(level);
						addOption(qualitySelect, String(index), label);
						if (container) {
							buildChoice(container, 'quality', String(index), label, function (value) {
								hls.currentLevel = Number(value);
								qualitySelect.value = value;
								setSummary('quality', label);
								markSelected('quality', value);
							});
						}
					});
				}
				qualityWrap.hidden = !hls || hls.levels.length < 2;
				var entry = root.querySelector('[data-nva-menu-entry="quality"]');
				if (entry) { entry.disabled = !hls || !hls.levels.length; }
				setSummary('quality', translated('qualityAuto', 'Otomatik'));
				markSelected('quality', '-1');
			}

			function refreshAudioMenu() {
				if (!audioSelect || !audioWrap) { return; }
				audioSelect.replaceChildren();
				var container = root.querySelector('[data-nva-audio-options]');
				if (container) { container.replaceChildren(); }
				if (hls) {
					hls.audioTracks.forEach(function (track, index) {
						var label = track.name || track.lang || ('Ses ' + (index + 1));
						addOption(audioSelect, String(index), label);
						if (container) {
							buildChoice(container, 'audio', String(index), label, function (value) {
								hls.audioTrack = Number(value);
								audioSelect.value = value;
								setSummary('audio', label);
								markSelected('audio', value);
							});
						}
					});
				}
				var active = hls ? String(Math.max(0, hls.audioTrack)) : '0';
				audioSelect.value = active;
				audioWrap.hidden = !hls || hls.audioTracks.length < 2;
				var entry = root.querySelector('[data-nva-menu-entry="audio"]');
				if (entry) { entry.disabled = !hls || !hls.audioTracks.length; }
				var activeTrack = hls && hls.audioTracks[Number(active)];
				setSummary('audio', activeTrack ? (activeTrack.name || activeTrack.lang || 'Varsayılan') : 'Varsayılan');
				markSelected('audio', active);
			}

			function refreshCaptionMenu() {
				if (!captionSelect || !captionWrap) { return; }
				captionSelect.replaceChildren();
				addOption(captionSelect, '-1', translated('captionsOff', 'Altyazı Kapalı'));
				var container = root.querySelector('[data-nva-caption-options]');
				if (container) {
					container.replaceChildren();
					buildChoice(container, 'caption', '-1', translated('captionsOff', 'Altyazı Kapalı'), function () { applyCaptionSelection('-1', true); });
				}
				var selected = '-1';
				var remembered = '';
				if (hls) {
					hls.subtitleTracks.forEach(function (track, index) {
						var label = track.name || track.lang || ('Altyazı ' + (index + 1));
						var value = 'hls:' + index;
						addOption(captionSelect, value, label);
						if (container) { buildChoice(container, 'caption', value, label, function (choice) { applyCaptionSelection(choice, true); }); }
						if (preferences.captionSelection === captionPreferenceKey('hls', track.lang || label, label)) { remembered = value; }
					});
					if (hls.subtitleTrack > -1) { selected = 'hls:' + hls.subtitleTrack; }
				}
				explicitTrackElements.forEach(function (element, index) {
					var label = element.label || element.srclang || ('Altyazı ' + (index + 1));
					var value = 'native:' + index;
					addOption(captionSelect, value, label);
					if (container) { buildChoice(container, 'caption', value, label, function (choice) { applyCaptionSelection(choice, true); }); }
					if (element.default) { selected = value; }
					if (preferences.captionSelection === captionPreferenceKey('native', element.srclang || label, label)) { remembered = value; }
				});
				if (preferences.captionSelection === 'off') { selected = '-1'; }
				else if (remembered) { selected = remembered; }
				var hasCaptions = Boolean((hls && hls.subtitleTracks.length) || explicitTrackElements.length);
				captionWrap.hidden = !hasCaptions;
				var entry = root.querySelector('[data-nva-menu-entry="caption"]');
				if (entry) { entry.disabled = !hasCaptions; }
				applyCaptionSelection(hasCaptions ? selected : '-1', false);
			}

			function showSettingsView(name, focusFirst) {
				if (!settingsPanel) { return; }
				settingsPanel.querySelectorAll('[data-nva-settings-view]').forEach(function (view) {
					view.hidden = view.dataset.nvaSettingsView !== name;
				});
				settingsPanel.dataset.currentView = name;
				settingsPanel.scrollTop = 0;
				if (focusFirst) {
					var first = settingsPanel.querySelector('[data-nva-settings-view="' + name + '"] button:not([disabled]), [data-nva-settings-view="' + name + '"] input:not([disabled])');
					if (first) { first.focus(); }
				}
			}

			function openSettings() {
				if (!settingsPanel) { return; }
				closeEpisodeDrawer(false);
				settingsPanel.hidden = false;
				root.classList.add('has-open-panel', 'has-visible-controls');
				settingsToggle.setAttribute('aria-expanded', 'true');
				showSettingsView('root', true);
			}

			if (settingsToggle && settingsPanel) {
				settingsToggle.addEventListener('click', function () {
					if (settingsPanel.hidden) { openSettings(); } else { closeSettings(root, true); }
				});
				settingsPanel.querySelectorAll('[data-nva-settings-open]').forEach(function (button) {
					button.addEventListener('click', function () { showSettingsView(button.dataset.nvaSettingsOpen, true); });
				});
				settingsPanel.querySelectorAll('[data-nva-settings-back]').forEach(function (button) {
					button.addEventListener('click', function () { showSettingsView(button.dataset.nvaSettingsBack, true); });
				});
				root.addEventListener('pointerdown', function (event) {
					if (!settingsPanel.hidden && !settingsPanel.contains(event.target) && !settingsToggle.contains(event.target)) { closeSettings(root, false); }
				});
			}

			root.querySelectorAll('[data-nva-setting-option="ratio"]').forEach(function (button) {
				button.addEventListener('click', function () {
					preferences.ratio = button.dataset.value;
					savePreferences();
					applyVisualPreference('ratio');
				});
			});
			root.querySelectorAll('[data-nva-setting-option="speed"]').forEach(function (button) {
				button.addEventListener('click', function () {
					preferences.speed = Number(button.dataset.value);
					savePreferences();
					applyVisualPreference('speed');
				});
			});
			root.querySelectorAll('[data-nva-setting-option="captionColor"]').forEach(function (button) {
				button.addEventListener('click', function () {
					preferences.captionColor = button.dataset.value;
					preferences.captionColorLabel = button.dataset.label || button.textContent.trim();
					savePreferences();
					applyVisualPreference('captionColor');
				});
			});
			root.querySelectorAll('[data-nva-setting-option="captionFont"]').forEach(function (button) {
				button.addEventListener('click', function () {
					preferences.captionFont = button.dataset.value;
					savePreferences();
					applyVisualPreference('captionFont');
				});
			});
			root.querySelectorAll('[data-nva-setting-option="filter"]').forEach(function (button) {
				button.addEventListener('click', function () {
					preferences.filter = button.dataset.value;
					preferences.filterLabel = button.dataset.label || button.textContent.trim();
					savePreferences();
					applyVisualPreference('filter');
				});
			});

			root.querySelectorAll('[data-nva-setting-toggle]').forEach(function (input) {
				input.addEventListener('change', function () {
					var name = input.dataset.nvaSettingToggle;
					preferences[name] = input.checked;
					if (name === 'autoNext' && autoNext) {
						autoNext.checked = input.checked;
						try { localStorage.setItem('nva-auto-next', input.checked ? '1' : '0'); } catch (error) { /* Compatibility key is optional. */ }
					}
					savePreferences();
					applyVisualPreference(name);
					if (name === 'captionsVisible') { renderCaptions(); }
				});
			});

			root.querySelectorAll('[data-nva-setting-range]').forEach(function (input) {
				input.addEventListener('input', function () {
					var name = input.dataset.nvaSettingRange;
					preferences[name] = Number(input.value);
					savePreferences(true);
					applyVisualPreference(name);
				});
				input.addEventListener('change', persistPreferences);
			});

			var resetCaptions = root.querySelector('[data-nva-caption-reset]');
			if (resetCaptions) {
				resetCaptions.addEventListener('click', function () {
					Object.keys(captionDefaults).forEach(function (key) { preferences[key] = captionDefaults[key]; });
					savePreferences();
					Object.keys(captionDefaults).forEach(applyVisualPreference);
				});
			}

			if (playButton) { playButton.addEventListener('click', function () { togglePlay(true); }); }
			if (bigPlay) { bigPlay.addEventListener('click', function () { togglePlay(true); }); }
			video.addEventListener('click', function () { togglePlay(true); });
			video.addEventListener('dblclick', toggleFullscreen);

			var rewindButton = root.querySelector('[data-nva-rewind]');
			var forwardButton = root.querySelector('[data-nva-forward]');
			if (rewindButton) { rewindButton.addEventListener('click', function () { skipDisplayTime(-preferences.skipSeconds); }); }
			if (forwardButton) { forwardButton.addEventListener('click', function () { skipDisplayTime(preferences.skipSeconds); }); }

			if (seek) {
				seek.addEventListener('input', function () {
					var total = getDisplayDuration();
					if (total) { seekDisplayTime((Number(seek.value) / 100) * total); }
				});
			}
			if (volume) {
				volume.addEventListener('input', function () {
					video.muted = false;
					video.volume = Number(volume.value);
				});
			}
			if (muteButton) {
				muteButton.addEventListener('click', function () {
					video.muted = !video.muted;
					updateMuteState();
				});
			}
			if (speedSelect) { speedSelect.addEventListener('change', function () { preferences.speed = Number(speedSelect.value); savePreferences(); applyVisualPreference('speed'); }); }
			var fullscreenButton = root.querySelector('[data-nva-player-fullscreen]');
			if (fullscreenButton) { fullscreenButton.addEventListener('click', toggleFullscreen); }

			var episodesButton = root.querySelector('[data-nva-episodes-toggle]');
			if (episodesButton) {
				episodesButton.addEventListener('click', function () {
					if (episodeDrawer && !episodeDrawer.hidden) { closeEpisodeDrawer(true); } else { openEpisodeDrawer(episodesButton); }
				});
			}

			var pipButton = root.querySelector('[data-nva-pip]');
			if (pipButton) {
				if (!document.pictureInPictureEnabled || !video.requestPictureInPicture) {
					pipButton.hidden = true;
				} else {
					pipButton.addEventListener('click', function () {
						if (document.pictureInPictureElement) {
							document.exitPictureInPicture().catch(function () {});
						} else {
							video.requestPictureInPicture().catch(function () { NVAApp.toast('Resim içinde resim açılamadı.', 'error'); });
						}
					});
				}
			}

			if (qualitySelect) {
				qualitySelect.addEventListener('change', function () { if (hls) { hls.currentLevel = Number(qualitySelect.value); } });
			}
			if (audioSelect) {
				audioSelect.addEventListener('change', function () { if (hls) { hls.audioTrack = Number(audioSelect.value); } });
			}
			if (captionSelect) {
				captionSelect.addEventListener('change', function () { applyCaptionSelection(captionSelect.value, true); });
			}
			if (tryNext) {
				tryNext.addEventListener('click', function () {
					var nextSource = getNextSourceButton();
					if (nextSource) { nextSource.click(); }
				});
			}

			video.addEventListener('loadstart', function () {
				if (!destroyed) { setStatus(true, translated('playerLoading', 'Video hazırlanıyor…')); }
			});
			video.addEventListener('waiting', function () {
				if (!destroyed && !video.paused) { setStatus(true, 'Bağlantı bekleniyor…'); }
			});
			video.addEventListener('canplay', function () {
				if (destroyed) { return; }
				if (playbackPhase === 'intro') {
					window.clearTimeout(introLoadTimer);
					introLoadTimer = 0;
				}
				setStatus(false);
				if (playWhenReady && video.paused) { requestPlayback(false); }
			});
			video.addEventListener('playing', function () {
				if (playbackPhase === 'intro') { introPlaybackStarted = true; }
				playWhenReady = false;
				setStatus(false);
				updatePlayState();
				showControls();
			});
			video.addEventListener('play', updatePlayState);
			video.addEventListener('pause', updatePlayState);
			video.addEventListener('volumechange', updateMuteState);
			video.addEventListener('loadedmetadata', function () {
				if (destroyed) { return; }
				applyVisualPreference('speed');
				if (playbackPhase === 'intro') {
					if (!Number.isFinite(video.duration) || video.duration <= 0) {
						fallbackFromIntro();
						return;
					}
					introDuration = video.duration;
					sessionIntroDuration = introDuration;
					sessionIntroState = 'available';
					var maximumIntroTime = Math.max(0, introDuration - 0.05);
					if (desiredIntroTime > 0) { video.currentTime = Math.min(desiredIntroTime, maximumIntroTime); }
					desiredIntroTime = 0;
					disableCaptionsForIntro();
					updateTimeline();
					updateBuffered();
					updateChapterMarkers();
					return;
				}
				if (playbackPhase !== 'content') { return; }
				contentMetadataReady = true;
				if (Number.isFinite(video.duration) && video.duration > 0) {
					contentDuration = video.duration;
					contentIsLive = hlsLiveKnown === true;
				} else if (contentDescriptor && contentDescriptor.kind === 'hls') {
					contentIsLive = true;
				}
				if (desiredContentTime !== null) {
					var maximumContentTime = getContentDuration() ? Math.max(0, getContentDuration() - 0.05) : desiredContentTime;
					video.currentTime = Math.min(desiredContentTime, maximumContentTime);
					desiredContentTime = null;
					resumeApplied = true;
				} else {
					applyResume();
				}
				if (hasSourceSwitchState) {
					pendingSourceContentTime = null;
					pendingSourceShouldPlay = null;
					sourceSwitchContentTime = null;
					hasSourceSwitchState = false;
				}
				updateTimeline();
				updateBuffered();
				updateChapterMarkers();
				refreshCaptionMenu();
			});
			video.addEventListener('durationchange', function () {
				if (destroyed) { return; }
				if (playbackPhase === 'intro' && Number.isFinite(video.duration) && video.duration > 0) {
					introDuration = video.duration;
					sessionIntroDuration = introDuration;
					sessionIntroState = 'available';
				} else if (playbackPhase === 'content' && Number.isFinite(video.duration) && video.duration > 0) {
					contentDuration = video.duration;
					contentIsLive = hlsLiveKnown === true;
				}
				updateTimeline();
				updateBuffered();
				updateChapterMarkers();
			});
			video.addEventListener('progress', updateBuffered);
			video.addEventListener('timeupdate', function () {
				updateTimeline();
				if (playbackPhase !== 'content') { return; }
				if (!safeIntroEnd && !safeEndingStart) { updateChapterMarkers(); }
				if (preferences.autoSkip && safeIntroEnd && !introSkipped && video.currentTime > 0.2 && video.currentTime < safeIntroEnd - 0.2) {
					introSkipped = true;
					video.currentTime = safeIntroEnd;
					NVAApp.toast('İntro otomatik atlandı.');
				}
				var contentLength = getContentDuration();
				if (preferences.autoSkip && safeEndingStart && contentLength && !endingSkipped && video.currentTime >= safeEndingStart && video.currentTime < contentLength - 1) {
					endingSkipped = true;
					video.currentTime = Math.max(0, contentLength - 0.25);
					NVAApp.toast('Ending otomatik atlandı.');
				}
				var now = Date.now();
				if (now - saveTimer > 12000) { saveTimer = now; saveProgress(video, false); }
			});
			video.addEventListener('ended', function () {
				updatePlayState();
				if (playbackPhase === 'intro') {
					startContent(desiredContentTime, true);
					return;
				}
				if (playbackPhase !== 'content') { return; }
				saveProgress(video, true);
				if (preferences.autoNext && nextUrl) { window.location.assign(nextUrl); }
			});
			video.addEventListener('error', function () {
				if (destroyed) { return; }
				if (playbackPhase === 'intro') {
					fallbackFromIntro();
					return;
				}
				if (playbackPhase === 'content') { showError(translated('playerError', 'Video kaynağı yüklenemedi.')); }
			});

			try { pointerInsidePlayer = root.matches(':hover'); } catch (error) { pointerInsidePlayer = false; }
			root.addEventListener('mouseenter', function () {
				if (touchControlsActive) { return; }
				pointerInsidePlayer = true;
				showControls();
			});
			root.addEventListener('mousemove', function () {
				if (touchControlsActive) { return; }
				pointerInsidePlayer = true;
				var now = window.performance && typeof window.performance.now === 'function' ? window.performance.now() : Date.now();
				if (root.classList.contains('has-visible-controls') && lastPointerControlRefresh && now - lastPointerControlRefresh < 120) { return; }
				lastPointerControlRefresh = now;
				showControls();
			});
			root.addEventListener('touchstart', function () {
				if (isPlayerFullscreen()) {
					showControls();
					return;
				}
				touchControlsActive = true;
				showControls();
				window.clearTimeout(touchControlsTimer);
				touchControlsTimer = window.setTimeout(function () {
					touchControlsTimer = 0;
					touchControlsActive = false;
					if (!isPlayerFullscreen()) { syncWindowedControls(); }
				}, 2600);
			}, { passive: true });
			root.addEventListener('focusin', showControls);
			root.addEventListener('focusout', function () {
				window.setTimeout(function () { if (!destroyed) { showControls(); } }, 0);
			});
			root.addEventListener('mouseleave', function () {
				pointerInsidePlayer = false;
				lastPointerControlRefresh = 0;
				showControls();
			});
			var handlePlayerResize = function () { updateCaptionViewportSize(); };
			var captionResizeObserver = window.ResizeObserver ? new window.ResizeObserver(handlePlayerResize) : null;
			if (captionResizeObserver) { captionResizeObserver.observe(root); }
			window.addEventListener('resize', handlePlayerResize);
			activeCleanup.push(function () {
				window.clearTimeout(touchControlsTimer);
				if (captionResizeObserver) { captionResizeObserver.disconnect(); }
				window.removeEventListener('resize', handlePlayerResize);
			});
			var handleFullscreenChange = function () {
				window.clearTimeout(touchControlsTimer);
				touchControlsTimer = 0;
				touchControlsActive = false;
				if (!isPlayerFullscreen()) {
					try { pointerInsidePlayer = root.matches(':hover'); } catch (error) { pointerInsidePlayer = false; }
				}
				updateCaptionViewportSize();
				showControls();
			};
			document.addEventListener('fullscreenchange', handleFullscreenChange);
			activeCleanup.push(function () { document.removeEventListener('fullscreenchange', handleFullscreenChange); });
			root.addEventListener('keydown', function (event) {
				showControls();
				if (!isPlayerFullscreen()) { window.setTimeout(function () { if (!destroyed) { showControls(); } }, 0); }
				var key = event.key.toLowerCase();
				if (key === 'escape') {
					if (settingsPanel && !settingsPanel.hidden) {
						var currentView = settingsPanel.querySelector('[data-nva-settings-view="' + settingsPanel.dataset.currentView + '"]');
						var backButton = currentView ? currentView.querySelector('[data-nva-settings-back]') : null;
						if (backButton) { showSettingsView(backButton.dataset.nvaSettingsBack, true); }
						else { closeSettings(root, true); }
						event.preventDefault();
					} else if (episodeDrawer && !episodeDrawer.hidden) {
						closeEpisodeDrawer(true);
						event.preventDefault();
					}
					return;
				}
				if (/^(INPUT|SELECT|BUTTON|TEXTAREA)$/.test(event.target.tagName)) { return; }
				if (key === ' ' || key === 'k') { event.preventDefault(); togglePlay(true); }
				else if (key === 'arrowleft') { event.preventDefault(); skipDisplayTime(-preferences.skipSeconds); }
				else if (key === 'arrowright') { event.preventDefault(); skipDisplayTime(preferences.skipSeconds); }
				else if (key === 'm') { video.muted = !video.muted; }
				else if (key === 'f') { toggleFullscreen(); }
				else if (key === 'c') { preferences.captionsVisible = !preferences.captionsVisible; savePreferences(); applyVisualPreference('captionsVisible'); renderCaptions(); }
				else if (preferences.numberSeek && /^[0-9]$/.test(key) && getDisplayDuration()) { seekDisplayTime((Number(key) / 10) * getDisplayDuration()); }
			});

			function initHls(sourceUrl) {
				if (destroyed || playbackPhase !== 'content') { return; }
				try {
					sourceUrl = nvaRequireSafeBrowserMediaUrl(sourceUrl);
				} catch (error) {
					showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
					return;
				}
				destroyLocalHls(false);
				mediaRecoveryTried = false;
				explicitTracksReloadedForHls = false;
				if (window.Hls && window.Hls.isSupported()) {
					var instance = new window.Hls({
						enableWorker: true,
						capLevelToPlayerSize: true,
						maxBufferLength: 30,
						backBufferLength: 30,
						xhrSetup: nvaHlsXhrSetup,
						fetchSetup: nvaHlsFetchSetup,
						manifestLoadPolicy: {
							default: {
								maxTimeToFirstByteMs: 8000,
								maxLoadTimeMs: 12000,
								timeoutRetry: { maxNumRetry: 1, retryDelayMs: 500, maxRetryDelayMs: 1000 },
								errorRetry: { maxNumRetry: 1, retryDelayMs: 500, maxRetryDelayMs: 1000 }
							}
						}
					});
					hls = instance;
					activeHls = instance;
					instance.loadSource(sourceUrl);
					instance.attachMedia(video);

					function isCurrentHls() {
						return !destroyed && playbackPhase === 'content' && hls === instance && activeVideo === video;
					}

					function restoreHlsSelections() {
						if (savedHlsLevel !== null && savedHlsLevel >= -1 && savedHlsLevel < instance.levels.length && instance.manualLevel !== savedHlsLevel) {
							instance.currentLevel = savedHlsLevel;
						}
						if (savedAudioTrack !== null && savedAudioTrack >= 0 && savedAudioTrack < instance.audioTracks.length && instance.audioTrack !== savedAudioTrack) {
							instance.audioTrack = savedAudioTrack;
						}
					}

					instance.on(window.Hls.Events.MANIFEST_PARSED, function () {
						if (!isCurrentHls()) { return; }
						restoreHlsSelections();
						reloadExplicitTracksForHls();
						refreshQualityMenu();
						refreshAudioMenu();
						refreshCaptionMenu();
						setStatus(false);
						if (playWhenReady && video.readyState >= 3 && video.paused) { requestPlayback(false); }
					});
					instance.on(window.Hls.Events.LEVEL_LOADED, function (event, data) {
						if (!isCurrentHls()) { return; }
						var details = data && data.details ? data.details : {};
						hlsLiveKnown = Boolean(details.live);
						contentIsLive = hlsLiveKnown;
						if (!contentIsLive && Number(details.totalduration) > 0) { contentDuration = Number(details.totalduration); }
						updateTimeline();
						updateBuffered();
						updateChapterMarkers();
					});
					instance.on(window.Hls.Events.LEVEL_SWITCHED, function (event, data) {
						if (!isCurrentHls()) { return; }
						var automatic = instance.autoLevelEnabled || instance.manualLevel === -1;
						var value = !automatic && data.level > -1 ? String(data.level) : '-1';
						setSummary('quality', value === '-1' ? translated('qualityAuto', 'Otomatik') : formatQuality(instance.levels[data.level]));
						markSelected('quality', value);
						if (qualitySelect) { qualitySelect.value = value; }
					});
					instance.on(window.Hls.Events.AUDIO_TRACKS_UPDATED, function () {
						if (!isCurrentHls()) { return; }
						restoreHlsSelections();
						refreshAudioMenu();
					});
					instance.on(window.Hls.Events.AUDIO_TRACK_SWITCHED, function (event, data) {
						if (!isCurrentHls()) { return; }
						var track = instance.audioTracks[data.id];
						if (track) { setSummary('audio', track.name || track.lang || ('Ses ' + (data.id + 1))); markSelected('audio', String(data.id)); }
					});
					instance.on(window.Hls.Events.SUBTITLE_TRACKS_UPDATED, function () {
						if (isCurrentHls()) { refreshCaptionMenu(); }
					});
					instance.on(window.Hls.Events.SUBTITLE_TRACK_SWITCH, function (event, data) {
						if (isCurrentHls() && data.id > -1) { scheduleCaptionTrack(data.id); }
					});
					instance.on(window.Hls.Events.ERROR, function (event, data) {
						if (!isCurrentHls()) { return; }
						if (!data.fatal) { return; }
						if (data.type === window.Hls.ErrorTypes.MEDIA_ERROR && !mediaRecoveryTried) {
							mediaRecoveryTried = true;
							instance.recoverMediaError();
							return;
						}
						showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
					});
				} else if (video.canPlayType('application/vnd.apple.mpegurl')) {
					// Native HLS fetches child playlists/segments inside the media stack, so
					// JavaScript hooks cannot inspect them; CSP/server validation must contain that path.
					video.src = sourceUrl;
					video.load();
				} else {
					showError(translated('hlsUnsupported', 'Bu tarayıcı HLS oynatmayı desteklemiyor.'));
				}
			}

			if (kind === 'hls' || kind === 'media') {
				prepareResolvedContent({ kind: kind, url: streamUrl });
			} else if (kind === 'premium') {
				var premiumProvider = root.dataset.premiumProvider;
				var requestType = premiumProvider === 'dailymotion' ? 'DM_REQUEST' : premiumProvider === 'doodstream' ? 'DOOD_REQUEST' : '';
				var responseType = premiumProvider === 'dailymotion' ? 'DM_RESPONSE' : premiumProvider === 'doodstream' ? 'DOOD_RESPONSE' : '';
				var premiumRequestId = nvaCreatePremiumRequestId();
				var requestSent = false;
				var responseSettled = false;
				setStatus(true, translated('playerConnectingPremium', 'Premium sunuculara bağlanılıyor...'));
				if (!requestType || !responseType || !nvaIsValidPremiumRequestId(premiumRequestId)) {
					showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
					return;
				}

				function showExtensionRequired() {
					var message = translated('playerExtRequired', 'Premium bağlantı kurulamadı. Video oynatıcı eklentisi eksik.');
					showError(message);
					if (!errorText) { return; }
					var configuredLinks = [
						['Chrome Eklentisi', NVATheme.premiumExtChrome],
						['Firefox Eklentisi', NVATheme.premiumExtFirefox],
						['Opera Eklentisi', NVATheme.premiumExtOpera]
					];
					errorText.textContent = message;
					configuredLinks.forEach(function (link) {
						if (!link[1]) { return; }
						var safeDownloadUrl = nvaGetSafeBrowserMediaUrl(link[1]);
						if (!safeDownloadUrl) { return; }
						errorText.appendChild(document.createTextNode(' '));
						var anchor = document.createElement('a');
						anchor.className = 'nva-button nva-button--primary';
						anchor.href = safeDownloadUrl;
						anchor.target = '_blank';
						anchor.rel = 'noopener noreferrer';
						anchor.textContent = link[0];
						errorText.appendChild(anchor);
					});
				}

				function requestPremiumSource() {
					if (requestSent) { return; }
					requestSent = true;
					window.clearTimeout(video._premiumConnectionTimer);
					window.postMessage({ type: requestType, url: streamUrl, request_id: premiumRequestId }, window.location.origin);
				}

				var messageHandler = function (event) {
					if (destroyed || responseSettled) { return; }
					if (event.source !== window || event.origin !== window.location.origin || !event.data ||
						event.data.request_id !== premiumRequestId || !event.data.type) { return; }
					if (event.data.type === 'NVA_EXTENSION_PONG') {
						requestPremiumSource();
						return;
					}
					if (!requestSent || responseType !== event.data.type) { return; }
					responseSettled = true;
					window.clearTimeout(video._premiumConnectionTimer);
					window.removeEventListener('message', messageHandler);
					video._premiumMessageHandler = null;
					var response = event.data.payload;
					if (!response || !response.success) {
						showError(translated('playerPremiumError', 'Video servisine bağlanılamadı. Lütfen daha sonra tekrar deneyin.'));
						return;
					}
					var safeResponsePoster = response.poster ? nvaGetSafeDailymotionBrowserAssetUrl(response.poster) : '';
					if (safeResponsePoster && page.dataset.playerPosterCustom !== '1') { video.setAttribute('poster', safeResponsePoster); }
					if (responseType === 'DM_RESPONSE' && response.source) {
						var safeDailymotionSource = nvaGetSafeDailymotionBrowserAssetUrl(response.source);
						if (safeDailymotionSource) { prepareResolvedContent({ kind: 'hls', url: safeDailymotionSource }); }
						else { showError(translated('playerError', 'Video kaynağı yüklenemedi.')); }
					} else if (responseType === 'DOOD_RESPONSE' && response.mp4_url) {
						var safePremiumMediaUrl = nvaGetSafeBrowserMediaUrl(response.mp4_url);
						if (safePremiumMediaUrl) { prepareResolvedContent({ kind: 'media', url: safePremiumMediaUrl }); }
						else { showError(translated('playerError', 'Video kaynağı yüklenemedi.')); }
					} else {
						showError(translated('playerError', 'Video kaynağı yüklenemedi.'));
					}
				};
				window.addEventListener('message', messageHandler);
				video._premiumMessageHandler = messageHandler;
				window.postMessage({ type: 'NVA_EXTENSION_PING', request_id: premiumRequestId }, window.location.origin);
				video._premiumConnectionTimer = window.setTimeout(function () {
					if (document.getElementById('namevtanime-extension-installed')) {
						requestPremiumSource();
					} else {
						showExtensionRequired();
					}
				}, 1000);
			}

			applyVisualPreferences();
			showControls();
			refreshQualityMenu();
			refreshAudioMenu();
			refreshCaptionMenu();
			updatePlayState();
			updateMuteState();
			updateTimeline();
			if (playbackPhase === 'content' && video.readyState >= 1) { contentMetadataReady = true; applyResume(); updateChapterMarkers(); }
			if (playbackPhase !== 'preparing' && video.readyState >= 3) { setStatus(false); }
		}

		function bindPlayer() {
			destroyActivePlayer();
			closeEpisodeDrawer(false);
			var nativePlayer = frame ? frame.querySelector('[data-nva-native-player]') : null;
			page.classList.toggle('nva-has-native-player', Boolean(nativePlayer));
			if (nativePlayer) {
				bindNativePlayer(nativePlayer);
			} else {
				saveIframeHistory();
			}
		}

		function selectSource(button, announce) {
			if (activeVideo) {
				var outgoingProgress = typeof activeVideo._nvaContentProgress === 'function' ? activeVideo._nvaContentProgress() : null;
				if (outgoingProgress && Number.isFinite(outgoingProgress.position)) {
					pendingSourceContentTime = Math.max(0, outgoingProgress.position);
					pendingSourceShouldPlay = !activeVideo.paused && !activeVideo.ended;
				} else if (pendingSourceShouldPlay === null) {
					pendingSourceShouldPlay = !activeVideo.paused && !activeVideo.ended;
				}
				saveProgress(activeVideo, false);
			}
			var template = Array.prototype.slice.call(page.querySelectorAll('template[data-nva-source-template]')).find(function (item) {
				return item.dataset.nvaSourceTemplate === button.dataset.nvaSource;
			});
			if (!template || !frame) { return; }
			frame.replaceChildren(template.content.cloneNode(true));
			page.querySelectorAll('[data-nva-source]').forEach(function (item) {
				var active = item === button;
				item.classList.toggle('is-active', active);
				item.setAttribute('aria-pressed', active ? 'true' : 'false');
			});
			var reportSelect = page.querySelector('[data-nva-report-form] select[name="source"]');
			if (reportSelect) { reportSelect.value = button.dataset.sourceName; }
			bindPlayer();
			if (announce) { NVAApp.toast(button.dataset.sourceName + ' kaynağı seçildi.'); }
		}

		page.querySelectorAll('[data-nva-source]').forEach(function (button) {
			button.addEventListener('click', function () { selectSource(button, true); });
		});

		if (autoNext) {
			autoNext.checked = preferences.autoNext;
			autoNext.addEventListener('change', function () {
				preferences.autoNext = autoNext.checked;
				savePreferences();
				try { localStorage.setItem('nva-auto-next', autoNext.checked ? '1' : '0'); } catch (error) { /* Current-page state still works. */ }
			});
		}

		var outerFullscreen = page.querySelector('[data-nva-fullscreen]');
		if (outerFullscreen) {
			outerFullscreen.addEventListener('click', function () {
				if (stage.requestFullscreen) { stage.requestFullscreen().catch(function () { NVAApp.toast('Tam ekran açılamadı.', 'error'); }); }
			});
		}
		var lightsButton = page.querySelector('[data-nva-lights]');
		if (lightsButton) {
			lightsButton.addEventListener('click', function (event) {
				var active = document.body.classList.toggle('nva-lights-off');
				event.currentTarget.setAttribute('aria-pressed', active ? 'true' : 'false');
				event.currentTarget.querySelector('span').textContent = active ? 'Işıkları Aç' : 'Işıkları Kapat';
			});
		}

		var seasonSelect = page.querySelector('[data-nva-watch-season]');
		if (seasonSelect) {
			seasonSelect.addEventListener('change', function () {
				page.querySelectorAll('[data-nva-watch-season-panel]').forEach(function (panel) { panel.hidden = panel.dataset.nvaWatchSeasonPanel !== seasonSelect.value; });
			});
		}

		page.querySelectorAll('[data-nva-player-season-toggle]').forEach(function (button) {
			button.addEventListener('click', function () {
				var section = button.closest('.nva-player-season');
				var panel = section.querySelector('[data-nva-player-season-episodes]');
				var willOpen = button.getAttribute('aria-expanded') !== 'true';
				page.querySelectorAll('.nva-player-season').forEach(function (other) {
					other.classList.remove('is-open');
					var otherButton = other.querySelector('[data-nva-player-season-toggle]');
					var otherPanel = other.querySelector('[data-nva-player-season-episodes]');
					if (otherButton) { otherButton.setAttribute('aria-expanded', 'false'); }
					if (otherPanel) { otherPanel.hidden = true; }
				});
				if (willOpen) {
					section.classList.add('is-open');
					button.setAttribute('aria-expanded', 'true');
					panel.hidden = false;
				}
			});
		});
		page.querySelectorAll('[data-nva-player-episodes-close]').forEach(function (button) {
			button.addEventListener('click', function () { closeEpisodeDrawer(true); });
		});
		if (episodeDrawer) {
			episodeDrawer.addEventListener('keydown', function (event) {
				if (event.key !== 'Tab' || episodeDrawer.hidden) { return; }
				var focusable = Array.prototype.slice.call(episodeDrawer.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])')).filter(function (element) {
					return !element.hidden && element.offsetParent !== null;
				});
				if (!focusable.length) { return; }
				var first = focusable[0];
				var last = focusable[focusable.length - 1];
				if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
				else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
			});
		}
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && episodeDrawer && !episodeDrawer.hidden && (!activeRoot || !activeRoot.contains(event.target))) {
				event.preventDefault();
				closeEpisodeDrawer(true);
			}
		});

		var reportModal = page.querySelector('[data-nva-report-modal]');
		var reportOpen = page.querySelector('[data-nva-report-open]');
		if (reportOpen) { reportOpen.addEventListener('click', function (event) { NVAApp.openOverlay(reportModal, event.currentTarget); }); }
		page.querySelectorAll('[data-nva-report-close]').forEach(function (button) { button.addEventListener('click', function () { NVAApp.closeOverlay(reportModal); }); });
		var reportForm = page.querySelector('[data-nva-report-form]');
		if (reportForm) {
			reportForm.addEventListener('submit', function (event) {
				event.preventDefault();
				var form = event.currentTarget;
				var data = Object.fromEntries(new FormData(form).entries());
				var submit = form.querySelector('[type="submit"]');
				submit.disabled = true;
				NVAApp.request('nva_report_source', data).then(function (result) {
					NVAApp.toast(result.message);
					form.reset();
					NVAApp.closeOverlay(reportModal);
				}).catch(function (error) {
					NVAApp.toast(error.message, 'error');
				}).finally(function () { submit.disabled = false; });
			});
		}

		window.addEventListener('pagehide', function (event) {
			persistPreferences();
			if (activeVideo) { saveProgress(activeVideo, false); }
			if (!event.persisted) { destroyActivePlayer(); }
		});
		window.addEventListener('pageshow', function (event) {
			if (event.persisted && !activeVideo) { bindPlayer(); }
		});
		bindPlayer();
	});
})();
