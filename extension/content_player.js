'use strict';

const NVA_ANIME_ORIGIN = 'https://anime.namevt.com';
const NVA_PERMISSION_RESULT = 'NVA_PREMIUM_PERMISSION_RESULT';
let nvaActivePermissionPrompt = null;

const marker = document.createElement('div');
marker.id = 'namevtanime-extension-installed';
marker.style.display = 'none';
(document.body || document.documentElement).appendChild(marker);

function nvaIsValidRequestId(value) {
    return /^[a-f0-9]{32}$/.test(String(value || ''));
}

function postToPage(type, payload, requestId) {
    if (!nvaIsValidRequestId(requestId)) return;
    window.postMessage({ type: type, payload: payload, request_id: requestId }, window.location.origin);
}

function nvaPermissionFailure(message) {
    return {
        success: false,
        error: message || 'Premium Sunucu izni tamamlanamadı.'
    };
}

function nvaShowPermissionPrompt(originalMessage, responseType, response) {
    const token = String(response && response.token || '');
    const requestId = String(originalMessage && originalMessage.request_id || '');
    if (!/^[a-f0-9]{48}$/.test(token)) {
        postToPage(responseType, nvaPermissionFailure(), requestId);
        return;
    }

    if (nvaActivePermissionPrompt) {
        nvaActivePermissionPrompt.finish(false, 'Önceki Premium Sunucu izin isteği iptal edildi.');
    }

    const host = document.createElement('div');
    host.id = 'namevtanime-premium-permission';
    host.style.setProperty('all', 'initial', 'important');
    host.style.setProperty('position', 'fixed', 'important');
    host.style.setProperty('inset', '0', 'important');
    host.style.setProperty('z-index', '2147483647', 'important');
    host.style.setProperty('display', 'grid', 'important');
    host.style.setProperty('place-items', 'center', 'important');
    host.style.setProperty('padding', '16px', 'important');
    host.style.setProperty('box-sizing', 'border-box', 'important');
    host.style.setProperty('background', 'rgba(5, 8, 16, 0.76)', 'important');

    const shadow = host.attachShadow({ mode: 'closed' });
    const frame = document.createElement('iframe');
    frame.title = 'Premium Sunucu izni';
    frame.referrerPolicy = 'no-referrer';
    frame.src = chrome.runtime.getURL('permission.html') + '?token=' + encodeURIComponent(token);
    frame.style.cssText = [
        'display:block',
        'width:min(440px,calc(100vw - 32px))',
        'height:350px',
        'max-height:calc(100vh - 32px)',
        'border:0',
        'border-radius:16px',
        'background:#111827',
        'box-shadow:0 24px 80px rgba(0,0,0,.55)'
    ].join(';');
    shadow.appendChild(frame);

    let finished = false;
    let timeoutId = 0;

    function cleanup() {
        window.clearTimeout(timeoutId);
        window.removeEventListener('message', onPermissionResult);
        if (host.parentNode) host.parentNode.removeChild(host);
        if (nvaActivePermissionPrompt && nvaActivePermissionPrompt.token === token) {
            nvaActivePermissionPrompt = null;
        }
    }

    function finish(granted, errorMessage) {
        if (finished) return;
        finished = true;
        cleanup();
        if (granted) {
            forwardToBackground(originalMessage, responseType, true);
        } else {
            postToPage(responseType, nvaPermissionFailure(errorMessage), requestId);
        }
    }

    function onPermissionResult(event) {
        if (event.source !== frame.contentWindow || !event.data || event.data.type !== NVA_PERMISSION_RESULT) {
            return;
        }
        if (event.data.token !== token) return;
        finish(Boolean(event.data.granted), event.data.error);
    }

    window.addEventListener('message', onPermissionResult);
    (document.body || document.documentElement).appendChild(host);
    timeoutId = window.setTimeout(() => {
        finish(false, 'Premium Sunucu izin isteğinin süresi doldu.');
    }, 130000);
    nvaActivePermissionPrompt = { token: token, finish: finish };
}

function forwardToBackground(message, responseType, permissionRetried) {
    const requestId = String(message && message.request_id || '');
    if (!nvaIsValidRequestId(requestId)) return;
    chrome.runtime.sendMessage(message, (response) => {
        if (chrome.runtime.lastError) {
            postToPage(responseType, nvaPermissionFailure('Tarayıcı eklentisiyle bağlantı kurulamadı.'), requestId);
            return;
        }

        if (response && response.permission_required === true) {
            if (permissionRetried) {
                postToPage(responseType, nvaPermissionFailure('Premium Sunucu izni doğrulanamadı.'), requestId);
                return;
            }
            nvaShowPermissionPrompt(message, responseType, response);
            return;
        }

        postToPage(responseType, response || nvaPermissionFailure('Tarayıcı eklentisi yanıt vermedi.'), requestId);
    });
}

window.addEventListener('message', (event) => {
    if (window.location.origin !== NVA_ANIME_ORIGIN ||
        event.source !== window ||
        event.origin !== NVA_ANIME_ORIGIN ||
        !event.data || !event.data.type) {
        return;
    }

    const requestId = String(event.data.request_id || '');
    if (!nvaIsValidRequestId(requestId)) return;

    if (event.data.type === 'NVA_EXTENSION_PING') {
        postToPage('NVA_EXTENSION_PONG', { version: chrome.runtime.getManifest().version }, requestId);
        return;
    }

    if (event.data.type === 'DOOD_REQUEST') {
        forwardToBackground(
            { action: 'extract_doodstream', url: event.data.url, request_id: requestId },
            'DOOD_RESPONSE',
            false
        );
        return;
    }

    if (event.data.type === 'DM_REQUEST') {
        forwardToBackground(
            { action: 'extract_dailymotion', url: event.data.url, request_id: requestId },
            'DM_RESPONSE',
            false
        );
    }
});
