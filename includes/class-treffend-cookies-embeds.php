<?php

/**
 * Class Treffend_Cookies_Embeds
 *
 * Optional: blocks YouTube, Vimeo and Google Maps iframes until the visitor
 * accepts the cookie category of that service. The iframe stays in place with
 * `data-cookie-src` instead of `src`; a placeholder with a button sits before it.
 * The JS loads it once consent is there.
 */
class Treffend_Cookies_Embeds
{
    public static function init()
    {
        add_action('template_redirect', [__CLASS__, 'start_buffer']);
    }

    /**
     * Services that can be blocked. Add your own with the filter.
     * pattern: regex on the iframe src.
     */
    public static function services()
    {
        $services = array(
            'youtube' => array(
                'label' => 'YouTube',
                'pattern' => '#^(https?:)?//(www\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)/#i',
            ),
            'vimeo' => array(
                'label' => 'Vimeo',
                'pattern' => '#^(https?:)?//player\.vimeo\.com/#i',
            ),
            'maps' => array(
                'label' => 'Google Maps',
                'pattern' => '#^(https?:)?//(www\.|maps\.)?google\.[a-z.]+/maps#i',
            ),
        );

        return apply_filters('treffend_cookie_embed_services', $services);
    }

    /**
     * Settings, read once per request.
     */
    public static function settings()
    {
        static $settings = null;

        if ($settings !== null) {
            return $settings;
        }

        $settings = array(
            'block' => (bool) get_field('treffend_cookie-embeds_block', 'option'),
            'nocookie' => (bool) get_field('treffend_cookie-embeds_youtube_nocookie', 'option'),
            'text' => treffend_cookie_option_text('treffend_cookie-embeds_text', 'embed_text'),
            'button' => treffend_cookie_option_text('treffend_cookie-embeds_button', 'embed_button'),
            'button_class' => treffend_cookie_button_classes('treffend_cookie-button_class_primary', 'btn'),
        );

        return $settings;
    }

    public static function start_buffer()
    {
        if (!function_exists('get_field') || is_admin() || is_feed() || is_embed() || wp_doing_ajax() || is_customize_preview()) {
            return;
        }

        $settings = self::settings();

        if ($settings['block'] || $settings['nocookie']) {
            ob_start([__CLASS__, 'filter_html']);
        }
    }

    public static function filter_html($html)
    {
        if (stripos($html, '<iframe') === false) {
            return $html;
        }

        return preg_replace_callback('/<iframe\b[^>]*>/i', [__CLASS__, 'filter_iframe'], $html);
    }

    /**
     * Rewrite one opening <iframe> tag.
     */
    public static function filter_iframe($match)
    {
        $tag = $match[0];

        if (strpos($tag, 'data-cookie-src') !== false || strpos($tag, 'data-cookie-allow') !== false) {
            return $tag;
        }

        if (!preg_match('/\ssrc=(["\'])(.*?)\1/i', $tag, $src)) {
            return $tag;
        }

        $url = html_entity_decode($src[2]);
        $service = self::find_service($url);

        if (!$service) {
            return $tag;
        }

        $settings = self::settings();

        if ($service === 'youtube' && $settings['nocookie']) {
            $tag = preg_replace('#//(www\.)?youtube\.com/embed/#i', '//www.youtube-nocookie.com/embed/', $tag);
        }

        if (!$settings['block']) {
            return $tag;
        }

        $category = self::service_category($service);
        $tag = preg_replace('/\ssrc=/i', ' data-cookie-src=', $tag, 1);
        $tag = preg_replace('/^<iframe/i', '<iframe hidden data-cookie-category="' . esc_attr($category) . '"', $tag);

        return self::placeholder($service, $category, $tag) . $tag;
    }

    public static function find_service($url)
    {
        foreach (self::services() as $key => $service) {
            if (preg_match($service['pattern'], $url)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Cookie category of a service: marketing, analytics or preferences.
     */
    public static function service_category($service)
    {
        $category = get_field('treffend_cookie-embeds_category_' . $service, 'option');

        return in_array($category, array('marketing', 'analytics', 'preferences'), true) ? $category : 'marketing';
    }

    /**
     * Placeholder before the blocked iframe. Takes the iframe's size.
     */
    public static function placeholder($service, $category, $tag)
    {
        $settings = self::settings();
        $services = self::services();
        $label = $services[$service]['label'];

        $width = preg_match('/\swidth=["\']?(\d+)["\'\s>]/i', $tag, $w) ? (int) $w[1] : 0;
        $height = preg_match('/\sheight=["\']?(\d+)["\'\s>]/i', $tag, $h) ? (int) $h[1] : 0;
        $style = $width && $height ? sprintf('--cookie-embed-ratio: %d / %d; --cookie-embed-width: %dpx', $width, $height, $width) : '';

        $text = strtr($settings['text'], array(
            '{dienst}' => $label,
            '{categorie}' => treffend_cookie_category_title($category),
        ));

        // No ob_start() here: this runs inside an output buffer callback
        return sprintf(
            '<div class="cookie-embed" data-cookie-category="%s" style="%s"><p class="text">%s</p><button type="button" class="%s">%s</button></div>',
            esc_attr($category),
            esc_attr($style),
            esc_html($text),
            esc_attr(trim($settings['button_class'] . ' cookie-embed-button')),
            esc_html($settings['button'])
        );
    }
}
