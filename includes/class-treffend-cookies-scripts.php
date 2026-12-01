<?php

/**
 * Class Treffend_Cookies_Scripts
 *
 * Recognises known trackers (Meta Pixel, Hotjar, TikTok ...) anywhere on the page:
 * the code field, the theme or other plugins. Their <script> gets
 * type="text/plain" + data-cookie-category, so the browser doesn't run it; the
 * plugin JS runs it after consent for that category.
 *
 * Google tags follow Consent Mode and are only blocked in strict mode.
 * Found scripts and external script domains are remembered for the settings page.
 */
class Treffend_Cookies_Scripts
{
    const DETECTED = 'treffend_cookie_detected';

    private static $found = array();
    private static $domains = array();
    private static $embeds = array();

    /**
     * Remember something found on this page (used by the embeds filter).
     */
    public static function note($type, $key)
    {
        if ($type === 'embeds') {
            self::$embeds[$key] = true;
        }
    }

    public static function init()
    {
        add_action('template_redirect', [__CLASS__, 'start_buffer']);
        add_shortcode('treffend_cookie_tabel', [__CLASS__, 'cookie_table']);
        add_shortcode('treffend_cookie_table', [__CLASS__, 'cookie_table']);
    }

    /**
     * Known scripts and cookies (includes/known.php)
     */
    public static function known()
    {
        static $known = null;

        if ($known === null) {
            $known = apply_filters('treffend_cookie_known', include TREFFENDCOOKIES_PLUGIN_DIR . '/includes/known.php');
        }

        return $known;
    }

    public static function enabled()
    {
        return (bool) treffend_cookie_field('treffend_cookie-scripts_block', '1');
    }

    /**
     * One output buffer for the whole page: scripts and embeds.
     */
    public static function start_buffer()
    {
        if (is_admin() || is_feed() || is_embed() || wp_doing_ajax() || is_customize_preview()) {
            return;
        }

        ob_start([__CLASS__, 'filter_html']);
    }

    public static function filter_html($html)
    {
        if (self::enabled() && stripos($html, '<script') !== false) {
            $html = preg_replace_callback('#<script\b([^>]*)>(.*?)</script>#is', [__CLASS__, 'filter_script'], $html);
            $html = preg_replace_callback('#<img\b[^>]*>#i', [__CLASS__, 'filter_pixel'], $html);
        }

        $html = Treffend_Cookies_Embeds::filter_html($html);

        self::save_detected();

        return $html;
    }

    /**
     * Category a known script or external domain is blocked under.
     * 'necessary' means: don't block.
     */
    public static function category_for($key, $default)
    {
        $overrides = treffend_cookie_field('treffend_cookie-script_categories', array());

        if (is_array($overrides) && isset($overrides[$key])) {
            return $overrides[$key];
        }

        return $default;
    }

