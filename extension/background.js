if ('undefined' === typeof NVAPremiumProviders) {
    importScripts('provider.js');
}

const NVA_ANIME_ORIGIN = 'https://anime.namevt.com';
const NVA_ANIME_HOST = 'anime.namevt.com';
const NVA_PERMISSION_PAGE = new URL(chrome.runtime.getURL('permission.html'));
const NVA_LEGACY_RULE_IDS = [100, 101];
const NVA_PERMISSION_TTL_MS = 2 * 60 * 1000;
const NVA_EXTRACTION_BURST_MS = 1200;
const NVA_SESSION_RULE_ID_BASE = 1000;
const NVA_MAX_DNR_RULE_ID = 2147483647;
const nvaPendingPermissions = new Map();
const nvaActiveExtractions = new Set();
const nvaLastExtractionAt = new Map();

function nvaConsumeLastError() {
    return chrome.runtime.lastError;
}

function nvaRemoveLegacyDynamicRules() {
    chrome.declarativeNetRequest.updateDynamicRules(
        { removeRuleIds: NVA_LEGACY_RULE_IDS },
        nvaConsumeLastError
    );
}

function nvaClearReleaseSessionRules() {
    chrome.declarativeNetRequest.updateSessionRules(
        { removeRuleIds: NVA_LEGACY_RULE_IDS },
        nvaConsumeLastError
    );
}

nvaRemoveLegacyDynamicRules();

if (chrome.runtime.onInstalled && chrome.runtime.onInstalled.addListener) {
    chrome.runtime.onInstalled.addListener(() => {
        nvaRemoveLegacyDynamicRules();
        nvaClearReleaseSessionRules();
    });
}

function nvaGetSenderTabId(sender) {
    return sender && sender.tab && Number.isInteger(sender.tab.id) ? sender.tab.id : null;
}

function nvaIsAnimeSender(sender) {
    try {
        const url = new URL(String(sender && sender.url || ''));
        return url.origin === NVA_ANIME_ORIGIN && nvaGetSenderTabId(sender) !== null;
    } catch (error) {
        return false;
    }
}

function nvaIsPermissionPageSender(sender, entry) {
    try {
        const url = new URL(String(sender && sender.url || ''));
        return url.protocol === NVA_PERMISSION_PAGE.protocol &&
            url.host === NVA_PERMISSION_PAGE.host &&
            url.pathname === NVA_PERMISSION_PAGE.pathname &&
            nvaGetSenderTabId(sender) === entry.animeTabId;
    } catch (error) {
        return false;
    }
}

function nvaIsValidToken(token) {
    return /^[a-f0-9]{48}$/.test(String(token || ''));
}

function nvaCreateToken() {
    const bytes = new Uint8Array(24);
    crypto.getRandomValues(bytes);
    return Array.from(bytes, (value) => value.toString(16).padStart(2, '0')).join('');
}

function nvaIsUnsafeNetworkHostname(value) {
    const hostname = String(value || '').toLowerCase().replace(/\.$/, '');
    if (!hostname || hostname === 'localhost' || hostname.endsWith('.localhost') ||
        hostname.endsWith('.local') || hostname === 'home.arpa' || hostname.endsWith('.home.arpa') ||
        hostname.endsWith('.localdomain') || hostname.endsWith('.internal') ||
        hostname.endsWith('.lan') || hostname.endsWith('.home') || !hostname.includes('.')) {
        return true;
    }

    // URL normalizes alternative IPv4 spellings before exposing hostname. Rejecting
    // every IP literal also covers private, loopback, link-local, CGNAT and reserved ranges.
    if (/^\d{1,3}(?:\.\d{1,3}){3}$/.test(hostname)) {
        return true;
    }

    // IPv6 literals are bracketed by URL implementations; reject all of them for
    // runtime-granted origins so special ranges cannot be disguised or misclassified.
    return hostname[0] === '[' || hostname.includes(':');
}

