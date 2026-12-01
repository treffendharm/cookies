<?php
/*
Plugin Name: Treffend Cookies
Plugin URI: https://github.com/treffendharm/cookies
Description: This plugin adds a cookie banner to your WordPress site. It works with Google Consent mode v2.
Version: 3.1.1
Requires at least: 6.6
Requires PHP: 7.4
Author: Treffend & Co - Harm van de Kraats
Author URI: https://treffendenco.nl
License: GPL2
Update URI: https://github.com/treffendharm/cookies
*/

defined('ABSPATH') || exit;

// Define plugin version
define('TREFFENDCOOKIE_PLUGIN_VERSION', '3.1.1');
define('TREFFENDCOOKIES_PLUGIN_DIR', __DIR__);
define('TREFFENDCOOKIE_TEMPLATES_DIR', TREFFENDCOOKIES_PLUGIN_DIR . '/templates/');
define('TREFFENDCOOKIE_TEMPLATEPART_DIR', TREFFENDCOOKIES_PLUGIN_DIR . '/template-parts/');


/**
 * Default copy used when an option is still empty.
 *
 * @param string $key
 * @return string
 */
function treffend_cookie_default($key)
{
    $defaults = array(
        'title' => 'Cookies',
        'text' => 'We gebruiken cookies om te meten hoe de website wordt gebruikt (analytics) en om relevante advertenties te tonen (marketing). Je kunt ze accepteren of weigeren en je keuze altijd wijzigen.',
        'accept' => 'Accepteren',
        'decline' => 'Weigeren',
        'settings' => 'Cookie Instellingen',
        'save' => 'Opslaan',
        'accept_all' => 'Alles Accepteren',
        'reject_all' => 'Alles Weigeren',
        'modal_title' => 'Cookie Instellingen',
        'modal_description' => 'Kies welke cookies u wilt accepteren. U kunt uw voorkeuren op elk moment wijzigen.',
        'privacy_label' => 'Privacyverklaring',
        'cookie_policy_label' => 'Cookiebeleid',
        'analytics_title' => 'Analytics',
        'analytics_description' => 'Deze cookies helpen ons te begrijpen hoe bezoekers onze website gebruiken door informatie te verzamelen en te rapporteren.',
        'marketing_title' => 'Marketing',
        'marketing_description' => 'Deze cookies worden gebruikt om advertenties te tonen die relevant zijn voor u en uw interesses.',
        'preferences_title' => 'Voorkeuren',
        'preferences_description' => 'Deze cookies onthouden uw voorkeuren en instellingen om uw ervaring te personaliseren.',
        'embed_text' => 'Deze inhoud van {dienst} plaatst cookies. Accepteer {categorie}-cookies om hem te bekijken.',
        'embed_button' => 'Accepteren en laden',
    );

    return isset($defaults[$key]) ? $defaults[$key] : '';
}

/**
 * Raw value of a plugin setting, or $default when it was never saved.
 * Stored as `options_{name}`: the same rows the old ACF options page used,
 * so existing sites keep their settings.
 *
 * @param string $name
 * @param mixed $default
 * @return mixed
 */
function treffend_cookie_field($name, $default = null)
{
    $value = get_option('options_' . $name, null);

    return $value === null ? $default : $value;
}

/**
 * Option text, or the plugin default when the field is empty.
 *
 * @param string $field_name
 * @param string $default_key
 * @return string
 */
function treffend_cookie_option_text($field_name, $default_key)
{
    $fallback = treffend_cookie_default($default_key);
    $value = treffend_cookie_field($field_name);

    if (!is_string($value) || trim($value) === '') {
        return $fallback;
    }

    return $value;
}

/**
 * Title of a cookie category: analytics, marketing or preferences.
 *
 * @param string $category
 * @return string
 */
function treffend_cookie_category_title($category)
{
    return treffend_cookie_option_text('treffend_cookie-category_' . $category . '_title', $category . '_title');
}

/**
 * Link setting as url, title and target. Null when no url is set.
 *
 * @param string $field_name
 * @param string $fallback_title
 * @return array|null
 */
function treffend_cookie_get_link($field_name, $fallback_title)
{
    $field = treffend_cookie_field($field_name);

    if (is_string($field)) {
        $url = $field;
        $title = '';
        $target = '';
    } elseif (is_array($field)) {
        $url = isset($field['url']) ? $field['url'] : '';
        $title = isset($field['title']) ? $field['title'] : '';
        $target = isset($field['target']) ? $field['target'] : '';
    } else {
        return null;
    }

    if ($url === '') {
        return null;
    }

    return array(
        'url' => $url,
        'title' => $title !== '' ? $title : $fallback_title,
        'target' => $target !== '' ? $target : '_blank',
    );
}

/**
 * Button classes from settings. Empty means the TARS button: `.btn`.
 *
 * @param string $field_name
 * @param string $fallback
 * @return string
 */
function treffend_cookie_button_classes($field_name, $fallback = 'btn')
{
    $field = treffend_cookie_field($field_name);
    $value = is_string($field) ? trim($field) : '';

    if ($value === '') {
        $value = $fallback;
    }

    $classes = preg_split('/\s+/', $value);
    $classes = array_filter(array_map('sanitize_html_class', $classes));
    $classes = implode(' ', $classes);

    return apply_filters('treffend_cookie_button_classes', $classes, $field_name);
}

