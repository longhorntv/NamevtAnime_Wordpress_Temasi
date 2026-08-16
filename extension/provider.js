(function (root) {
	'use strict';

	function hostMatches(host, domain) {
		host = String(host || '').toLowerCase().replace(/\.$/, '');
		domain = String(domain || '').toLowerCase().replace(/^\.|\.$/g, '');
		return Boolean(host && domain && (host === domain || host.slice(-(domain.length + 1)) === '.' + domain));
	}

	function cleanDailymotionId(value) {
		var match = String(value || '').trim().match(/^([A-Za-z0-9]{4,64})$/);
		return match ? match[1] : '';
	}

	function getDailymotionVideoId(value) {
		var input = String(value || '').trim();
		if (/^[A-Za-z0-9]{4,64}$/.test(input)) {
			return input;
		}

		var parsed;
		try {
			parsed = new URL(input);
		} catch (error) {
			return '';
		}

		if ('https:' !== parsed.protocol) {
			return '';
		}

		var host = parsed.hostname.toLowerCase().replace(/^www\./, '');
		if (hostMatches(host, 'dai.ly')) {
			return cleanDailymotionId(parsed.pathname.replace(/^\/+/, '').split('/')[0]);
		}

		if (!hostMatches(host, 'dailymotion.com')) {
			return '';
		}

		var queryId = parsed.searchParams.get('video');
		if (queryId) {
			return cleanDailymotionId(queryId);
		}

		var pathMatch = parsed.pathname.match(/\/(?:embed\/)?video\/([A-Za-z0-9]{4,64})/i);
		return pathMatch ? pathMatch[1] : '';
	}

	function isSupportedDoodstreamUrl(value) {
		var parsed;
		try {
			parsed = new URL(String(value || '').trim());
		} catch (error) {
			return false;
		}
		if ('https:' !== parsed.protocol) {
			return false;
		}

		return [
			'dood.watch',
			'dood.video',
			'dood.ws',
			'dood.to',
			'doodstream.com',
			'playmogo.com'
		].some(function (domain) {
			return hostMatches(parsed.hostname, domain);
		});
	}

	root.NVAPremiumProviders = Object.freeze({
		getDailymotionVideoId: getDailymotionVideoId,
		hostMatches: hostMatches,
		isSupportedDoodstreamUrl: isSupportedDoodstreamUrl
	});
})(typeof globalThis !== 'undefined' ? globalThis : this);
