<?php

/**
 * Class Treffend_Cookies_Admin
 *
 * Settings page (Instellingen > Cookies), built with WordPress components (React).
 * The fields are defined once here; the page renders them and saves via REST.
 * Values are stored as `options_{name}`, the same rows the old ACF page used.
 */
class Treffend_Cookies_Admin
{
    const SLUG = 'cookie-options';

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'add_page']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue']);
        add_action('rest_api_init', [__CLASS__, 'register_route']);
    }

    public static function add_page()
    {
        add_options_page('Cookies', 'Cookies', 'manage_options', self::SLUG, [__CLASS__, 'render_page']);
    }

    public static function render_page()
    {
        echo '<div id="treffend-cookies-settings" class="treffend-cookies-settings"></div>';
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
            'canEditCode' => current_user_can('unfiltered_html'),
            'logUrl' => admin_url('options-general.php?page=cookie-log'),
            'version' => TREFFENDCOOKIE_PLUGIN_VERSION,
        )) . ';', 'before');
    }

    /**
     * The settings page: tabs (sections) with cards of fields.
     * Field types: text, textarea, code, toggle, number, select, link.
     * `showIf` hides a field until that toggle is on.
     */
    public static function sections()
    {
        $categories = array(
            'marketing' => 'Marketing',
            'analytics' => 'Analytics',
            'preferences' => 'Voorkeuren',
        );

        $sections = array(
            array(
                'name' => 'banner',
                'title' => 'Banner',
                'cards' => array(
                    array(
                        'title' => 'Tekst',
                        'description' => 'Wat bezoekers als eerste zien. Noem waarvoor je cookies gebruikt en dat weigeren kan.',
                        'fields' => array(
                            array('name' => 'banner_title', 'type' => 'text', 'label' => 'Titel', 'placeholder' => treffend_cookie_default('title')),
                            array('name' => 'banner_text', 'type' => 'textarea', 'label' => 'Tekst', 'placeholder' => treffend_cookie_default('text')),
                        ),
                    ),
                    array(
                        'title' => 'Knoppen',
                        'description' => 'Accepteren en weigeren staan naast elkaar en zien er hetzelfde uit, zoals de AP vraagt.',
                        'fields' => array(
                            array('name' => 'button_accept', 'type' => 'text', 'label' => 'Accepteren', 'placeholder' => treffend_cookie_default('accept'), 'help' => 'Liever geen “OK”: dan is niet duidelijk waarvoor iemand toestemming geeft.'),
                            array('name' => 'button_decline', 'type' => 'text', 'label' => 'Weigeren', 'placeholder' => treffend_cookie_default('decline')),
                            array('name' => 'button_settings', 'type' => 'text', 'label' => 'Instellingen', 'placeholder' => treffend_cookie_default('settings')),
                        ),
                    ),
                    array(
                        'title' => 'Links',
                        'description' => 'Komen onderaan de banner en in het instellingenvenster.',
                        'fields' => array(
                            array('name' => 'privacy_link', 'type' => 'link', 'label' => 'Privacyverklaring', 'placeholder' => treffend_cookie_default('privacy_label'), 'required' => true),
                            array('name' => 'cookie_policy_link', 'type' => 'link', 'label' => 'Cookiebeleid', 'placeholder' => treffend_cookie_default('cookie_policy_label')),
                        ),
                    ),
                    array(
                        'title' => 'Weergave',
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
                'name' => 'modal',
                'title' => 'Instellingenvenster',
                'cards' => array(
                    array(
                        'title' => 'Tekst',
                        'description' => 'Het venster waarin bezoekers per categorie kiezen. Opent via de banner of een link naar #cookie-settings.',
                        'fields' => array(
                            array('name' => 'modal_title', 'type' => 'text', 'label' => 'Titel', 'placeholder' => treffend_cookie_default('modal_title')),
                            array('name' => 'modal_description', 'type' => 'textarea', 'label' => 'Uitleg', 'placeholder' => treffend_cookie_default('modal_description')),
                        ),
                    ),
                    array(
                        'title' => 'Knoppen',
                        'fields' => array(
                            array('name' => 'button_save', 'type' => 'text', 'label' => 'Opslaan', 'placeholder' => treffend_cookie_default('save')),
                            array('name' => 'button_accept_all', 'type' => 'text', 'label' => 'Alles accepteren', 'placeholder' => treffend_cookie_default('accept_all')),
                            array('name' => 'button_reject_all', 'type' => 'text', 'label' => 'Alles weigeren', 'placeholder' => treffend_cookie_default('reject_all')),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'categories',
                'title' => 'Categorieën',
                'intro' => 'Noodzakelijke cookies staan altijd aan. Bezoekers kiezen zelf voor de categorieën hieronder; alles staat standaard uit. Code die je hier invult laadt pas na toestemming voor die categorie.',
                'cards' => array(),
            ),
            array(
                'name' => 'embeds',
                'title' => 'Embeds',
                'cards' => array(
                    array(
                        'title' => 'Embeds blokkeren',
                        'description' => 'YouTube, Vimeo en Google Maps plaatsen cookies zodra ze laden. Met deze optie staat er eerst een melding met een knop om te accepteren en te laden.',
                        'fields' => array(
                            array('name' => 'embeds_block', 'type' => 'toggle', 'label' => 'Embeds pas laden na toestemming'),
                            array('name' => 'embeds_category_youtube', 'type' => 'select', 'label' => 'YouTube', 'default' => 'marketing', 'options' => $categories, 'showIf' => 'embeds_block', 'inline' => true),
                            array('name' => 'embeds_category_vimeo', 'type' => 'select', 'label' => 'Vimeo', 'default' => 'marketing', 'options' => $categories, 'showIf' => 'embeds_block', 'inline' => true),
                            array('name' => 'embeds_category_maps', 'type' => 'select', 'label' => 'Google Maps', 'default' => 'marketing', 'options' => $categories, 'showIf' => 'embeds_block', 'inline' => true),
                            array('name' => 'embeds_text', 'type' => 'textarea', 'label' => 'Tekst in de melding', 'placeholder' => treffend_cookie_default('embed_text'), 'help' => '{dienst} en {categorie} worden automatisch ingevuld.', 'showIf' => 'embeds_block'),
                            array('name' => 'embeds_button', 'type' => 'text', 'label' => 'Knop', 'placeholder' => treffend_cookie_default('embed_button'), 'showIf' => 'embeds_block'),
                        ),
                    ),
                    array(
                        'title' => 'YouTube',
                        'fields' => array(
                            array('name' => 'embeds_youtube_nocookie', 'type' => 'toggle', 'label' => 'Via youtube-nocookie.com', 'help' => 'Minder cookies, maar YouTube slaat nog steeds gegevens op. Werkt ook als blokkeren uit staat.'),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'consent',
                'title' => 'Toestemming & log',
                'cards' => array(
                    array(
                        'title' => 'Geldigheid',
                        'description' => 'Hoe lang een keuze geldt voordat de banner opnieuw vraagt.',
                        'fields' => array(
                            array('name' => 'consent_months', 'type' => 'number', 'label' => 'Geldig (maanden)', 'placeholder' => '12', 'inline' => true),
                            array('name' => 'consent_version', 'type' => 'number', 'label' => 'Consentversie', 'placeholder' => '1', 'inline' => true, 'help' => 'Verhoog dit als je nieuwe tools toevoegt: iedereen kiest dan opnieuw.'),
                        ),
                    ),
                    array(
                        'title' => 'Bewijs van toestemming',
                        'description' => 'De AVG vraagt dat je kunt aantonen dat iemand toestemming gaf. Per keuze wordt een gehasht ID, de keuze, de versie en het tijdstip opgeslagen. Geen IP-adres.',
                        'link' => array('label' => 'Bekijk het log', 'url' => 'logUrl'),
                        'fields' => array(
                            array('name' => 'log', 'type' => 'toggle', 'label' => 'Toestemming loggen', 'default' => '1'),
                            array('name' => 'log_months', 'type' => 'number', 'label' => 'Bewaren (maanden)', 'placeholder' => '24', 'showIf' => 'log', 'inline' => true),
                        ),
                    ),
                ),
            ),
            array(
                'name' => 'advanced',
                'title' => 'Geavanceerd',
                'cards' => array(
                    array(
                        'title' => 'Code op elke pagina',
                        'description' => 'Deze code laadt altijd, ook zonder toestemming. Alleen voor Google Tag Manager of Google-tags: die volgen Consent Mode. Andere trackers horen bij Categorieën.',
                        'fields' => array(
                            array('name' => 'code_head', 'type' => 'code', 'label' => 'In de <head>'),
                            array('name' => 'code_top_body', 'type' => 'code', 'label' => 'Begin van de <body>'),
                            array('name' => 'code_bottom_body', 'type' => 'code', 'label' => 'Einde van de <body>'),
                        ),
                    ),
                    array(
                        'title' => 'Knopstijl',
                        'description' => 'Laat leeg om de themaknop .btn te gebruiken. Vul alleen iets in als het thema een andere knop heeft, bijvoorbeeld “btn btn-white”.',
                        'fields' => array(
                            array('name' => 'button_class_primary', 'type' => 'text', 'label' => 'Class primaire knop', 'placeholder' => 'btn', 'inline' => true),
                            array('name' => 'button_class_secondary', 'type' => 'text', 'label' => 'Class secundaire knop', 'placeholder' => 'btn', 'inline' => true),
                        ),
                    ),
                    array(
                        'title' => 'Ontwikkeling',
                        'fields' => array(
                            array('name' => 'dev_mode', 'type' => 'toggle', 'label' => 'Banner altijd tonen', 'help' => 'Handig bij het stylen. Zet uit op een live site.'),
                        ),
                    ),
                ),
            ),
        );

        foreach (array('analytics', 'marketing', 'preferences') as $category) {
            $sections[2]['cards'][] = array(
                'title' => treffend_cookie_category_title($category),
                'fields' => array(
                    array('name' => 'category_' . $category . '_title', 'type' => 'text', 'label' => 'Naam', 'placeholder' => treffend_cookie_default($category . '_title')),
                    array('name' => 'category_' . $category . '_description', 'type' => 'textarea', 'label' => 'Uitleg voor bezoekers', 'placeholder' => treffend_cookie_default($category . '_description')),
                    array('name' => 'code_' . $category, 'type' => 'code', 'label' => 'Code na toestemming', 'help' => $category === 'marketing' ? 'Bijvoorbeeld Meta Pixel, LinkedIn Insight of TikTok.' : ($category === 'analytics' ? 'Bijvoorbeeld Hotjar of Clarity. Google-tags hier = pas laden na toestemming (strenger dan Consent Mode).' : '')),
                ),
            );
        }

        return apply_filters('treffend_cookie_settings_sections', $sections);
    }

    /**
     * All fields by name.
     */
    public static function fields()
    {
        $fields = array();

        foreach (self::sections() as $section) {
            foreach ($section['cards'] as $card) {
                foreach ($card['fields'] as $field) {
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
            } elseif ($field['type'] === 'toggle') {
                $value = (bool) $value;
            } else {
                $value = is_scalar($value) ? (string) $value : '';
            }

            $values[$name] = $value;
        }

        return $values;
    }

    public static function register_route()
    {
        register_rest_route('treffend-cookies/v1', '/settings', array(
            'methods' => 'POST',
            'callback' => [__CLASS__, 'save'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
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
}
