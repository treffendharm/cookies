<?php

/**
 * Known scripts and cookies. Used to block scripts until consent and to
 * classify the cookie scan. Extend with the filter `treffend_cookie_known`.
 *
 * scripts: src = regex on the script/pixel URL, inline = regex on inline code,
 *          consentMode = respects Google Consent Mode (only blocked in strict mode).
 * cookies: name = exact name or prefix ending in *.
 * Categories: necessary, analytics, marketing, preferences.
 */
defined('ABSPATH') || exit;

return array(
    'scripts' => array(
        'google-tag-manager' => array(
            'label' => 'Google Tag Manager',
            'category' => 'necessary',
            'never' => true,
            'src' => '#googletagmanager\.com/gtm\.js#i',
            'inline' => '#googletagmanager\.com/gtm\.js#',
        ),
        'google-analytics' => array(
            'label' => 'Google Analytics',
            'category' => 'analytics',
            'consentMode' => true,
            'src' => '#googletagmanager\.com/gtag/js\?id=(G|UA)-|google-analytics\.com/(analytics|ga)\.js#i',
            'inline' => "#gtag\(\s*['\"]config['\"]\s*,\s*['\"](G|UA)-#",
        ),
        'google-ads' => array(
            'label' => 'Google Ads',
            'category' => 'marketing',
            'consentMode' => true,
            'src' => '#googletagmanager\.com/gtag/js\?id=(AW|DC)-|googleadservices\.com|googlesyndication\.com|doubleclick\.net#i',
            'inline' => "#gtag\(\s*['\"]config['\"]\s*,\s*['\"](AW|DC)-#",
        ),
        'meta-pixel' => array(
            'label' => 'Meta Pixel',
            'category' => 'marketing',
            'src' => '#connect\.facebook\.net|facebook\.com/tr#i',
            'inline' => '#fbq\(\s*[\'"]init#',
        ),
        'tiktok' => array(
            'label' => 'TikTok Pixel',
            'category' => 'marketing',
            'src' => '#analytics\.tiktok\.com#i',
            'inline' => '#ttq\.(load|page)\(|analytics\.tiktok\.com#',
        ),
        'linkedin' => array(
            'label' => 'LinkedIn Insight',
            'category' => 'marketing',
            'src' => '#snap\.licdn\.com|px\.ads\.linkedin\.com#i',
            'inline' => '#_linkedin_partner_id#',
        ),
        'pinterest' => array(
            'label' => 'Pinterest Tag',
            'category' => 'marketing',
            'src' => '#s\.pinimg\.com/ct|ct\.pinterest\.com#i',
            'inline' => '#pintrk\(#',
        ),
        'microsoft-ads' => array(
            'label' => 'Microsoft Advertising (Bing)',
            'category' => 'marketing',
            'src' => '#bat\.bing\.com#i',
            'inline' => '#bat\.bing\.com|uetq#',
        ),
        'snapchat' => array(
            'label' => 'Snapchat Pixel',
            'category' => 'marketing',
            'src' => '#sc-static\.net/scevent#i',
            'inline' => '#snaptr\(#',
        ),
        'x-ads' => array(
            'label' => 'X (Twitter) Pixel',
            'category' => 'marketing',
            'src' => '#static\.ads-twitter\.com#i',
            'inline' => '#twq\(#',
        ),
        'hubspot' => array(
            'label' => 'HubSpot',
            'category' => 'marketing',
            'src' => '#js\.hs-scripts\.com|js\.hs-analytics\.net|js\.hsforms\.net#i',
            'inline' => '#js\.hs-scripts\.com#',
        ),
        'leadinfo' => array(
            'label' => 'Leadinfo',
            'category' => 'marketing',
            'src' => '#cdn\.leadinfo\.net#i',
            'inline' => '#leadinfo\.net#',
        ),
        'hotjar' => array(
            'label' => 'Hotjar',
            'category' => 'analytics',
            'src' => '#static\.hotjar\.com#i',
            'inline' => '#static\.hotjar\.com|hjid#',
        ),
        'clarity' => array(
            'label' => 'Microsoft Clarity',
            'category' => 'analytics',
            'src' => '#clarity\.ms/tag#i',
            'inline' => '#clarity\.ms/tag#',
        ),
        'matomo' => array(
            'label' => 'Matomo',
            'category' => 'analytics',
            'src' => '#/matomo\.js|/piwik\.js#i',
            'inline' => '#_paq\.push#',
        ),
    ),

    'cookies' => array(
        // Necessary
        array('name' => 'wordpress_logged_in_*', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Houdt ingelogde gebruikers ingelogd.', 'duration' => 'Sessie'),
        array('name' => 'wordpress_sec_*', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Beveiligde login van ingelogde gebruikers.', 'duration' => 'Sessie'),
        array('name' => 'wordpress_test_cookie', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Controleert of cookies aan staan bij het inloggen.', 'duration' => 'Sessie'),
        array('name' => 'wp-settings-*', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Beheerinstellingen van ingelogde gebruikers.', 'duration' => '1 jaar'),
        array('name' => 'wp_lang', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Taal van het inlogscherm.', 'duration' => 'Sessie'),
        array('name' => 'comment_author_*', 'category' => 'necessary', 'provider' => 'WordPress', 'purpose' => 'Onthoudt naam en e-mail bij een reactie.', 'duration' => '1 jaar'),
        array('name' => 'PHPSESSID', 'category' => 'necessary', 'provider' => 'Website', 'purpose' => 'Sessie op de server.', 'duration' => 'Sessie'),
        array('name' => 'woocommerce_*', 'category' => 'necessary', 'provider' => 'WooCommerce', 'purpose' => 'Winkelwagen en bestelling.', 'duration' => 'Sessie'),
        array('name' => 'wp_woocommerce_session_*', 'category' => 'necessary', 'provider' => 'WooCommerce', 'purpose' => 'Winkelwagen en bestelling.', 'duration' => '2 dagen'),
        array('name' => '__cf_bm', 'category' => 'necessary', 'provider' => 'Cloudflare', 'purpose' => 'Beveiliging tegen bots.', 'duration' => '30 minuten'),
        array('name' => 'cf_clearance', 'category' => 'necessary', 'provider' => 'Cloudflare', 'purpose' => 'Beveiliging tegen bots.', 'duration' => '1 jaar'),
        array('name' => 'consentMode', 'category' => 'necessary', 'provider' => 'Deze website', 'purpose' => 'Bewaart je cookiekeuze (localStorage).', 'duration' => '12 maanden'),
        array('name' => 'consentTimestamp', 'category' => 'necessary', 'provider' => 'Deze website', 'purpose' => 'Tijdstip van je cookiekeuze (localStorage).', 'duration' => '12 maanden'),
        array('name' => 'consentVersion', 'category' => 'necessary', 'provider' => 'Deze website', 'purpose' => 'Versie van de cookiekeuze (localStorage).', 'duration' => '12 maanden'),
        array('name' => 'consentId', 'category' => 'necessary', 'provider' => 'Deze website', 'purpose' => 'Toestemmings-ID als bewijs van je keuze (localStorage).', 'duration' => '12 maanden'),

        // Analytics
        array('name' => '_ga', 'category' => 'analytics', 'provider' => 'Google Analytics', 'purpose' => 'Onderscheidt bezoekers.', 'duration' => '2 jaar'),
        array('name' => '_ga_*', 'category' => 'analytics', 'provider' => 'Google Analytics', 'purpose' => 'Houdt de sessie bij.', 'duration' => '2 jaar'),
        array('name' => '_gid', 'category' => 'analytics', 'provider' => 'Google Analytics', 'purpose' => 'Onderscheidt bezoekers.', 'duration' => '24 uur'),
        array('name' => '_gat*', 'category' => 'analytics', 'provider' => 'Google Analytics', 'purpose' => 'Beperkt het aantal verzoeken.', 'duration' => '1 minuut'),
        array('name' => '_hjSessionUser_*', 'category' => 'analytics', 'provider' => 'Hotjar', 'purpose' => 'Herkent terugkerende bezoekers.', 'duration' => '1 jaar'),
        array('name' => '_hj*', 'category' => 'analytics', 'provider' => 'Hotjar', 'purpose' => 'Meet gedrag op de website.', 'duration' => 'Tot 1 jaar'),
        array('name' => '_clck', 'category' => 'analytics', 'provider' => 'Microsoft Clarity', 'purpose' => 'Herkent terugkerende bezoekers.', 'duration' => '1 jaar'),
        array('name' => '_clsk', 'category' => 'analytics', 'provider' => 'Microsoft Clarity', 'purpose' => 'Koppelt paginaweergaven aan een sessie.', 'duration' => '1 dag'),
        array('name' => 'CLID', 'category' => 'analytics', 'provider' => 'Microsoft Clarity', 'purpose' => 'Herkent bezoekers.', 'duration' => '1 jaar'),
        array('name' => '_pk_id*', 'category' => 'analytics', 'provider' => 'Matomo', 'purpose' => 'Onderscheidt bezoekers.', 'duration' => '13 maanden'),
        array('name' => '_pk_ses*', 'category' => 'analytics', 'provider' => 'Matomo', 'purpose' => 'Houdt de sessie bij.', 'duration' => '30 minuten'),

        // Marketing
        array('name' => '_gcl_*', 'category' => 'marketing', 'provider' => 'Google Ads', 'purpose' => 'Meet conversies van advertenties.', 'duration' => '90 dagen'),
        array('name' => 'IDE', 'category' => 'marketing', 'provider' => 'Google (DoubleClick)', 'purpose' => 'Toont gerichte advertenties.', 'duration' => '13 maanden'),
        array('name' => '_fbp', 'category' => 'marketing', 'provider' => 'Meta', 'purpose' => 'Advertenties en conversiemeting.', 'duration' => '90 dagen'),
        array('name' => '_fbc', 'category' => 'marketing', 'provider' => 'Meta', 'purpose' => 'Onthoudt via welke advertentie je kwam.', 'duration' => '90 dagen'),
        array('name' => '_ttp', 'category' => 'marketing', 'provider' => 'TikTok', 'purpose' => 'Advertenties en conversiemeting.', 'duration' => '13 maanden'),
        array('name' => '_tt_enable_cookie', 'category' => 'marketing', 'provider' => 'TikTok', 'purpose' => 'Controleert of cookies werken.', 'duration' => '13 maanden'),
        array('name' => 'li_fat_id', 'category' => 'marketing', 'provider' => 'LinkedIn', 'purpose' => 'Meet conversies van advertenties.', 'duration' => '30 dagen'),
        array('name' => '_uetsid', 'category' => 'marketing', 'provider' => 'Microsoft Advertising', 'purpose' => 'Meet conversies van advertenties.', 'duration' => '1 dag'),
        array('name' => '_uetvid', 'category' => 'marketing', 'provider' => 'Microsoft Advertising', 'purpose' => 'Herkent bezoekers voor advertenties.', 'duration' => '13 maanden'),
        array('name' => '_pin_unauth', 'category' => 'marketing', 'provider' => 'Pinterest', 'purpose' => 'Meet conversies van advertenties.', 'duration' => '1 jaar'),
        array('name' => '_scid*', 'category' => 'marketing', 'provider' => 'Snapchat', 'purpose' => 'Meet conversies van advertenties.', 'duration' => '13 maanden'),
        array('name' => 'hubspotutk', 'category' => 'marketing', 'provider' => 'HubSpot', 'purpose' => 'Herkent bezoekers voor marketing.', 'duration' => '6 maanden'),
        array('name' => '__hs*', 'category' => 'marketing', 'provider' => 'HubSpot', 'purpose' => 'Houdt sessies bij voor marketing.', 'duration' => 'Tot 6 maanden'),
        array('name' => '_lfa*', 'category' => 'marketing', 'provider' => 'Leadinfo', 'purpose' => 'Herkent bedrijven die de site bezoeken.', 'duration' => '2 jaar'),

        // Preferences
        array('name' => 'pll_language', 'category' => 'preferences', 'provider' => 'Polylang', 'purpose' => 'Onthoudt de gekozen taal.', 'duration' => '1 jaar'),
        array('name' => 'wp-wpml_current_language', 'category' => 'preferences', 'provider' => 'WPML', 'purpose' => 'Onthoudt de gekozen taal.', 'duration' => '1 dag'),
    ),
);
