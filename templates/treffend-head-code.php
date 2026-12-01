<?php
/**
 * Consent Mode default and plugin config. Must be the first script in the head.
 *
 * @version 2.0.0
 */
defined('ABSPATH') || exit;
?>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }

    window.treffendCookies = <?= wp_json_encode(treffend_cookie_js_config()); ?>;

    // Default consent before any tag loads (Dutch law: no tracking cookies before consent).
    // A saved choice only counts when it has the current version and is not expired.
    // Storage can be blocked by the browser, so fall back to denied.
    (function(config) {
        var consent = {
            'ad_storage': 'denied',
            'analytics_storage': 'denied',
            'ad_user_data': 'denied',
            'ad_personalization': 'denied',
            'personalization_storage': 'denied',
            'functionality_storage': 'granted',
            'security_storage': 'granted',
        };
        var userId = null;

        config.consent = null;

        // Cookie scan: everything granted, nothing stored
        if (config.scan) {
            for (var key in consent) {
                consent[key] = 'granted';
            }
            config.consent = consent;
            gtag('consent', 'default', consent);
            return;
        }

        try {
            var saved = localStorage.getItem('consentMode');
            var version = parseInt(localStorage.getItem('consentVersion') || '1', 10);
            var age = Date.now() - parseInt(localStorage.getItem('consentTimestamp') || '0', 10);

            if (saved !== null && version === config.version && age < config.maxAge) {
                consent = JSON.parse(saved);
                config.consent = consent;
            }
            userId = localStorage.getItem('userId');
        } catch (e) {}

        gtag('consent', 'default', consent);
        // No ad click identifiers in Google requests while ad_storage is denied
        gtag('set', 'ads_data_redaction', true);

        if (userId !== null) {
            window.dataLayer.push({
                'user_id': userId
            });
        }
    })(window.treffendCookies);

    // Tags can add scripts later in the browser, e.g. a Meta Pixel from Google Tag Manager.
    // Every new <script> whose src matches a known tracker gets type="text/plain" until
    // its category is granted; the plugin JS runs it after consent.
    (function(config) {
        var keys = { analytics: 'analytics_storage', marketing: 'ad_storage', preferences: 'personalization_storage' };
        var patterns = (config.block || []).map(function(item) {
            return [new RegExp(item[0], 'i'), item[1]];
        });

        if (!patterns.length || config.scan) return;

        function hold(script, src) {
            for (var i = 0; i < patterns.length; i++) {
                var category = patterns[i][1];
                if (patterns[i][0].test(src) && !(config.consent && config.consent[keys[category]] === 'granted')) {
                    script.type = 'text/plain';
                    script.setAttribute('data-cookie-category', category);
                    return;
                }
            }
        }

        var srcProperty = Object.getOwnPropertyDescriptor(HTMLScriptElement.prototype, 'src');
        var createElement = document.createElement;

        document.createElement = function(tagName) {
            var element = createElement.apply(document, arguments);

            if (String(tagName).toLowerCase() === 'script') {
                Object.defineProperty(element, 'src', {
                    get: function() {
                        return srcProperty.get.call(this);
                    },
                    set: function(value) {
                        hold(this, String(value));
                        srcProperty.set.call(this, value);
                    },
                    configurable: true
                });

                var setAttribute = element.setAttribute;
                element.setAttribute = function(name, value) {
                    if (String(name).toLowerCase() === 'src') {
                        hold(this, String(value));
                    }
                    return setAttribute.apply(this, arguments);
                };
            }

            return element;
        };
    })(window.treffendCookies);
</script>
