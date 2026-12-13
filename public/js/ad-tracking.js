(() => {
    const root = document.getElementById('ad-tracking-root');
    if (!root) {
        return;
    }

    const banner = document.getElementById('ad-consent-banner');
    const settingsButton = document.getElementById('ad-consent-settings');
    const warning = root.querySelector('[data-ad-consent-warning]');
    const acceptButton = root.querySelector('[data-ad-consent="accept"]');
    const consentKey = 'bismillah_nikah_ad_consent_v2';
    const pageViewEnabled = root.dataset.trackPageview === 'true';
    const pixelsEnabled = root.dataset.pixelsEnabled === 'true';
    const metaPixelId = pixelsEnabled ? root.dataset.metaPixelId : '';
    const tiktokPixelId = pixelsEnabled ? root.dataset.tiktokPixelId : '';
    const googleAdsConversionId = pixelsEnabled ? root.dataset.googleAdsConversionId : '';
    const googleAdsConversionLabel = pixelsEnabled ? root.dataset.googleAdsConversionLabel : '';
    const adsensePublisherId = root.dataset.adsenseEnabled === 'true' ? root.dataset.adsensePublisherId : '';
    const eventName = root.dataset.event;
    const hasPixel = Boolean(metaPixelId || tiktokPixelId || googleAdsConversionId);
    const hasAdsense = Boolean(adsensePublisherId && root.dataset.adsenseEnabled === 'true');
    let consent = null;
    let storageAvailable = true;
    let integrationsInitialized = false;

    if (!hasPixel && !hasAdsense) {
        return;
    }

    try {
        consent = window.localStorage.getItem(consentKey);
    } catch (error) {
        storageAvailable = false;
        warning.hidden = false;
        acceptButton.disabled = true;
    }

    function sanitizeCurrentUrl() {
        if (!pageViewEnabled) {
            return;
        }

        const url = new URL(window.location.href);
        const safeParams = new URLSearchParams();
        const allowedParams = new Set(['fbclid', 'gclid', 'gbraid', 'wbraid', 'ttclid', 'msclkid']);

        url.searchParams.forEach((value, key) => {
            const normalizedKey = key.toLowerCase();
            if (allowedParams.has(normalizedKey) || normalizedKey.startsWith('utm_')) {
                safeParams.append(key, value);
            }
        });

        const safeSearch = safeParams.toString();
        const safeUrl = `${url.pathname}${safeSearch ? `?${safeSearch}` : ''}${url.hash}`;
        if (`${url.pathname}${url.search}${url.hash}` !== safeUrl) {
            window.history.replaceState(window.history.state, '', safeUrl);
        }
    }

    function appendScript(src) {
        const script = document.createElement('script');
        script.async = true;
        script.src = src;
        document.head.appendChild(script);
    }

    function initializeMetaPixel() {
        if (!metaPixelId) {
            return;
        }

        if (!window.fbq) {
            const fbq = function () {
                if (fbq.callMethod) {
                    fbq.callMethod.apply(fbq, arguments);
                } else {
                    fbq.queue.push(arguments);
                }
            };
            fbq.queue = [];
            fbq.loaded = true;
            fbq.version = '2.0';
            window.fbq = fbq;
            window._fbq = fbq;
            appendScript('https://connect.facebook.net/en_US/fbevents.js');
        }

        window.fbq('set', 'autoConfig', false, metaPixelId);
        window.fbq('init', metaPixelId);
    }

    function initializeTikTokPixel() {
        if (!tiktokPixelId) {
            return;
        }

        window.TiktokAnalyticsObject = 'ttq';
        const ttq = window.ttq = window.ttq || [];
        if (!ttq.load) {
            ttq.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie', 'holdConsent', 'revokeConsent', 'grantConsent'];
            ttq.setAndDefer = function (target, method) {
                target[method] = function () {
                    target.push([method].concat(Array.prototype.slice.call(arguments)));
                };
            };
            ttq.methods.forEach((method) => ttq.setAndDefer(ttq, method));
            ttq.instance = function (pixelId) {
                const instance = ttq._i[pixelId] || [];
                ttq.methods.forEach((method) => ttq.setAndDefer(instance, method));
                return instance;
            };
            ttq.load = function (pixelId) {
                const scriptUrl = 'https://analytics.tiktok.com/i18n/pixel/events.js';
                ttq._i = ttq._i || {};
                ttq._i[pixelId] = [];
                ttq._i[pixelId]._u = scriptUrl;
                ttq._t = ttq._t || {};
                ttq._t[pixelId] = Date.now();
                ttq._o = ttq._o || {};
                ttq._o[pixelId] = {};
                appendScript(`${scriptUrl}?sdkid=${encodeURIComponent(pixelId)}&lib=ttq`);
            };
        }
        ttq.load(tiktokPixelId);
    }

    function initializeGoogleTag() {
        if (!googleAdsConversionId) {
            return;
        }

        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
        });
        window.gtag('consent', 'update', {
            ad_storage: 'granted',
            ad_user_data: 'granted',
            ad_personalization: 'granted',
        });
        window.gtag('config', googleAdsConversionId, { send_page_view: false });
        appendScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(googleAdsConversionId)}`);
    }

    function initializeAdSense() {
        if (!hasAdsense) {
            return;
        }

        const adsenseSlots = document.querySelectorAll('[data-adsense-slot]');
        if (adsenseSlots.length === 0) {
            return;
        }

        const adsbygoogle = window.adsbygoogle = window.adsbygoogle || [];
        adsbygoogle.requestNonPersonalizedAds = 0;
        if (!document.querySelector('[data-adsense-loader]')) {
            const script = document.createElement('script');
            script.async = true;
            script.crossOrigin = 'anonymous';
            script.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(adsensePublisherId)}`;
            script.dataset.adsenseLoader = 'true';
            document.head.appendChild(script);
        }

        adsenseSlots.forEach((slot) => {
            const container = slot.closest('[data-adsense-container]');
            if (!container) {
                return;
            }
            container.hidden = false;
            if (slot.dataset.requested === 'true') {
                return;
            }

            slot.dataset.requested = 'true';
            const requestAd = () => window.adsbygoogle.push({});
            window.setTimeout(() => {
                if (slot.dataset.adStatus !== 'filled') {
                    container.hidden = true;
                }
            }, 10000);
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        requestAd();
                    }
                });
                observer.observe(container);
            } else {
                requestAd();
            }
        });
    }

    function observeAdSenseSlots() {
        if (!hasAdsense || !('MutationObserver' in window)) {
            return;
        }

        const observer = new MutationObserver(() => {
            if (consent === 'granted' && storageAvailable) {
                const hasUnrequestedSlot = [...document.querySelectorAll('[data-adsense-slot]')]
                    .some((slot) => slot.dataset.requested !== 'true');
                if (hasUnrequestedSlot) {
                    initializeAdSense();
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    function initializeIntegrations() {
        if (integrationsInitialized) {
            if (window.fbq) {
                window.fbq('consent', 'grant');
            }
            if (window.ttq && window.ttq.grantConsent) {
                window.ttq.grantConsent();
            }
            if (window.gtag) {
                window.gtag('consent', 'update', {
                    ad_storage: 'granted',
                    ad_user_data: 'granted',
                    ad_personalization: 'granted',
                });
            }
            if (window.adsbygoogle) {
                window.adsbygoogle.requestNonPersonalizedAds = 0;
            }
            return;
        }

        integrationsInitialized = true;
        if (hasPixel && (pageViewEnabled || eventName)) {
            initializeMetaPixel();
            initializeTikTokPixel();
            initializeGoogleTag();
        }
        initializeAdSense();
    }

    function trackPageView() {
        if (!pageViewEnabled) {
            return;
        }

        if (metaPixelId) {
            window.fbq('track', 'PageView');
        }
        if (tiktokPixelId) {
            window.ttq.page();
        }
        if (googleAdsConversionId) {
            window.gtag('event', 'page_view', {
                page_location: window.location.href,
                page_title: document.title,
            });
        }
    }

    function trackConversion() {
        if (eventName === 'registration') {
            if (metaPixelId) {
                window.fbq('track', 'CompleteRegistration');
            }
            if (tiktokPixelId) {
                window.ttq.track('CompleteRegistration');
            }
            if (googleAdsConversionId && googleAdsConversionLabel) {
                window.gtag('event', 'conversion', {
                    send_to: `${googleAdsConversionId}/${googleAdsConversionLabel}`,
                });
            }
        }

        if (eventName === 'login') {
            if (metaPixelId) {
                window.fbq('trackCustom', 'Login');
            }
            if (tiktokPixelId) {
                window.ttq.track('Login');
            }
            if (googleAdsConversionId) {
                window.gtag('event', 'login');
            }
        }
    }

    function grantConsent(sendPageView, sendConversion) {
        initializeIntegrations();
        consent = 'granted';
        if (sendPageView) {
            trackPageView();
        }
        if (sendConversion && eventName) {
            trackConversion();
        }
    }

    function revokeConsent() {
        consent = 'denied';
        if (window.fbq) {
            window.fbq('consent', 'revoke');
        }
        if (window.ttq && window.ttq.revokeConsent) {
            window.ttq.revokeConsent();
        }
        if (window.gtag) {
            window.gtag('consent', 'update', {
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied',
                analytics_storage: 'denied',
            });
        }
        if (window.adsbygoogle) {
            window.adsbygoogle.requestNonPersonalizedAds = 1;
        }
    }

    function saveConsent(value) {
        try {
            window.localStorage.setItem(consentKey, value);
            storageAvailable = true;
            warning.hidden = true;
            acceptButton.disabled = false;
            return true;
        } catch (error) {
            storageAvailable = false;
            warning.hidden = false;
            acceptButton.disabled = true;
            return false;
        }
    }

    root.querySelectorAll('[data-ad-consent="accept"]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!storageAvailable || !saveConsent('granted')) {
                return;
            }
            banner.hidden = true;
            settingsButton.hidden = false;
            grantConsent(true, false);
        });
    });

    root.querySelectorAll('[data-ad-consent="reject"]').forEach((button) => {
        button.addEventListener('click', () => {
            saveConsent('denied');
            revokeConsent();
            banner.hidden = true;
            settingsButton.hidden = false;
        });
    });

    settingsButton.addEventListener('click', () => {
        banner.hidden = false;
        settingsButton.hidden = true;
        acceptButton.focus();
    });

    sanitizeCurrentUrl();
    observeAdSenseSlots();
    if (consent === 'granted' && storageAvailable) {
        settingsButton.hidden = false;
        grantConsent(true, true);
    } else {
        banner.hidden = false;
        settingsButton.hidden = true;
    }
})();
