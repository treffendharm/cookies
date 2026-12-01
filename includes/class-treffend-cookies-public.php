<?php

/**
 * Class Treffend_Cookies_Public
 *
 * This class handles the public functionality of the Treffend Cookies plugin.
 */
class Treffend_Cookies_Public
{
    public static function init()
    {
        add_action('wp_footer', [__CLASS__, 'display_cookie_banner']);
        // Priority 1: the consent default must come before other tags in the head
        add_action('wp_head', [__CLASS__, 'add_header_code'], 1);
        add_action('wp_body_open', [__CLASS__, 'add_body_code']);
        add_action('wp_footer', [__CLASS__, 'add_footer_code'], 100);
        add_action('wp_footer', [__CLASS__, 'add_category_code'], 5);
        add_filter('body_class', [__CLASS__, 'add_dev_mode_class']);
        add_shortcode('treffend_cookie_settings_link', [__CLASS__, 'cookie_settings_link_shortcode']);
    }
    
    /**
     * Shortcode to display a cookie settings link/button
     * Usage: [treffend_cookie_settings_link] or [treffend_cookie_settings_link text="Cookie Instellingen" type="button"]
     */
    public static function cookie_settings_link_shortcode($atts)
    {
        $atts = shortcode_atts(array(
            'text' => 'Cookie Instellingen',
            'class' => 'treffend-cookie-settings-link',
            'type' => 'link' // 'link' or 'button'
        ), $atts);

        return treffend_cookie_settings_link($atts['text'], $atts['class'], $atts['type']);
    }
    
    public static function add_dev_mode_class($classes)
    {
        if (function_exists('get_field') && get_field('treffend_cookie-dev_mode', 'option')) {
            $classes[] = 'cookie-dev-mode';
        }
        return $classes;
    }

    public static function display_cookie_banner()
    {
        // Check if the ACF function exists to avoid errors
        if (function_exists('get_field')) {
            // Use the template loader function
            treffend_cookie_get_template('treffend-banner.php');
            // Also load the modal template
            treffend_cookie_get_template('treffend-cookie-modal.php');
        }
    }

    public static function add_header_code()
    {
        if (function_exists('get_field')) {
            treffend_cookie_get_template('treffend-head-code.php');
            $code = get_field('treffend_cookie-code_head', 'option');
            echo $code;
        }
    }

    public static function add_body_code()
    {
        if (function_exists('get_field')) {
            $code = get_field('treffend_cookie-code_top_body', 'option');
            echo $code;
        }
    }

    public static function add_footer_code()
    {
        if (function_exists('get_field')) {
            $code = get_field('treffend_cookie-code_bottom_body', 'option');
            echo $code;
        }
    }

    /**
     * Code per cookie category. Inert in a <template> until the JS loads it after consent.
     */
    public static function add_category_code()
    {
        if (!function_exists('get_field')) {
            return;
        }

        foreach (array('analytics', 'marketing', 'preferences') as $category) {
            $code = get_field('treffend_cookie-code_' . $category, 'option');

            if (is_string($code) && trim($code) !== '') {
                echo '<template data-cookie-category="' . esc_attr($category) . '">' . $code . '</template>' . "\n";
            }
        }
    }
}
