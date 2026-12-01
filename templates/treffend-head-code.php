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

        if (userId !== null) {
            window.dataLayer.push({
                'user_id': userId
            });
        }
    })(window.treffendCookies);
</script>