function nvaHasExplicitPort(value) {
    const input = String(value || '').trim().replace(/[\t\n\r]/g, '');
    const match = input.match(/^https:\/\/([^/?#]*)/i);
    if (!match) return true;
    const authority = match[1].slice(match[1].lastIndexOf('@') + 1);
    return authority[0] === '[' ? /\]:\d+$/.test(authority) : /:\d+$/.test(authority);
}

function nvaExactHttpsOriginPattern(value) {
    let url;
    try {
        url = value instanceof URL ? value : new URL(String(value || ''));
    } catch (error) {
        return '';
    }

    if (url.protocol !== 'https:' || url.username || url.password || url.port || !url.hostname) {
        return '';
    }

    const hostname = url.hostname.toLowerCase().replace(/\.$/, '');
    if (!/^[a-z0-9.-]+$/.test(hostname) || hostname.includes('..') || hostname.includes('*') ||
        nvaIsUnsafeNetworkHostname(hostname)) {
        return '';
    }

    const pattern = 'https://' + hostname + '/*';
    return pattern === 'https://*/*' ? '' : pattern;
}

function nvaGetSafeDailymotionAssetUrl(value) {
    let url;
    try {
        url = new URL(String(value || '').trim());
    } catch (error) {
        return '';
    }

    const hostname = url.hostname.toLowerCase().replace(/\.$/, '');
    const isAllowedHost = hostname === 'cdndirector.dailymotion.com' ||
        NVAPremiumProviders.hostMatches(hostname, 'dmcdn.net');
    return url.protocol === 'https:' && isAllowedHost && !url.username && !url.password &&
        !url.port && !nvaHasExplicitPort(value)
        ? url.href
        : '';
}

function nvaGetSafeDoodPageUrl(value) {
    let url;
    try {
        url = new URL(String(value || '').trim());
    } catch (error) {
        return '';
    }

    return url.protocol === 'https:' && !url.username && !url.password && !url.port &&
        NVAPremiumProviders.isSupportedDoodstreamUrl(url.href)
        ? url.href
        : '';
}

function nvaGetPendingPermission(token) {
    if (!nvaIsValidToken(token)) return null;
    const entry = nvaPendingPermissions.get(token);
    if (!entry) return null;
    if (entry.expiresAt <= Date.now()) {
        nvaPendingPermissions.delete(token);
        return null;
    }
    return entry;
}

function nvaCreatePendingPermission(originPattern, animeTabId) {
    const now = Date.now();
    for (const [pendingToken, entry] of nvaPendingPermissions.entries()) {
        if (entry.expiresAt <= now) nvaPendingPermissions.delete(pendingToken);
    }
    const token = nvaCreateToken();
    nvaPendingPermissions.set(token, {
        animeTabId: animeTabId,
        originPattern: originPattern,
        expiresAt: now + NVA_PERMISSION_TTL_MS
    });
    return token;
}

function nvaExtractionKey(animeTabId, provider) {
    return String(animeTabId) + ':' + provider;
}

function nvaBeginExtraction(animeTabId, provider) {
    const key = nvaExtractionKey(animeTabId, provider);
    if (nvaActiveExtractions.has(key)) {
        return { key: '', error: 'Bu sekmedeki Premium Sunucu işlemi hâlen sürüyor.' };
    }

    const now = Date.now();
    const lastStartedAt = nvaLastExtractionAt.get(key) || 0;
    if (lastStartedAt && now - lastStartedAt < NVA_EXTRACTION_BURST_MS) {
        return { key: '', error: 'Premium Sunucu isteği çok hızlı yinelendi. Lütfen kısa bir süre bekleyin.' };
    }

    nvaActiveExtractions.add(key);
    nvaLastExtractionAt.set(key, now);
    return { key: key, error: '' };
}

function nvaEndExtraction(key) {
    if (key) nvaActiveExtractions.delete(key);
}

function nvaRuleIdForTab(tabId, provider) {
    if (!Number.isInteger(tabId) || tabId < 0) return 0;
    const offset = provider === 'dood' ? 0 : provider === 'dailymotion' ? 1 : -1;
    const ruleId = NVA_SESSION_RULE_ID_BASE + (tabId * 2) + offset;
    return offset >= 0 && Number.isSafeInteger(ruleId) && ruleId > 0 && ruleId <= NVA_MAX_DNR_RULE_ID
        ? ruleId
        : 0;
}

function nvaRemoveSessionRulesForTab(tabId) {
    const ruleIds = [nvaRuleIdForTab(tabId, 'dood'), nvaRuleIdForTab(tabId, 'dailymotion')]
        .filter((ruleId) => ruleId > 0);
    if (!ruleIds.length) return;
    chrome.declarativeNetRequest.updateSessionRules({ removeRuleIds: ruleIds }, nvaConsumeLastError);
}

function nvaClearTabState(tabId) {
    ['dood', 'dailymotion'].forEach((provider) => {
        const key = nvaExtractionKey(tabId, provider);
        nvaActiveExtractions.delete(key);
        nvaLastExtractionAt.delete(key);
    });
    for (const [token, entry] of nvaPendingPermissions.entries()) {
        if (entry.animeTabId === tabId) nvaPendingPermissions.delete(token);
    }
    nvaRemoveSessionRulesForTab(tabId);
}

if (chrome.tabs.onRemoved && chrome.tabs.onRemoved.addListener) {
    chrome.tabs.onRemoved.addListener((tabId) => {
        nvaClearTabState(tabId);
    });
}

function nvaUpdateSessionRule(rule, callback) {
    chrome.declarativeNetRequest.updateSessionRules({
        removeRuleIds: [rule.id],
        addRules: [rule]
    }, callback);
}

function nvaInjectDoodExtractor(tabId, onFailure) {
    chrome.tabs.get(tabId, (currentTab) => {
        if (chrome.runtime.lastError || !currentTab || !nvaGetSafeDoodPageUrl(currentTab.url)) {
            onFailure('unsafe_url');
            return;
        }

        chrome.scripting.executeScript({
            target: { tabId: tabId },
            files: ['content_extractor.js']
        }, () => {
            if (chrome.runtime.lastError) {
                onFailure('injection_failed');
            }
        });
    });
}

function nvaHandlePermissionMessage(request, sender, sendResponse) {
    const token = String(request.token || '');
    const entry = nvaGetPendingPermission(token);
    if (!entry || !nvaIsPermissionPageSender(sender, entry)) {
        sendResponse({ success: false, error: 'Geçersiz veya süresi dolmuş izin isteği.' });
        return false;
    }

    if (request.action === 'get_dood_permission_request') {
        entry.expiresAt = Date.now() + NVA_PERMISSION_TTL_MS;
        sendResponse({
            success: true,
            token: token,
            origin_pattern: entry.originPattern,
            hostname: new URL(entry.originPattern.slice(0, -1)).hostname
        });
        return false;
    }

    if (request.action === 'cancel_dood_permission') {
        nvaPendingPermissions.delete(token);
        sendResponse({ success: true });
        return false;
    }

    if (request.action === 'confirm_dood_permission') {
        chrome.permissions.contains({ origins: [entry.originPattern] }, (granted) => {
            if (chrome.runtime.lastError || !granted) {
                sendResponse({ success: false, error: 'Medya sunucusu izni doğrulanamadı.' });
                return;
            }
            nvaPendingPermissions.delete(token);
            nvaLastExtractionAt.delete(nvaExtractionKey(entry.animeTabId, 'dood'));
            sendResponse({ success: true, origin_pattern: entry.originPattern });
        });
        return true;
    }

    sendResponse({ success: false, error: 'Bilinmeyen izin işlemi.' });
    return false;
}

if (chrome.runtime.onConnect && chrome.runtime.onConnect.addListener) {
    chrome.runtime.onConnect.addListener((port) => {
        const prefix = 'nva-dood-permission:';
        if (!port || typeof port.name !== 'string' || !port.name.startsWith(prefix)) return;

        const token = port.name.slice(prefix.length);
        const entry = nvaGetPendingPermission(token);
        if (!entry || !nvaIsPermissionPageSender(port.sender, entry)) {
            port.disconnect();
            return;
        }

        port.onMessage.addListener((message) => {
            if (!message || message.type !== 'keepalive' || message.token !== token) return;
            const current = nvaGetPendingPermission(token);
            if (current) current.expiresAt = Date.now() + NVA_PERMISSION_TTL_MS;
        });
    });
}

chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
    if (!request || !request.action) return false;

    if (request.action === 'get_dood_permission_request' ||
        request.action === 'confirm_dood_permission' ||
        request.action === 'cancel_dood_permission') {
        return nvaHandlePermissionMessage(request, sender, sendResponse);
    }

    if (!nvaIsAnimeSender(sender)) {
        if (request.action === 'extract_doodstream' || request.action === 'extract_dailymotion') {
            sendResponse({ success: false, error: 'Premium Sunucu işlemi yalnız anime.namevt.com üzerinden başlatılabilir.' });
        }
        return false;
    }

    const animeTabId = nvaGetSenderTabId(sender);

    if (request.action === 'extract_doodstream') {
        const url = nvaGetSafeDoodPageUrl(request.url);
        if (!url) {
            sendResponse({ success: false, error: 'Desteklenmeyen Premium Sunucu adresi.' });
            return false;
        }

        const extraction = nvaBeginExtraction(animeTabId, 'dood');
        if (!extraction.key) {
            sendResponse({ success: false, error: extraction.error });
            return false;
        }

        chrome.tabs.create({ url: url, active: false }, (tab) => {
            if (chrome.runtime.lastError || !tab || !Number.isInteger(tab.id)) {
                nvaEndExtraction(extraction.key);
                sendResponse({ success: false, error: 'Premium Sunucu sekmesi açılamadı.' });
                return;
            }

            let settled = false;
            let timeoutId = 0;
            let injectedForCurrentLoad = false;
            const finish = (response) => {
                if (settled) return;
                settled = true;
                clearTimeout(timeoutId);
                chrome.runtime.onMessage.removeListener(listener);
                chrome.tabs.onUpdated.removeListener(onUpdated);
                chrome.tabs.remove(tab.id, nvaConsumeLastError);
                nvaEndExtraction(extraction.key);
                sendResponse(response);
            };

            const inject = () => {
                if (settled || injectedForCurrentLoad) return;
                injectedForCurrentLoad = true;
                nvaInjectDoodExtractor(tab.id, (reason) => {
                    if (!settled) {
                        finish({
                            success: false,
                            error: reason === 'unsafe_url'
                                ? 'Premium Sunucu güvenli olmayan bir adrese yönlendirdi.'
                                : 'Premium Sunucu sayfası okunamadı.'
                        });
                    }
                });
            };

            const onUpdated = (updatedTabId, changeInfo) => {
                if (updatedTabId !== tab.id || settled) return;
                if (typeof changeInfo.url === 'string' && !nvaGetSafeDoodPageUrl(changeInfo.url)) {
                    finish({ success: false, error: 'Premium Sunucu güvenli olmayan bir adrese yönlendirdi.' });
                    return;
                }
                if (changeInfo.status === 'loading') {
                    injectedForCurrentLoad = false;
                } else if (changeInfo.status === 'complete') {
                    inject();
                }
            };

            const listener = (message, messageSender) => {
                if (!messageSender.tab || messageSender.tab.id !== tab.id || message.action !== 'doodstream_extracted') {
                    return;
                }

                if (!nvaGetSafeDoodPageUrl(messageSender.url)) {
                    finish({ success: false, error: 'Premium Sunucu doğrulanamadı.' });
                    return;
                }

                let mediaUrl;
                let refererUrl;
                const safePageUrl = nvaGetSafeDoodPageUrl(message.page_url);
                if (!safePageUrl) {
                    finish({ success: false, error: 'Premium Sunucu geçersiz bir sayfa adresi döndürdü.' });
                    return;
                }

                try {
                    refererUrl = new URL(safePageUrl).origin + '/';
                    mediaUrl = new URL(message.mp4_url);
                    if (mediaUrl.protocol !== 'https:') throw new Error('HTTPS required');
                } catch (error) {
                    finish({ success: false, error: 'Premium Sunucu geçersiz bir medya adresi döndürdü.' });
                    return;
                }

                const originPattern = nvaExactHttpsOriginPattern(mediaUrl);
                if (!originPattern) {
                    finish({ success: false, error: 'Medya sunucusu için güvenli bir HTTPS izni oluşturulamadı.' });
                    return;
                }

                chrome.permissions.contains({ origins: [originPattern] }, (granted) => {
                    if (chrome.runtime.lastError) {
                        finish({ success: false, error: 'Medya sunucusu izni denetlenemedi.' });
                        return;
                    }

                    if (!granted) {
                        const token = nvaCreatePendingPermission(originPattern, animeTabId);
                        finish({
                            success: false,
                            permission_required: true,
                            token: token,
                            origin_pattern: originPattern,
                            error: 'Seçilen medya sunucusu için kullanıcı izni gerekiyor.'
                        });
                        return;
                    }

                    const ruleId = nvaRuleIdForTab(animeTabId, 'dood');
                    if (!ruleId) {
                        finish({ success: false, error: 'Medya isteği için güvenli bir kural oluşturulamadı.' });
                        return;
                    }

                    nvaUpdateSessionRule({
                        id: ruleId,
                        priority: 1,
                        action: {
                            type: 'modifyHeaders',
                            requestHeaders: [
                                { header: 'Referer', operation: 'set', value: refererUrl }
                            ]
                        },
                        condition: {
                            requestDomains: [mediaUrl.hostname],
                            resourceTypes: ['media'],
                            initiatorDomains: [NVA_ANIME_HOST],
                            tabIds: [animeTabId]
                        }
                    }, () => {
                        if (chrome.runtime.lastError) {
                            finish({ success: false, error: 'Medya isteği hazırlanamadı.' });
                            return;
                        }
                        finish({ success: true, mp4_url: message.mp4_url });
                    });
                });
            };

            chrome.runtime.onMessage.addListener(listener);
            chrome.tabs.onUpdated.addListener(onUpdated);
            if (tab.status === 'complete') inject();
            timeoutId = setTimeout(() => {
                finish({ success: false, error: 'Zaman aşımı. Premium Sunucu sayfası doğrulanamadı veya video silinmiş.' });
            }, 20000);
        });

        return true;
    }

    if (request.action === 'extract_dailymotion') {
        const videoId = NVAPremiumProviders.getDailymotionVideoId(request.url || request.id);
        if (!videoId) {
            sendResponse({ success: false, error: 'Geçerli bir Premium Sunucu video kimliği bulunamadı.' });
            return false;
        }

        const extraction = nvaBeginExtraction(animeTabId, 'dailymotion');
        if (!extraction.key) {
            sendResponse({ success: false, error: extraction.error });
            return false;
        }

        let completed = false;
        const finish = (response) => {
            if (completed) return;
            completed = true;
            nvaEndExtraction(extraction.key);
            sendResponse(response);
        };

        const ruleId = nvaRuleIdForTab(animeTabId, 'dailymotion');
        if (!ruleId) {
            finish({ success: false, error: 'Premium Sunucu isteği için güvenli bir kural oluşturulamadı.' });
            return false;
        }

        const apiUrl = 'https://www.dailymotion.com/player/metadata/video/' + encodeURIComponent(videoId);
        nvaUpdateSessionRule({
            id: ruleId,
            priority: 1,
            action: {
                type: 'modifyHeaders',
                requestHeaders: [
                    { header: 'Referer', operation: 'set', value: 'https://www.dailymotion.com/' }
                ],
                responseHeaders: [
                    { header: 'Access-Control-Allow-Origin', operation: 'set', value: '*' }
                ]
            },
            condition: {
                requestDomains: ['dailymotion.com', 'dmcdn.net'],
                initiatorDomains: [NVA_ANIME_HOST],
                resourceTypes: ['xmlhttprequest', 'media'],
                tabIds: [animeTabId]
            }
        }, () => {
            if (chrome.runtime.lastError) {
                finish({ success: false, error: 'Premium Sunucu isteği hazırlanamadı.' });
                return;
            }

            fetch(apiUrl, { credentials: 'omit' })
                .then((response) => {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                })
                .then((data) => {
                    const sources = data.qualities && data.qualities.auto;
                    const source = Array.isArray(sources)
                        ? sources.find((item) => item && nvaGetSafeDailymotionAssetUrl(item.url))
                        : null;
                    const sourceUrl = source ? nvaGetSafeDailymotionAssetUrl(source.url) : '';
                    if (!sourceUrl) {
                        finish({ success: false, error: 'Video akış adresi bulunamadı.' });
                        return;
                    }

                    const poster = data.posters && (data.posters['1080'] || data.posters['720'] || data.posters['480']);
                    finish({
                        success: true,
                        source: sourceUrl,
                        poster: nvaGetSafeDailymotionAssetUrl(poster)
                    });
                })
                .catch(() => {
                    finish({ success: false, error: 'Premium Sunucu bağlantı hatası.' });
                });
        });

        return true;
    }

    return false;
});