/**
 * Modal button classes. Visuals come from the theme button class.
 *
 * @param string $variant primary|secondary
 * @param string $field_name
 * @return string
 */
function treffend_cookie_modal_button_class($variant, $field_name)
{
    $variant = $variant === 'secondary' ? 'secondary' : 'primary';
    $theme_class = treffend_cookie_button_classes($field_name, 'btn');

    return trim($theme_class . ' cookie-modal__button cookie-modal__button--' . $variant);
}

function treffend_cookie_get_template($template_name, $args = array())
{
    if (! empty($args) && is_array($args)) {
        extract($args);
    }

    $theme_template = locate_template("treffendcookies/{$template_name}");

    if ($theme_template) {
        include $theme_template;
    } else {
        include TREFFENDCOOKIE_TEMPLATES_DIR . $template_name;
    }
}




// Automatic updates from GitHub Releases
require_once plugin_dir_path(__FILE__) . 'vendor/plugin-update-checker/plugin-update-checker.php';

$treffend_cookies_updater = YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
    'https://github.com/treffendharm/cookies/',
    __FILE__,
    'cookies'
);
$treffend_cookies_updater->getVcsApi()->enableReleaseAssets('/cookies\.zip($|[?&#])/i');

// Include necessary files
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-assets.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-admin.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-public.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-embeds.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-log.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-treffend-cookies-scripts.php';
// actions
require_once plugin_dir_path(__FILE__) . 'includes/actions.php';

// Initialize the plugin
function init_treffend_cookies()
{
    Treffend_Cookies_Assets::init();
    Treffend_Cookies_Admin::init();
    Treffend_Cookies_Public::init();
    Treffend_Cookies_Scripts::init();
    Treffend_Cookies_Log::init();
}
add_action('plugins_loaded', 'init_treffend_cookies');
register_deactivation_hook(__FILE__, array('Treffend_Cookies_Log', 'deactivate'));


// Add settings link to the plugin
function my_plugin_settings($settings)
{
    $settings[] = '<a href="' . get_admin_url(null, 'options-general.php?page=cookie-options') . '">Settings</a>';
    $settings[] = '<a href="https://github.com/treffendharm/cookies/issues" target="_blank">Bugs</a>';
    return $settings;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'my_plugin_settings');


/**
 * Display a cookie settings link/button.
 * The click is handled by the plugin JS (`#cookie-settings` or `data-cookie-settings`).
 *
 * @param string $text Link/button text (default: 'Cookie Instellingen')
 * @param string $class CSS class to add
 * @param string $type 'link' or 'button' (default: 'link')
 * @return string HTML output
 */
function treffend_cookie_settings_link($text = 'Cookie Instellingen', $class = 'treffend-cookie-settings-link', $type = 'link')
{
    if ($type === 'button') {
        return sprintf('<button type="button" class="%s" data-cookie-settings>%s</button>', esc_attr($class), esc_html($text));
    }

    return sprintf('<a href="#cookie-settings" class="%s">%s</a>', esc_attr($class), esc_html($text));
}

/**
 * Whole number option, or the fallback when empty or below 1.
 *
 * @param string $field_name
 * @param int $fallback
 * @return int
 */
function treffend_cookie_option_number($field_name, $fallback)
{
    $value = (int) treffend_cookie_field($field_name, 0);

    return $value > 0 ? $value : $fallback;
}

/**
 * Is this page loaded by the cookie scan of an admin?
 *
 * @return bool
 */
function treffend_cookie_is_scan()
{
    return isset($_GET['treffend_cookie_scan'])
        && current_user_can('manage_options')
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['treffend_cookie_scan'])), 'treffend_cookie_scan');
}

/**
 * Config for the front-end scripts, printed in the head.
 *
 * @return array
 */
function treffend_cookie_js_config()
{
    $months = treffend_cookie_option_number('treffend_cookie-consent_months', 12);

    // Cookies found by the scan are removed too when their category is withdrawn
    $cleanup = array(
        'analytics' => array('_ga', '_gid', '_gat', '_hj', '_clck', '_clsk'),
        'marketing' => array('_gcl', '_fbp', '_fbc', '_ttp', '_uet', '_pin_unauth', 'li_fat_id'),
        'preferences' => array(),
    );

    foreach (Treffend_Cookies_Scripts::scanned_cookies() as $cookie) {
        if ($cookie['type'] === 'cookie' && isset($cleanup[$cookie['category']])) {
            $cleanup[$cookie['category']][] = rtrim($cookie['name'], '*');
        }
    }

    $config = array(
        // Raise the version to ask every visitor again
        'version' => treffend_cookie_option_number('treffend_cookie-consent_version', 1),
        'maxAge' => $months * (YEAR_IN_SECONDS / 12) * 1000,
        'logUrl' => Treffend_Cookies_Log::enabled() ? esc_url_raw(rest_url('treffend-cookies/v1/consent')) : '',
        // Cookie name prefixes removed when a category is withdrawn
        'cleanup' => array_map('array_values', array_map('array_unique', $cleanup)),
        // Script URLs that tags may add in the browser (GTM), blocked until consent
        'block' => Treffend_Cookies_Scripts::js_patterns(),
        // Cookie scan from the settings page: everything accepted, nothing stored
        'scan' => treffend_cookie_is_scan(),
    );

    return apply_filters('treffend_cookie_js_config', $config);
}
