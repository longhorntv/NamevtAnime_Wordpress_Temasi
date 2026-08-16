'use strict';

const NVA_ANIME_ORIGIN = 'https://anime.namevt.com';
const NVA_PERMISSION_RESULT = 'NVA_PREMIUM_PERMISSION_RESULT';
const token = new URLSearchParams(window.location.search).get('token') || '';
const hostOutput = document.getElementById('permission-host');
const statusOutput = document.getElementById('permission-status');
const grantButton = document.getElementById('permission-grant');
const cancelButton = document.getElementById('permission-cancel');
let originPattern = '';
let settled = false;
let keepalivePort = null;
let keepaliveTimer = 0;

function isUnsafeNetworkHostname(value) {
    const hostname = String(value || '').toLowerCase().replace(/\.$/, '');
    if (!hostname || hostname === 'localhost' || hostname.endsWith('.localhost') ||
        hostname.endsWith('.local') || hostname === 'home.arpa' || hostname.endsWith('.home.arpa') ||
        hostname.endsWith('.localdomain') || hostname.endsWith('.internal') ||
        hostname.endsWith('.lan') || hostname.endsWith('.home') || !hostname.includes('.')) {
        return true;
    }

    // Reject every IP literal. This includes private, loopback, link-local,
    // CGNAT and reserved IPv4/IPv6 ranges without relying on DNS resolution.
    return /^\d{1,3}(?:\.\d{1,3}){3}$/.test(hostname) ||
        hostname[0] === '[' || hostname.includes(':');
}

function isExactHttpsOriginPattern(value) {
    if (typeof value !== 'string' || !value.endsWith('/*')) return false;
    try {
        const url = new URL(value.slice(0, -1));
        const hostname = url.hostname.toLowerCase().replace(/\.$/, '');
        return url.protocol === 'https:' &&
            !url.username && !url.password && !url.port &&
            Boolean(hostname) && !hostname.includes('*') &&
            !isUnsafeNetworkHostname(hostname) &&
            value === 'https://' + hostname + '/*';
    } catch (error) {
        return false;
    }
}

function setStatus(message, working) {
    statusOutput.textContent = message || '';
    statusOutput.classList.toggle('is-working', Boolean(working));
}

function sendMessage(message, callback) {
    chrome.runtime.sendMessage(message, (response) => {
        const runtimeError = chrome.runtime.lastError;
        callback(runtimeError ? null : response, runtimeError ? runtimeError.message : '');
    });
}

function notifyParent(granted, error) {
    if (settled) return;
    settled = true;
    window.clearInterval(keepaliveTimer);
    if (keepalivePort) keepalivePort.disconnect();
    window.parent.postMessage({
        type: NVA_PERMISSION_RESULT,
        token: token,
        granted: Boolean(granted),
        error: error || ''
    }, NVA_ANIME_ORIGIN);
}

function failInitialization(message) {
    hostOutput.textContent = 'İzin isteği kullanılamıyor';
    grantButton.disabled = true;
    setStatus(message || 'Premium Sunucu izin isteği hazırlanamadı.', false);
}

function startKeepalive() {
    try {
        keepalivePort = chrome.runtime.connect({ name: 'nva-dood-permission:' + token });
        keepalivePort.onDisconnect.addListener(() => {
            keepalivePort = null;
        });
        keepaliveTimer = window.setInterval(() => {
            if (keepalivePort) {
                keepalivePort.postMessage({ type: 'keepalive', token: token });
            }
        }, 30000);
    } catch (error) {
        keepalivePort = null;
    }
}

cancelButton.addEventListener('click', () => {
    cancelButton.disabled = true;
    grantButton.disabled = true;
    sendMessage({ action: 'cancel_dood_permission', token: token }, () => {
        notifyParent(false, 'Premium Sunucu izni kullanıcı tarafından iptal edildi.');
    });
});

grantButton.addEventListener('click', () => {
    if (!isExactHttpsOriginPattern(originPattern)) {
        failInitialization();
        return;
    }

    grantButton.disabled = true;
    cancelButton.disabled = true;
    setStatus('Tarayıcı izni bekleniyor…', true);

    chrome.permissions.request({ origins: [originPattern] }, (granted) => {
        const runtimeError = chrome.runtime.lastError;
        if (runtimeError || !granted) {
            grantButton.disabled = false;
            cancelButton.disabled = false;
            setStatus('İzin verilmedi. Tekrar deneyebilir veya vazgeçebilirsiniz.', false);
            return;
        }

        setStatus('İzin doğrulanıyor…', true);
        sendMessage({ action: 'confirm_dood_permission', token: token }, (response, error) => {
            if (!response || !response.success) {
                grantButton.disabled = false;
                cancelButton.disabled = false;
                setStatus(error || (response && response.error) || 'İzin doğrulanamadı.', false);
                return;
            }
            notifyParent(true, '');
        });
    });
});

if (!/^[a-f0-9]{48}$/.test(token)) {
    failInitialization('Geçersiz izin isteği.');
} else {
    startKeepalive();
    sendMessage({ action: 'get_dood_permission_request', token: token }, (response, error) => {
        if (!response || !response.success || !isExactHttpsOriginPattern(response.origin_pattern)) {
            failInitialization(error || (response && response.error));
            return;
        }
        originPattern = response.origin_pattern;
        hostOutput.textContent = response.hostname;
        grantButton.disabled = false;
        setStatus('', false);
    });
}
