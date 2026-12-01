<?php

class Treffend_Cookies_Admin
{

    public static function init()
    {
        add_action('admin_notices', [__CLASS__, 'acf_notice']);
        add_action('admin_notices', [__CLASS__, 'privacy_link_notice']);
    }

    /**
     * On the cookie settings page: warn when there is no privacy policy link.
     */
    public static function privacy_link_notice()
    {
        $screen = get_current_screen();

        if (!$screen || $screen->id !== 'settings_page_cookie-options' || treffend_cookie_get_link('treffend_cookie-privacy_link', '')) {
            return;
        }
?>
        <div class="notice notice-warning">
            <p>Er staat nog geen link naar de privacyverklaring in de cookiebanner. Bezoekers moeten kunnen lezen wat je met hun gegevens doet; vul hem in bij <strong>Cookie banner &gt; Privacy Policy Link</strong>.</p>
        </div>
<?php
    }

    public static function acf_notice()
    {
        $plugin = 'advanced-custom-fields-pro/acf.php';
        if (file_exists(TREFFENDCOOKIES_PLUGIN_DIR . '/' . $plugin) && !is_plugin_active($plugin)) {
            $activation_url = wp_nonce_url('plugins.php?action=activate&plugin=' . $plugin . '&plugin_status=all&paged=1&s', 'activate-plugin_' . $plugin);
?>
            <div class="notice notice-error is-dismissible">
                <p><?php _e('Treffend Cookies plugin requires Advanced Custom Fields Pro to be installed and activated. It is mainly used for configuring this plugin.', 'treffend-cookies'); ?></p>
                <p><a href="<?= esc_url($activation_url); ?>"><?php _e('Click here to activate Advanced Custom Fields Pro.', 'treffend-cookies'); ?></a></p>
            </div>
        <?php
        }
    }
}
