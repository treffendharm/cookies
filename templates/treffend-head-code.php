<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }

    // Default consent before any tag loads (Dutch law: no tracking cookies before consent).
    // Storage can be blocked by the browser, so fall back to denied.
    (function() {
        var consent = {
            'ad_storage': 'denied',
            'analytics_storage': 'denied',
            'ad_user_data': 'denied',
            'ad_personalization': 'denied',
            'personalization_storage': 'denied',
            'functionality_storage': 'denied',
            'security_storage': 'denied',
        };
        var userId = null;

        try {
            var saved = localStorage.getItem('consentMode');
            if (saved !== null) {
                consent = JSON.parse(saved);
            }
            userId = localStorage.getItem('userId');
        } catch (e) {}

        gtag('consent', 'default', consent);

        if (userId !== null) {
            window.dataLayer.push({
                'user_id': userId
            });
        }
    })();
</script>
