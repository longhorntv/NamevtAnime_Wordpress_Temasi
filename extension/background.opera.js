'use strict';

const NVA_ANIME_ORIGIN = 'https://anime.namevt.com';
const NVA_EXTRACTION_BURST_MS = 1200;
const nvaActiveExtractions = new Set();
const nvaLastExtractionAt = new Map();

function isAnimeSender(sender) {
    try {
        const senderUrl = new URL(String(sender && sender.url || ''));
        return senderUrl.origin === NVA_ANIME_ORIGIN &&
            sender && sender.tab && Number.isInteger(sender.tab.id);
    } catch (error) {
        return false;
    }
}

function hostMatches(host, domain) {
    host = String(host || '').toLowerCase().replace(/\.$/, '');
    domain = String(domain || '').toLowerCase().replace(/^\.|\.$/g, '');
    return Boolean(host && domain && (host === domain || host.slice(-(domain.length + 1)) === '.' + domain));
}

function cleanDailymotionId(value) {
    const match = String(value || '').trim().match(/^([A-Za-z0-9]{4,64})$/);
    return match ? match[1] : '';
}

function getDailymotionVideoId(value) {
    const input = String(value || '').trim();
    if (/^[A-Za-z0-9]{4,64}$/.test(input)) {
        return input;
    }

    let parsed;
    try {
        parsed = new URL(input);
    } catch (error) {
        return '';
    }

    if (parsed.protocol !== 'https:') {
        return '';
    }

    const host = parsed.hostname.toLowerCase().replace(/^www\./, '');
    if (hostMatches(host, 'dai.ly')) {
        return cleanDailymotionId(parsed.pathname.replace(/^\/+/, '').split('/')[0]);
    }

    if (!hostMatches(host, 'dailymotion.com')) {
        return '';
    }

    const queryId = parsed.searchParams.get('video');
    if (queryId) {
        return cleanDailymotionId(queryId);
    }

    const pathMatch = parsed.pathname.match(/\/(?:embed\/)?video\/([A-Za-z0-9]{4,64})/i);
    return pathMatch ? pathMatch[1] : '';
}

function hasExplicitHttpsPort(value) {
    const input = String(value || '').trim().replace(/[\t\n\r]/g, '');
    const match = input.match(/^https:\/\/([^/?#]*)/i);
    if (!match) return true;
    const authority = match[1].slice(match[1].lastIndexOf('@') + 1);
    return authority[0] === '[' ? /\]:\d+$/.test(authority) : /:\d+$/.test(authority);
}

function getSafeDailymotionAssetUrl(value) {
    try {
        const parsed = new URL(String(value || '').trim());
        const isAllowedHost = parsed.hostname.toLowerCase() === 'cdndirector.dailymotion.com' ||
            hostMatches(parsed.hostname, 'dmcdn.net');
        return parsed.protocol === 'https:' && isAllowedHost &&
            !parsed.username && !parsed.password && !parsed.port && !hasExplicitHttpsPort(value)
            ? parsed.href
            : '';
    } catch (error) {
        return '';
    }
}

function beginExtraction(animeTabId) {
    const key = String(animeTabId) + ':dailymotion';
    if (nvaActiveExtractions.has(key)) {
        return { key: '', error: 'Bu sekmedeki Premium Sunucu işlemi hâlen sürüyor.' };
    }

    const now = Date.now();
    for (const [storedKey, startedAt] of nvaLastExtractionAt.entries()) {
        if (!nvaActiveExtractions.has(storedKey) && now - startedAt >= NVA_EXTRACTION_BURST_MS) {
            nvaLastExtractionAt.delete(storedKey);
        }
    }
    const lastStartedAt = nvaLastExtractionAt.get(key) || 0;
    if (lastStartedAt && now - lastStartedAt < NVA_EXTRACTION_BURST_MS) {
        return { key: '', error: 'Premium Sunucu isteği çok hızlı yinelendi. Lütfen kısa bir süre bekleyin.' };
    }

    nvaActiveExtractions.add(key);
    nvaLastExtractionAt.set(key, now);
    return { key: key, error: '' };
}

function endExtraction(key) {
    if (key) nvaActiveExtractions.delete(key);
}

chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
    if (!request || !request.action) {
        return false;
    }

    if ((request.action === 'extract_doodstream' || request.action === 'extract_dailymotion') &&
        !isAnimeSender(sender)) {
        sendResponse({
            success: false,
            error: 'Premium Sunucu işlemi yalnız anime.namevt.com üzerinden başlatılabilir.'
        });
        return false;
    }

    if (request.action === 'extract_doodstream') {
        sendResponse({
            success: false,
            error: 'Bu Premium Sunucu, Opera mağaza sürümünde desteklenmiyor. Lütfen desteklenen bir Premium Sunucu kullanın.'
        });
        return false;
    }

    if (request.action !== 'extract_dailymotion') {
        return false;
    }

    const videoId = getDailymotionVideoId(request.url || request.id);
    if (!videoId) {
        sendResponse({ success: false, error: 'Geçerli bir Premium Sunucu video kimliği bulunamadı.' });
        return false;
    }

    const extraction = beginExtraction(sender.tab.id);
    if (!extraction.key) {
        sendResponse({ success: false, error: extraction.error });
        return false;
    }

    let completed = false;
    const finish = (response) => {
        if (completed) return;
        completed = true;
        endExtraction(extraction.key);
        sendResponse(response);
    };

    const apiUrl = 'https://www.dailymotion.com/player/metadata/video/' + encodeURIComponent(videoId);
    fetch(apiUrl, { credentials: 'omit' })
        .then((response) => {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then((data) => {
            const sources = data.qualities && data.qualities.auto;
            const source = Array.isArray(sources)
                ? sources.find((item) => item && getSafeDailymotionAssetUrl(item.url))
                : null;
            const sourceUrl = source ? getSafeDailymotionAssetUrl(source.url) : '';
            if (!sourceUrl) {
                finish({ success: false, error: 'Uygun Premium Sunucu video akışı bulunamadı.' });
                return;
            }

            const posters = data.posters || {};
            const posterUrl = getSafeDailymotionAssetUrl(posters['1080'] || posters['720'] || posters['480']);
            finish({ success: true, source: sourceUrl, poster: posterUrl });
        })
        .catch(() => {
            finish({ success: false, error: 'Premium Sunucu bağlantısı kurulamadı.' });
        });

    return true;
});
