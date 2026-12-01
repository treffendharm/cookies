<?php

/**
 * Class Treffend_Cookies_Admin
 *
 * Settings page (Instellingen > Cookies), built with WordPress components (React)
 * in the style of WordPress' own Connectors screen.
 * The fields are defined once here; the page renders them and saves via REST.
 * Values are stored as `options_{name}`, the same rows the old ACF page used.
 */
class Treffend_Cookies_Admin
{
    const SLUG = 'cookie-options';

    const CATEGORIES = array(
        'necessary' => 'Niet blokkeren',
        'analytics' => 'Analytics',
        'marketing' => 'Marketing',
        'preferences' => 'Voorkeuren',
    );

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'add_page']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue']);
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
        add_filter('admin_body_class', [__CLASS__, 'body_class']);
    }

    public static function add_page()
    {
        add_options_page('Cookies', 'Cookies', 'manage_options', self::SLUG, [__CLASS__, 'render_page']);
    }

    public static function render_page()
    {
        echo '<div id="treffend-cookies-settings" class="treffend-cookies-settings"></div>';
    }

    public static function body_class($classes)
    {
        $screen = get_current_screen();

        return $screen && $screen->id === 'settings_page_' . self::SLUG ? $classes . ' treffend-cookies-page' : $classes;
    }

    public static function enqueue($hook)
    {
        if ($hook !== 'settings_page_' . self::SLUG) {
            return;
        }

        $asset_file = TREFFENDCOOKIES_PLUGIN_DIR . '/dist/admin/index.asset.php';
        $asset = file_exists($asset_file) ? include $asset_file : array('dependencies' => array(), 'version' => TREFFENDCOOKIE_PLUGIN_VERSION);
        $url = plugin_dir_url(TREFFENDCOOKIES_PLUGIN_DIR . '/treffendCookies.php');

        wp_enqueue_script('treffend-cookies-settings', $url . 'dist/admin/index.js', $asset['dependencies'], $asset['version'], true);
        wp_enqueue_style('treffend-cookies-settings', $url . 'dist/admin/index.css', array('wp-components'), $asset['version']);

        wp_add_inline_script('treffend-cookies-settings', 'window.treffendCookiesSettings = ' . wp_json_encode(array(
            'sections' => self::sections(),
            'values' => self::values(),
            'categories' => self::CATEGORIES,
            'detected' => Treffend_Cookies_Scripts::detected(),
            'embedsFound' => Treffend_Cookies_Scripts::detected_embeds(),
            'scan' => get_option('treffend_cookie_scan', null),
            'canEditCode' => current_user_can('unfiltered_html'),
            'version' => TREFFENDCOOKIE_PLUGIN_VERSION,
        )) . ';', 'before');
    }

    /**
     * Tabs (sections) with cards.
     * A card has a title, description, icon, optional `toggle` (a field shown on the right
     * that also opens the card), `fields`, and/or `component` for a custom React part.
     * Field types: text, textarea, code, toggle, number, select, link, map.
     * `showIf` hides a field until that toggle is on; `inline` fields sit side by side.
     */
    public static function sections()
    {
        $categories = array(
            'marketing' => 'Marketing',
            'analytics' => 'Analytics',
            'preferences' => 'Voorkeuren',
        );

        $category_fields = array();
        foreach (array('analytics', 'marketing', 'preferences') as $category) {
            $category_fields[] = array('name' => 'category_' . $category . '_title', 'type' => 'text', 'label' => 'Naam', 'placeholder' => treffend_cookie_default($category . '_title'), 'inline' => true);
            $category_fields[] = array('name' => 'category_' . $category . '_description', 'type' => 'textarea', 'label' => 'Uitleg', 'placeholder' => treffend_cookie_default($category . '_description'));
        }

        $sections = array(
            array(
                'name' => 'overview',
                'title' => 'Overzicht',
                'cards' => array(
                    array(
                        'title' => 'Status',
                        'description' => 'Wat er nog moet gebeuren voor een site die netjes aan de cookieregels voldoet.',
                        'icon' => 'shield',
                        'static' => true,
                        'component' => 'status',
                        'fields' => array(),
                    ),
                ),
            ),
            array(
                'name' => 'banner',
                'title' => 'Banner',
                'cards' => array(
                    array(
                        'title' => 'Tekst en knoppen',
                        'description' => 'Wat bezoekers als eerste zien. Noem waarvoor je cookies gebruikt.',
                        'icon' => 'comment',
                        'fields' => array(
                            array('name' => 'banner_title', 'type' => 'text', 'label' => 'Titel', 'placeholder' => treffend_cookie_default('title')),
                            array('name' => 'banner_text', 'type' => 'textarea', 'label' => 'Tekst', 'placeholder' => treffend_cookie_default('text')),
                            array('name' => 'button_accept', 'type' => 'text', 'label' => 'Accepteren', 'placeholder' => treffend_cookie_default('accept'), 'inline' => true),
                            array('name' => 'button_decline', 'type' => 'text', 'label' => 'Weigeren', 'placeholder' => treffend_cookie_default('decline'), 'inline' => true),
                            array('name' => 'button_settings', 'type' => 'text', 'label' => 'Instellingen', 'placeholder' => treffend_cookie_default('settings'), 'inline' => true),
                        ),
                    ),
                    array(
                        'title' => 'Privacyverklaring en cookiebeleid',
                        'description' => 'Links onderaan de banner en in het instellingenvenster.',
                        'icon' => 'link',
                        'fields' => array(
                            array('name' => 'privacy_link', 'type' => 'link', 'label' => 'Privacyverklaring', 'placeholder' => treffend_cookie_default('privacy_label')),
                            array('name' => 'cookie_policy_link', 'type' => 'link', 'label' => 'Cookiebeleid', 'placeholder' => treffend_cookie_default('cookie_policy_label')),
                        ),
                    ),
                    array(
                        'title' => 'Instellingenvenster',
                        'description' => 'Het venster waarin bezoekers per categorie kiezen.',
                        'icon' => 'settings',
                        'fields' => array(
                            array('name' => 'modal_title', 'type' => 'text', 'label' => 'Titel', 'placeholder' => treffend_cookie_default('modal_title')),
                            array('name' => 'modal_description', 'type' => 'textarea', 'label' => 'Uitleg', 'placeholder' => treffend_cookie_default('modal_description')),
                            array('name' => 'button_reject_all', 'type' => 'text', 'label' => 'Alles weigeren', 'placeholder' => treffend_cookie_default('reject_all'), 'inline' => true),
                            array('name' => 'button_accept_all', 'type' => 'text', 'label' => 'Alles accepteren', 'placeholder' => treffend_cookie_default('accept_all'), 'inline' => true),
                            array('name' => 'button_save', 'type' => 'text', 'label' => 'Opslaan', 'placeholder' => treffend_cookie_default('save'), 'inline' => true),
                        ),
                    ),
                    array(
                        'title' => 'Categorieën',
                        'description' => 'Namen en uitleg die bezoekers zien. Noodzakelijk staat altijd aan.',
                        'icon' => 'category',
                        'fields' => $category_fields,
                    ),
                    array(
                        'title' => 'Positie',
                        'description' => 'Waar de banner op de pagina staat.',
                        'icon' => 'layout',
                        'fields' => array(
                            array('name' => 'banner_style', 'type' => 'select', 'label' => 'Positie', 'default' => 'banner-right_bottom', 'options' => array(
                                'banner-right_bottom' => 'Rechtsonder',
                                'banner-left_bottom' => 'Linksonder',
                                'bar-bottom' => 'Balk onderaan, volle breedte',
                            )),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'scripts',
                'title' => 'Scripts en cookies',
                'cards' => array(
                    array(
                        'title' => 'Je code',
                        'description' => 'Plak hier al je scripts, zoals Google Tag Manager, Meta Pixel of Hotjar. Bekende trackers houdt de plugin vanzelf tegen tot er toestemming is.',
                        'icon' => 'code',
                        'open' => true,
                        'fields' => array(
                            array('name' => 'code_head', 'type' => 'code', 'label' => 'In de <head>'),
                            array('name' => 'code_top_body', 'type' => 'code', 'label' => 'Begin van de <body>'),
                            array('name' => 'code_bottom_body', 'type' => 'code', 'label' => 'Einde van de <body>'),
                        ),
                    ),
                    array(
                        'title' => 'Trackers automatisch tegenhouden',
                        'description' => 'Herkent scripts op de hele site, ook van het thema en andere plugins.',
                        'icon' => 'shield',
                        'toggle' => array('name' => 'scripts_block', 'type' => 'toggle', 'label' => 'Trackers automatisch tegenhouden', 'default' => '1'),
                        'component' => 'detected',
                        'fields' => array(
                            array('name' => 'google_strict', 'type' => 'toggle', 'label' => 'Google-tags ook tegenhouden', 'help' => 'Standaard lopen Google Analytics en Ads via Consent Mode: ze laden wel, maar zonder cookies tot er toestemming is. Zet dit aan om ze helemaal pas na toestemming te laden.'),
                            array('name' => 'script_categories', 'type' => 'map', 'options' => self::CATEGORIES),
                        ),
                    ),
                    array(
                        'title' => 'Cookie-scan',
                        'description' => 'Laadt een paar pagina\'s alsof alles is geaccepteerd en zoekt uit welke cookies er worden geplaatst.',
                        'icon' => 'search',
                        'component' => 'scan',
                        'open' => true,
                        'fields' => array(
                            array('name' => 'cookie_categories', 'type' => 'map', 'options' => array_slice(self::CATEGORIES, 1, null, true) + array('necessary' => 'Noodzakelijk')),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'embeds',
                'title' => 'Embeds',
                'cards' => array(
                    array(
                        'title' => 'Video\'s en kaarten blokkeren',
                        'description' => 'YouTube, Vimeo en Google Maps laden pas na toestemming. Tot die tijd staat er een melding met een knop.',
                        'icon' => 'video',
                        'toggle' => array('name' => 'embeds_block', 'type' => 'toggle', 'label' => 'Video\'s en kaarten blokkeren'),
                        'fields' => array(
                            array('name' => 'embeds_category_youtube', 'type' => 'select', 'label' => 'YouTube', 'default' => 'marketing', 'options' => $categories, 'inline' => true),
                            array('name' => 'embeds_category_vimeo', 'type' => 'select', 'label' => 'Vimeo', 'default' => 'marketing', 'options' => $categories, 'inline' => true),
                            array('name' => 'embeds_category_maps', 'type' => 'select', 'label' => 'Google Maps', 'default' => 'marketing', 'options' => $categories, 'inline' => true),
                            array('name' => 'embeds_text', 'type' => 'textarea', 'label' => 'Tekst in de melding', 'placeholder' => treffend_cookie_default('embed_text'), 'help' => '{dienst} en {categorie} worden automatisch ingevuld.'),
                            array('name' => 'embeds_button', 'type' => 'text', 'label' => 'Knop', 'placeholder' => treffend_cookie_default('embed_button')),
                        ),
                    ),
                    array(
                        'title' => 'YouTube zonder cookies',
                        'description' => 'Laadt YouTube via youtube-nocookie.com. Minder cookies, maar niet nul.',
                        'icon' => 'video',
                        'toggle' => array('name' => 'embeds_youtube_nocookie', 'type' => 'toggle', 'label' => 'YouTube zonder cookies'),
                        'fields' => array(),
                    ),
                ),
            ),
            array(
                'name' => 'consent',
                'title' => 'Toestemming',
                'cards' => array(
                    array(
                        'title' => 'Geldigheid',
                        'description' => 'Hoe lang een keuze geldt voordat de banner opnieuw vraagt.',
                        'icon' => 'calendar',
                        'fields' => array(
                            array('name' => 'consent_months', 'type' => 'number', 'label' => 'Geldig (maanden)', 'placeholder' => '12', 'inline' => true),
                            array('name' => 'consent_version', 'type' => 'number', 'label' => 'Consentversie', 'placeholder' => '1', 'inline' => true, 'help' => 'Verhoog dit als je nieuwe tools toevoegt: iedereen kiest dan opnieuw.'),
                        ),
                    ),
                    array(
                        'title' => 'Bewijs van toestemming',
                        'description' => 'Slaat per keuze een gehasht ID, de keuze en het tijdstip op. Geen IP-adres.',
                        'icon' => 'lock',
                        'toggle' => array('name' => 'log', 'type' => 'toggle', 'label' => 'Toestemming loggen', 'default' => '1'),
                        'component' => 'log',
                        'fields' => array(
                            array('name' => 'log_months', 'type' => 'number', 'label' => 'Bewaren (maanden)', 'placeholder' => '24'),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'advanced',
                'title' => 'Geavanceerd',
                'cards' => array(
                    array(
                        'title' => 'Code per categorie',
                        'description' => 'Alleen nodig voor scripts die de plugin niet herkent. Laadt pas na toestemming voor die categorie.',
                        'icon' => 'code',
                        'fields' => array(
                            array('name' => 'code_analytics', 'type' => 'code', 'label' => 'Analytics'),
                            array('name' => 'code_marketing', 'type' => 'code', 'label' => 'Marketing'),
                            array('name' => 'code_preferences', 'type' => 'code', 'label' => 'Voorkeuren'),
                        ),
                    ),
                    array(
                        'title' => 'Knopstijl',
                        'description' => 'Leeg = de themaknop .btn. Alleen invullen als het thema een andere knop heeft.',
                        'icon' => 'brush',
                        'fields' => array(
                            array('name' => 'button_class_primary', 'type' => 'text', 'label' => 'Primaire knop', 'placeholder' => 'btn', 'inline' => true),
                            array('name' => 'button_class_secondary', 'type' => 'text', 'label' => 'Secundaire knop', 'placeholder' => 'btn', 'inline' => true),
                        ),
                    ),
                    array(
                        'title' => 'Banner altijd tonen',
                        'description' => 'Handig bij het stylen. Zet uit op een live site.',
                        'icon' => 'tool',
                        'toggle' => array('name' => 'dev_mode', 'type' => 'toggle', 'label' => 'Banner altijd tonen'),
                        'fields' => array(),
                    ),
                ),
            ),
        );

        return apply_filters('treffend_cookie_settings_sections', $sections);
    }

    /**
     * All fields by name, toggles included.
     */
    public static function fields()
    {
        $fields = array();

        foreach (self::sections() as $section) {
            foreach ($section['cards'] as $card) {
                $card_fields = $card['fields'];
                if (!empty($card['toggle'])) {
                    $card_fields[] = $card['toggle'];
                }
                foreach ($card_fields as $field) {
                    $fields[$field['name']] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * Saved values. Never-saved fields get their default ('' when none).
     */
    public static function values()
    {
        $values = array();

        foreach (self::fields() as $name => $field) {
            $default = isset($field['default']) ? $field['default'] : '';
            $value = treffend_cookie_field('treffend_cookie-' . $name, $default);

            if ($field['type'] === 'link') {
                $value = is_array($value) ? $value : array('url' => is_string($value) ? $value : '');
                $value = wp_parse_args($value, array('url' => '', 'title' => ''));
            } elseif ($field['type'] === 'map') {
                // An object in JSON, also when empty
                $value = (object) (is_array($value) ? $value : array());
            } elseif ($field['type'] === 'toggle') {
                $value = (bool) $value;
            } else {
                $value = is_scalar($value) ? (string) $value : '';
            }

            $values[$name] = $value;
        }

        return $values;
    }

    public static function register_routes()
    {
        $admin_only = function () {
            return current_user_can('manage_options');
        };

        register_rest_route('treffend-cookies/v1', '/settings', array(
            'methods' => 'POST',
            'callback' => [__CLASS__, 'save'],
            'permission_callback' => $admin_only,
        ));

        register_rest_route('treffend-cookies/v1', '/scan', array(
            array(
                'methods' => 'GET',
                'callback' => [__CLASS__, 'scan_urls'],
                'permission_callback' => $admin_only,
            ),
            array(
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_scan'],
                'permission_callback' => $admin_only,
            ),
        ));
    }

    public static function save($request)
    {
        $input = $request->get_json_params();
        $input = is_array($input) ? $input : array();

        foreach (self::fields() as $name => $field) {
            if (!array_key_exists($name, $input)) {
                continue;
            }

            $value = self::sanitize($field, $input[$name]);

            // Code needs unfiltered_html, like the theme and plugin editors
            if ($value === null) {
                continue;
            }

            update_option('options_treffend_cookie-' . $name, $value, true);
        }

        return rest_ensure_response(array('values' => self::values()));
    }

    /**
     * Clean one value by field type. Null means: don't save.
     */
    public static function sanitize($field, $value)
    {
        switch ($field['type']) {
            case 'toggle':
                return $value ? '1' : '0';
            case 'number':
                $number = absint($value);
                return $number > 0 ? (string) $number : '';
            case 'select':
                return isset($field['options'][$value]) ? $value : (isset($field['default']) ? $field['default'] : '');
            case 'map':
                $clean = array();
                foreach ((array) $value as $key => $category) {
                    if (isset($field['options'][$category])) {
                        $clean[sanitize_text_field($key)] = $category;
                    }
                }
                return $clean;
            case 'link':
                $value = is_array($value) ? $value : array();
                return array(
                    'url' => isset($value['url']) ? esc_url_raw(trim($value['url'])) : '',
                    'title' => isset($value['title']) ? sanitize_text_field($value['title']) : '',
                    'target' => '_blank',
                );
            case 'code':
                return current_user_can('unfiltered_html') ? (string) $value : null;
            case 'textarea':
                return wp_kses_post((string) $value);
            default:
                return sanitize_text_field((string) $value);
        }
    }

    /**
     * Pages for the cookie scan: home plus recent pages and posts,
     * with a nonce that makes the page load as "everything accepted".
     */
    public static function scan_urls()
    {
        $urls = array(home_url('/'));
        $posts = get_posts(array(
            'post_type' => array('page', 'post', 'product'),
            'post_status' => 'publish',
            'numberposts' => 7,
            'orderby' => 'modified',
            'fields' => 'ids',
        ));

        foreach ($posts as $post_id) {
            $urls[] = get_permalink($post_id);
        }

        $nonce = wp_create_nonce('treffend_cookie_scan');

        return rest_ensure_response(array_map(function ($url) use ($nonce) {
            return add_query_arg('treffend_cookie_scan', $nonce, $url);
        }, array_values(array_unique($urls))));
    }

    /**
     * Classify what the scan found and store it.
     */
    public static function save_scan($request)
    {
        $items = array();
        $found = array(
            'cookie' => (array) $request['cookies'],
            'storage' => (array) $request['storage'],
        );

        foreach ($found as $type => $names) {
            foreach (array_unique(array_map('sanitize_text_field', $names)) as $name) {
                if ($name === '' || preg_match('/^(wordpress_logged_in_|wordpress_sec_|wp-settings-|wordpress_[a-f0-9]{32}$)/', $name)) {
                    continue; // Only for logged-in users
                }

                $info = Treffend_Cookies_Scripts::cookie_info($name);
                $items[] = array(
                    'name' => $name,
                    'type' => $type,
                    'known' => (bool) $info,
                    'category' => $info ? $info['category'] : 'marketing',
                    'provider' => $info ? $info['provider'] : '',
                    'purpose' => $info ? $info['purpose'] : '',
                    'duration' => $info ? $info['duration'] : '',
                );
            }
        }

        usort($items, function ($a, $b) {
            return array($a['known'], $a['name']) <=> array($b['known'], $b['name']);
        });

        $scan = array(
            'time' => time(),
            'date' => wp_date('j F Y, H:i'),
            'pages' => absint($request['pages']),
            'consentDefaults' => absint($request['consentDefaults']),
            'items' => $items,
        );

        update_option('treffend_cookie_scan', $scan, false);

        return rest_ensure_response(array(
            'scan' => $scan,
            'detected' => Treffend_Cookies_Scripts::detected(),
        ));
    }
}
