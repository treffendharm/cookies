/**
 * Treffend Cookies Plugin
 * Handles cookie consent banner and modal functionality
 * WCAG AA compliant and Dutch law compliant
 */

(function() {
    'use strict';

    // Check if dev mode is enabled (body class set via PHP)
    const devMode = document.body.classList.contains('cookie-dev-mode');
    
    // Get elements
    const banner = document.getElementById('cookie-consent-banner');
    const modal = document.getElementById('cookie-settings-modal');
    const modalOverlay = document.getElementById('cookie-modal-overlay');
    const modalClose = document.getElementById('cookie-modal-close');
    const settingsButton = document.getElementById('btn-cookie-settings');
    const acceptAllButton = document.getElementById('btn-accept-all');
    const rejectAllButton = document.getElementById('btn-reject-all');
    const acceptAllModalButton = document.getElementById('btn-accept-all-modal');
    const rejectAllModalButton = document.getElementById('btn-reject-all-modal');
    const savePreferencesButton = document.getElementById('btn-save-preferences');
    const statusRegion = document.getElementById('cookie-modal-status');
    
    // Cookie category checkboxes
    const analyticsCheckbox = document.getElementById('consent-analytics');
    const marketingCheckbox = document.getElementById('consent-marketing');
    const preferencesCheckbox = document.getElementById('consent-preferences');
    
    // Focus trap variables
    let focusableElements = [];
    let firstFocusableElement = null;
    let lastFocusableElement = null;
    let focusBeforeModal = null;
    
    // Config from the head (version, expiry, log URL, cookies to clean up).
    // A theme with an old head template has no config: fall back to plain storage.
    const config = window.treffendCookies || { version: 1, maxAge: Infinity, logUrl: '', cleanup: {} };
    
    // Consent Mode key per cookie category
    const categoryStorage = {
        analytics: 'analytics_storage',
        marketing: 'ad_storage',
        preferences: 'personalization_storage'
    };
    
    /**
     * Read from localStorage. Storage can be blocked by the browser.
     */
    function getStored(key) {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }
    
    /**
     * Write to localStorage, ignore when blocked
     */
    function setStored(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (e) {}
    }
    
    /**
     * Valid saved consent: checked in the head for version and expiry
     */
    let currentConsent = config.consent !== undefined ? config.consent : parseStoredConsent();
    
    function parseStoredConsent() {
        try {
            return JSON.parse(getStored('consentMode'));
        } catch (e) {
            return null;
        }
    }
    
    /**
     * Check if (valid) consent has been given
     */
    function hasConsent() {
        return currentConsent !== null;
    }
    
    /**
     * Get current consent (Consent Mode object) or null
     */
    function getCurrentConsent() {
        return currentConsent;
    }
    
    /**
     * Random ID for this browser's consent, kept with the choice.
     * The log stores only its hash.
     */
    function getConsentId() {
        let id = getStored('consentId');
        
        if (!id) {
            id = window.crypto && crypto.randomUUID
                ? crypto.randomUUID()
                : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                    const r = Math.random() * 16 | 0;
                    return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
                });
            setStored('consentId', id);
        }
        
        return id;
    }
    
    /**
     * Send the choice to the consent log (proof of consent)
     */
    function logConsent(consent) {
        if (!config.logUrl || !window.fetch) return;
        
        fetch(config.logUrl, {
            method: 'POST',
            keepalive: true,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: getConsentId(),
                analytics: !!consent.analytics,
                marketing: !!consent.marketing,
                preferences: !!consent.preferences,
                version: config.version
            })
        }).catch(function() {});
        
        showConsentId();
    }
    
    /**
     * Show the consent ID in the settings modal, so a visitor can refer to it
     */
    function showConsentId() {
        const element = document.getElementById('cookie-consent-id');
        const id = getStored('consentId');
        
        if (!element || !config.logUrl || !id) return;
        
        element.querySelector('code').textContent = id;
        element.hidden = false;
    }
    
    /**
     * Remove first-party cookies of withdrawn categories (e.g. _ga after rejecting analytics)
     */
    function cleanupCookies(consent) {
        const prefixes = [];
        
        Object.keys(config.cleanup || {}).forEach(function(category) {
            if (!consent[category]) {
                prefixes.push.apply(prefixes, config.cleanup[category]);
            }
        });
        
        if (!prefixes.length) return;
        
        const hostParts = location.hostname.split('.');
        
        document.cookie.split(';').forEach(function(part) {
            const name = part.split('=')[0].trim();
            
            if (!prefixes.some(function(prefix) { return name.indexOf(prefix) === 0; })) return;
            
            // Cookies can be set on any parent domain, so try them all
            const expire = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
            document.cookie = expire;
            for (let i = 0; i < hostParts.length - 1; i++) {
                document.cookie = expire + '; domain=.' + hostParts.slice(i).join('.');
            }
        });
    }
    
    /**
     * Load code per category (<template data-cookie-category>) once it is granted.
     * Scripts from a template don't run, so they are recreated.
     */
    function loadCategoryCode(consentMode) {
        if (!consentMode) return;
        
        document.querySelectorAll('template[data-cookie-category]:not([data-cookie-loaded])').forEach(function(template) {
            if (consentMode[categoryStorage[template.dataset.cookieCategory]] !== 'granted') return;
            
            const content = template.content.cloneNode(true);
            
            content.querySelectorAll('script').forEach(function(oldScript) {
                const script = document.createElement('script');
                Array.from(oldScript.attributes).forEach(function(attribute) {
                    script.setAttribute(attribute.name, attribute.value);
                });
                script.textContent = oldScript.textContent;
                oldScript.replaceWith(script);
            });
            
            template.setAttribute('data-cookie-loaded', '');
            template.after(content);
        });
    }
    
    /**
     * Run trackers the plugin held back (<script type="text/plain" data-cookie-category>)
     * and tracking pixels (<img data-cookie-src>) once their category is granted.
     */
    function loadScripts(consentMode) {
        if (!consentMode) return;
        
        document.querySelectorAll('script[type="text/plain"][data-cookie-category]').forEach(function(oldScript) {
            if (consentMode[categoryStorage[oldScript.dataset.cookieCategory]] !== 'granted') return;
            
            const script = document.createElement('script');
            Array.from(oldScript.attributes).forEach(function(attribute) {
                if (attribute.name !== 'type' && attribute.name.indexOf('data-cookie-') !== 0) {
                    script.setAttribute(attribute.name, attribute.value);
                }
            });
            if (oldScript.dataset.cookieType) {
                script.type = oldScript.dataset.cookieType;
            }
            // Keep the page order between scripts with a src
            script.async = oldScript.hasAttribute('async');
            script.textContent = oldScript.textContent;
            script.setAttribute('data-cookie-ran', oldScript.dataset.cookieCategory);
            oldScript.replaceWith(script);
        });
        
        document.querySelectorAll('img[data-cookie-src]').forEach(function(img) {
            if (consentMode[categoryStorage[img.dataset.cookieCategory]] !== 'granted') return;
            img.src = img.dataset.cookieSrc;
            img.removeAttribute('data-cookie-src');
        });
    }
    
    /**
     * Tell GTM and other scripts about the choice: event `treffend_consent`
     */
    function pushConsentEvent(consentMode, action) {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            event: 'treffend_consent',
            consent_action: action,
            consent_analytics: consentMode.analytics_storage,
            consent_marketing: consentMode.ad_storage,
            consent_preferences: consentMode.personalization_storage
        });
    }
    
    /**
     * Set consent and update Google Consent Mode
     */
    function setConsent(consent) {
        const consentMode = {
            'functionality_storage': consent.necessary ? 'granted' : 'denied',
            'security_storage': consent.necessary ? 'granted' : 'denied',
            'ad_storage': consent.marketing ? 'granted' : 'denied',
            'ad_user_data': consent.marketing ? 'granted' : 'denied',
            'ad_personalization': consent.marketing ? 'granted' : 'denied',
            'analytics_storage': consent.analytics ? 'granted' : 'denied',
            'personalization_storage': consent.preferences ? 'granted' : 'denied',
        };
        
        // Code that already runs can't be stopped: reload when its category is withdrawn
        const mustReload = Object.keys(categoryStorage).some(function(category) {
            return !consent[category] && currentConsent && currentConsent[categoryStorage[category]] === 'granted'
                && document.querySelector('template[data-cookie-category="' + category + '"][data-cookie-loaded], [data-cookie-ran="' + category + '"]');
        });
        
        // Update Google Consent Mode V2
        if (typeof gtag === 'function') {
            gtag('consent', 'update', consentMode);
        }
        
        // Store consent
        setStored('consentMode', JSON.stringify(consentMode));
        setStored('consentTimestamp', Date.now().toString());
        setStored('consentVersion', String(config.version));
        currentConsent = consentMode;
        config.consent = consentMode;
        
        // Withdrawn categories: remove their cookies
        cleanupCookies(consent);
        
        // Load what is now allowed
        loadEmbeds(consentMode);
        loadCategoryCode(consentMode);
        loadScripts(consentMode);
        pushConsentEvent(consentMode, 'update');
        logConsent(consent);
        
        if (mustReload) {
            window.location.reload();
            return;
        }
        
        // Announce to screen readers
        announceStatus('Cookie voorkeuren opgeslagen');
    }
    
    /**
     * Current consent as categories (true/false)
     */
    function getConsentFromStorage() {
        const consent = getCurrentConsent() || {};
        return {
            necessary: true,
            analytics: consent.analytics_storage === 'granted',
            marketing: consent.ad_storage === 'granted',
            preferences: consent.personalization_storage === 'granted'
        };
    }
    
    /**
     * Load blocked embeds (iframe[data-cookie-src]) whose category is granted
     */
    function loadEmbeds(consentMode) {
        if (!consentMode) return;
        
        document.querySelectorAll('iframe[data-cookie-src]').forEach(function(frame) {
            if (consentMode[categoryStorage[frame.dataset.cookieCategory]] !== 'granted') return;
            
            const placeholder = frame.previousElementSibling;
            if (placeholder && placeholder.classList.contains('cookie-embed')) {
                placeholder.remove();
            }
            
            frame.src = frame.dataset.cookieSrc;
            frame.removeAttribute('data-cookie-src');
            frame.hidden = false;
        });
    }
    
    /**
     * "Accept & load" on a blocked embed: grant only that category
     */
    function handleEmbedAccept(button) {
        const placeholder = button.closest('.cookie-embed');
        const frame = placeholder.nextElementSibling;
        const consent = getConsentFromStorage();
        
        consent[placeholder.dataset.cookieCategory] = true;
        setConsent(consent);
        hideBanner();
        
        // Keep keyboard focus on the content that just loaded
        if (frame && frame.tagName === 'IFRAME') {
            frame.focus();
        }
    }
    
    /**
     * Get consent from checkboxes
     */
    function getConsentFromCheckboxes() {
        return {
            necessary: true, // Always true, cannot be disabled
            analytics: analyticsCheckbox ? analyticsCheckbox.checked : false,
            marketing: marketingCheckbox ? marketingCheckbox.checked : false,
            preferences: preferencesCheckbox ? preferencesCheckbox.checked : false
        };
    }
    
    /**
     * Load consent into checkboxes
     */
    function loadConsentIntoCheckboxes() {
        const consent = getCurrentConsent();
        if (!consent) {
            // No consent given yet - all optional cookies should be unchecked (Dutch law)
            if (analyticsCheckbox) analyticsCheckbox.checked = false;
            if (marketingCheckbox) marketingCheckbox.checked = false;
            if (preferencesCheckbox) preferencesCheckbox.checked = false;
            return;
        }
        
        // Load saved preferences
        if (analyticsCheckbox) {
            analyticsCheckbox.checked = consent.analytics_storage === 'granted';
        }
        if (marketingCheckbox) {
            marketingCheckbox.checked = consent.ad_storage === 'granted';
        }
        if (preferencesCheckbox) {
            preferencesCheckbox.checked = consent.personalization_storage === 'granted';
        }
    }
    
    /**
     * Hide banner
     */
    function hideBanner() {
        if (banner) {
            banner.style.display = 'none';
            banner.setAttribute('aria-hidden', 'true');
        }
    }
    
    /**
     * Show banner
     */
    function showBanner() {
        if (banner) {
            banner.style.display = 'flex';
            banner.setAttribute('aria-hidden', 'false');
        }
    }
    
    /**
     * Open modal
     */
    function openModal() {
        if (!modal) return;
        
        // Remember where focus was, to return there on close
        focusBeforeModal = document.activeElement;
        
        // Load current consent into checkboxes
        loadConsentIntoCheckboxes();
        
        // Show modal
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        modalOverlay.setAttribute('aria-hidden', 'false');
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
        
        // Set up focus trap
        setupFocusTrap();
        
        // Focus first focusable element
        if (firstFocusableElement) {
            firstFocusableElement.focus();
        }
        
        // Announce to screen readers
        announceStatus('Cookie instellingen geopend');
    }
    
    /**
     * Close modal
     */
    function closeModal() {
        if (!modal) return;
        
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        modalOverlay.setAttribute('aria-hidden', 'true');
        
        // Restore body scroll
        document.body.style.overflow = '';
        
        // Return focus to where it was, if that element is still visible
        if (focusBeforeModal && focusBeforeModal.offsetParent !== null) {
            focusBeforeModal.focus();
        }
        focusBeforeModal = null;
        
        // Announce to screen readers
        announceStatus('Cookie instellingen gesloten');
    }
    
    /**
     * Setup focus trap for modal (WCAG requirement)
     */
    function setupFocusTrap() {
        if (!modal) return;
        
        // Get all focusable elements within modal
        const focusableSelectors = [
            'a[href]',
            'button:not([disabled])',
            'input:not([disabled])',
            'select:not([disabled])',
            'textarea:not([disabled])',
            '[tabindex]:not([tabindex="-1"])'
        ].join(', ');
        
        focusableElements = Array.from(modal.querySelectorAll(focusableSelectors));
        
        // Filter out elements that are not visible
        focusableElements = focusableElements.filter(el => {
            const style = window.getComputedStyle(el);
            return style.display !== 'none' && style.visibility !== 'hidden';
        });
        
        if (focusableElements.length > 0) {
            firstFocusableElement = focusableElements[0];
            lastFocusableElement = focusableElements[focusableElements.length - 1];
        }
    }
    
    /**
     * Handle keyboard navigation in modal
     */
    function handleModalKeydown(e) {
        if (!modal || modal.getAttribute('aria-hidden') === 'true') return;
        
        // Close on Escape
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }
        
        // Trap focus with Tab
        if (e.key === 'Tab') {
            if (focusableElements.length === 0) {
                e.preventDefault();
                return;
            }
            
            if (e.shiftKey) {
                // Shift + Tab
                if (document.activeElement === firstFocusableElement) {
                    e.preventDefault();
                    lastFocusableElement.focus();
                }
            } else {
                // Tab
                if (document.activeElement === lastFocusableElement) {
                    e.preventDefault();
                    firstFocusableElement.focus();
                }
            }
        }
    }
    
    /**
     * Announce status to screen readers (WCAG requirement)
     */
    function announceStatus(message) {
        if (statusRegion) {
            statusRegion.textContent = message;
            // Clear after announcement
            setTimeout(() => {
                statusRegion.textContent = '';
            }, 1000);
        }
    }
    
    /**
     * Handle accept all
     */
    function handleAcceptAll() {
        const consent = {
            necessary: true,
            analytics: true,
            marketing: true,
            preferences: true
        };
        
        setConsent(consent);
        hideBanner();
        if (modal && modal.getAttribute('aria-hidden') === 'false') {
            closeModal();
        }
    }
    
    /**
     * Handle reject all
     */
    function handleRejectAll() {
        const consent = {
            necessary: true, // Always true
            analytics: false,
            marketing: false,
            preferences: false
        };
        
        setConsent(consent);
        hideBanner();
        if (modal && modal.getAttribute('aria-hidden') === 'false') {
            closeModal();
        }
    }
    
    /**
     * Handle save preferences
     */
    function handleSavePreferences() {
        const consent = getConsentFromCheckboxes();
        setConsent(consent);
        hideBanner();
        closeModal();
    }
    
    /**
     * Initialize banner visibility
     */
    function initBannerVisibility() {
        const hasStoredConsent = hasConsent();
        
        // Show banner if:
        // 1. Dev mode is enabled, OR
        // 2. No consent has been given yet
        if (devMode || !hasStoredConsent) {
            showBanner();
        } else {
            hideBanner();
        }
    }
    
    /**
     * Initialize event listeners
     */
    function initEventListeners() {
        // Settings button - open modal
        if (settingsButton) {
            settingsButton.addEventListener('click', function(e) {
                e.preventDefault();
                openModal();
            });
        }
        
        // Accept all button (banner)
        if (acceptAllButton) {
            acceptAllButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleAcceptAll();
            });
        }
        
        // Reject all button (banner)
        if (rejectAllButton) {
            rejectAllButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleRejectAll();
            });
        }
        
        // Accept all button (modal)
        if (acceptAllModalButton) {
            acceptAllModalButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleAcceptAll();
            });
        }
        
        // Reject all button (modal)
        if (rejectAllModalButton) {
            rejectAllModalButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleRejectAll();
            });
        }
        
        // Save preferences button
        if (savePreferencesButton) {
            savePreferencesButton.addEventListener('click', function(e) {
                e.preventDefault();
                handleSavePreferences();
            });
        }
        
        // Close modal buttons
        if (modalClose) {
            modalClose.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal();
            });
        }
        
        if (modalOverlay) {
            modalOverlay.addEventListener('click', function(e) {
                e.preventDefault();
                closeModal();
            });
        }
        
        // Keyboard navigation
        document.addEventListener('keydown', handleModalKeydown);
        
        // Update focus trap when modal content changes
        if (modal) {
            const observer = new MutationObserver(setupFocusTrap);
            observer.observe(modal, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
        }
        
        // Accept & load buttons on blocked embeds
        document.addEventListener('click', function(e) {
            const button = e.target.closest('.cookie-embed-button');
            if (button) {
                e.preventDefault();
                handleEmbedAccept(button);
            }
        });
        
        // Listen for clicks on menu links with cookie settings hash
        // This allows site admins to add a custom link in menus with URL: #cookie-settings
        document.addEventListener('click', function(e) {
            const link = e.target.closest('a[href*="#cookie-settings"], a[href*="#treffend-cookie-settings"], [data-cookie-settings]');
            if (link && typeof window.treffendCookiesOpenModal === 'function') {
                e.preventDefault();
                window.treffendCookiesOpenModal();
            }
        });
    }
    
    /**
     * Initialize plugin
     */
    function init() {
        // Initialize banner visibility
        initBannerVisibility();
        
        // Initialize event listeners
        initEventListeners();
        
        // Load consent into checkboxes if modal exists
        if (modal) {
            loadConsentIntoCheckboxes();
        }
        
        // Load what already has consent
        if (hasConsent()) {
            loadEmbeds(currentConsent);
            loadCategoryCode(currentConsent);
            loadScripts(currentConsent);
            pushConsentEvent(currentConsent, 'load');
            showConsentId();
        }
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    // Expose openModal function globally for external use
    window.treffendCookiesOpenModal = openModal;
    
})();
