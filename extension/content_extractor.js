(function () {
    'use strict';

    function hostMatches(host, domain) {
        host = String(host || '').toLowerCase().replace(/\.$/, '');
        return host === domain || host.slice(-(domain.length + 1)) === '.' + domain;
    }

    function hasExplicitPort(value) {
        const input = String(value || '').trim().replace(/[\t\n\r]/g, '');
        const match = input.match(/^https:\/\/([^/?#]*)/i);
        if (!match) return true;
        const authority = match[1].slice(match[1].lastIndexOf('@') + 1);
        return authority[0] === '[' ? /\]:\d+$/.test(authority) : /:\d+$/.test(authority);
    }

    function isSafeProviderDocument(value) {
        let url;
        try {
            url = new URL(String(value || ''));
        } catch (error) {
            return false;
        }

        return url.protocol === 'https:' && !url.username && !url.password && !url.port &&
            !hasExplicitPort(value) && [
            'dood.watch',
            'dood.video',
            'dood.ws',
            'dood.to',
            'doodstream.com',
            'playmogo.com'
        ].some((domain) => hostMatches(url.hostname, domain));
    }

    // Defense in depth for the navigation race between tabs.get and executeScript.
    // An unsafe document must not query/click the DOM, start a timer or message the extension.
    if (!isSafeProviderDocument(window.location.href)) return;

    let attempts = 0;
    const checkVideo = setInterval(() => {
        attempts++;

        // Bazı oynatıcılar etkileşim olmadan videoyu hazırlamaz. 1 saniye sonra play tuşuna sanal tıklama gönder.
        if (attempts === 2) {
            const playBtn = document.querySelector('.vjs-big-play-button') || document.querySelector('.play-btn');
            if (playBtn) playBtn.click();
        }

        // DoodStream sayfalarında video etiketi oluşturulup src eklendiğinde yakala
        const video = document.querySelector('video');

        if (video && video.src && video.src.indexOf('http') === 0 && !video.src.includes('blob:')) {
            clearInterval(checkVideo);

            // Linki bulduk, arka plana (background.js) gönder
            chrome.runtime.sendMessage({
                action: 'doodstream_extracted',
                mp4_url: video.src,
                page_url: window.location.href
            });
        }
    }, 500);
})();