    /**
     * Known script id for a src and/or inline code, or null.
     */
    public static function match($src, $code = '')
    {
        foreach (self::known()['scripts'] as $id => $script) {
            if ($src !== '' && preg_match($script['src'], $src)) {
                return $id;
            }
            if ($code !== '' && !empty($script['inline']) && preg_match($script['inline'], $code)) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Category to block a known script under, or null to leave it alone.
     */
    public static function block_category($id)
    {
        $script = self::known()['scripts'][$id];

        // Google Tag Manager runs Consent Mode itself: never block the container
        if (!empty($script['never'])) {
            $category = self::category_for($id, 'necessary');
            return $category === 'necessary' ? null : $category;
        }

        $strict = (bool) treffend_cookie_field('treffend_cookie-google_strict', '0');
        $default = !empty($script['consentMode']) && !$strict ? 'necessary' : $script['category'];
        $category = self::category_for($id, $default);

        return $category === 'necessary' ? null : $category;
    }

    public static function filter_script($match)
    {
        list($tag, $attributes, $code) = $match;

        if (preg_match('/\stype=(["\']?)([^"\'\s>]+)\1/i', $attributes, $type) && !in_array(strtolower($type[2]), array('text/javascript', 'application/javascript', 'module'), true)) {
            return $tag;
        }

        if (strpos($attributes, 'data-cookie-') !== false || strpos($attributes, 'treffend_cookies') !== false || strpos($code, 'window.treffendCookies') !== false) {
            return $tag;
        }

        $src = preg_match('/\ssrc=(["\'])(.*?)\1/i', $attributes, $s) ? html_entity_decode($s[2]) : '';
        $id = self::match($src, $code);

        if ($id) {
            self::$found[$id] = true;
            $category = self::block_category($id);
        } else {
            $host = $src !== '' ? wp_parse_url($src, PHP_URL_HOST) : '';
            if (!$host || $host === wp_parse_url(home_url(), PHP_URL_HOST)) {
                return $tag;
            }
            self::$domains[$host] = true;
            $category = self::category_for('domain:' . $host, 'necessary');
            $category = $category === 'necessary' ? null : $category;
        }

        if (!$category) {
            return $tag;
        }

        // Keep the original type so the JS can restore it (e.g. module)
        $new = isset($type[0]) ? str_replace($type[0], ' data-cookie-type="' . esc_attr($type[2]) . '"', $attributes) : $attributes;

        return '<script type="text/plain" data-cookie-category="' . esc_attr($category) . '"' . $new . '>' . $code . '</script>';
    }

    /**
     * Tracking pixels (<img src="https://www.facebook.com/tr?...">), mostly inside <noscript>
     */
    public static function filter_pixel($match)
    {
        $tag = $match[0];

        if (strpos($tag, 'data-cookie-') !== false || !preg_match('/\ssrc=(["\'])(.*?)\1/i', $tag, $src)) {
            return $tag;
        }

        $id = self::match(html_entity_decode($src[2]));
        $category = $id ? self::block_category($id) : null;

        if (!$category) {
            return $tag;
        }

        self::$found[$id] = true;

        return preg_replace('/\ssrc=/i', ' data-cookie-category="' . esc_attr($category) . '" data-cookie-src=', $tag, 1);
    }

    /**
     * Remember found scripts and domains. Writes only when something is new or a day old.
     */
    public static function save_detected()
    {
        if (!self::$found && !self::$domains && !self::$embeds) {
            return;
        }

        $detected = get_option(self::DETECTED, array());
        $detected = wp_parse_args(is_array($detected) ? $detected : array(), array('scripts' => array(), 'domains' => array(), 'embeds' => array()));
        $now = time();
        $changed = false;

        foreach (array('scripts' => self::$found, 'domains' => self::$domains, 'embeds' => self::$embeds) as $type => $items) {
            foreach (array_keys($items) as $key) {
                if (!isset($detected[$type][$key]) || $detected[$type][$key] < $now - DAY_IN_SECONDS) {
                    $detected[$type][$key] = $now;
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $detected['domains'] = array_slice($detected['domains'], -40, null, true);
            update_option(self::DETECTED, $detected, false);
        }

        self::$found = self::$domains = self::$embeds = array();
    }

    /**
     * Patterns for scripts that tags (e.g. from Google Tag Manager) add in the browser.
     * The head script checks every new <script src> against these.
     */
    public static function js_patterns()
    {
        if (!self::enabled()) {
            return array();
        }

        $patterns = array();

        foreach (self::known()['scripts'] as $id => $script) {
            $category = self::block_category($id);
            if ($category) {
                // PHP '#...#i' to a JS RegExp source
                $patterns[] = array(substr($script['src'], 1, -2), $category);
            }
        }

        $overrides = treffend_cookie_field('treffend_cookie-script_categories', array());
        foreach (is_array($overrides) ? $overrides : array() as $key => $category) {
            if (strpos($key, 'domain:') === 0 && $category !== 'necessary') {
                $patterns[] = array('//' . preg_quote(substr($key, 7), '/') . '/', $category);
            }
        }

        return $patterns;
    }

    /**
     * Found scripts for the settings page.
     */
    public static function detected()
    {
        $detected = get_option(self::DETECTED, array());
        $known = self::known()['scripts'];
        $list = array();

        foreach (isset($detected['scripts']) ? $detected['scripts'] : array() as $id => $time) {
            if (!isset($known[$id])) {
                continue;
            }
            $list[] = array(
                'key' => $id,
                'label' => $known[$id]['label'],
                'category' => $known[$id]['category'],
                'consentMode' => !empty($known[$id]['consentMode']) || !empty($known[$id]['never']),
                'seen' => $time,
            );
        }

        foreach (isset($detected['domains']) ? $detected['domains'] : array() as $host => $time) {
            $list[] = array(
                'key' => 'domain:' . $host,
                'label' => $host,
                'category' => 'necessary',
                'unknown' => true,
                'seen' => $time,
            );
        }

        return $list;
    }

    /**
     * Embed services (youtube, vimeo, maps) seen on the site.
     */
    public static function detected_embeds()
    {
        $detected = get_option(self::DETECTED, array());

        return isset($detected['embeds']) ? array_keys($detected['embeds']) : array();
    }

    /**
     * Cookie info for a name, from known.php. Wildcards end in *.
     */
    public static function cookie_info($name)
    {
        foreach (self::known()['cookies'] as $cookie) {
            $pattern = $cookie['name'];
            $is_match = substr($pattern, -1) === '*' ? strpos($name, substr($pattern, 0, -1)) === 0 : $name === $pattern;

            if ($is_match) {
                return $cookie;
            }
        }

        return self::open_cookie_database($name);
    }

    /**
     * Fallback for cookies the plugin's own list doesn't know:
     * the Open Cookie Database (Apache-2.0), bundled in data/. Exact names first, then prefixes.
     */
    public static function open_cookie_database($name)
    {
        static $cookies = null;

        if ($cookies === null) {
            $file = TREFFENDCOOKIES_PLUGIN_DIR . '/data/open-cookie-database.json';
            $data = file_exists($file) ? json_decode(file_get_contents($file), true) : null;
            $cookies = isset($data['cookies']) ? $data['cookies'] : array();
        }

        $prefix = null;

        foreach ($cookies as $cookie) {
            list($pattern, $wildcard, $category, $provider, $purpose, $duration) = $cookie;

            if ($name === $pattern) {
                return compact('category', 'provider', 'purpose', 'duration') + array('source' => 'ocd');
            }

            // Longest matching prefix wins
            if ($wildcard && strpos($name, $pattern) === 0 && (!$prefix || strlen($pattern) > strlen($prefix[0]))) {
                $prefix = $cookie;
            }
        }

        if ($prefix) {
            list(, , $category, $provider, $purpose, $duration) = $prefix;
            return compact('category', 'provider', 'purpose', 'duration') + array('source' => 'ocd');
        }

        return null;
    }

    /**
     * Scan results with the category overrides applied.
     */
    public static function scanned_cookies()
    {
        $scan = get_option('treffend_cookie_scan', array());
        $overrides = treffend_cookie_field('treffend_cookie-cookie_categories', array());
        $items = isset($scan['items']) ? $scan['items'] : array();

        foreach ($items as &$item) {
            if (is_array($overrides) && isset($overrides[$item['name']])) {
                $item['category'] = $overrides[$item['name']];
            }
        }

        return $items;
    }

    /**
     * [treffend_cookie_tabel]: the cookies from the last scan per category,
     * for the cookie policy page.
     */
    public static function cookie_table()
    {
        $items = self::scanned_cookies();

        if (!$items) {
            return '';
        }

        $html = '';

        foreach (array('necessary', 'analytics', 'marketing', 'preferences') as $category) {
            $rows = array_filter($items, function ($item) use ($category) {
                return $item['category'] === $category;
            });

            if (!$rows) {
                continue;
            }

            $title = $category === 'necessary' ? 'Noodzakelijk' : treffend_cookie_category_title($category);
            $html .= '<h3>' . esc_html($title) . '</h3><table class="cookie-table"><thead><tr><th>Naam</th><th>Aanbieder</th><th>Doel</th><th>Bewaartermijn</th></tr></thead><tbody>';

            foreach ($rows as $row) {
                $html .= sprintf(
                    '<tr><td><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td></tr>',
                    esc_html($row['name']),
                    esc_html($row['provider']),
                    esc_html($row['purpose']),
                    esc_html($row['duration'])
                );
            }

            $html .= '</tbody></table>';
        }

        return '<div class="cookie-tables">' . $html . '</div>';
    }
}
