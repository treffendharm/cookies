<?php

/**
 * Class Treffend_Cookies_Log
 *
 * Proof of consent (GDPR art. 7(1)), privacy friendly:
 * - the browser keeps a random consent ID; we store only its SHA-256 hash,
 * - no IP address, user agent or other personal data,
 * - rows older than the retention period are removed daily.
 *
 * A visitor can find their ID in the cookie settings; the settings page looks it up.
 */
class Treffend_Cookies_Log
{
    const DB_VERSION = '1';
    const CRON = 'treffend_cookie_log_cleanup';

    public static function init()
    {
        add_action('init', [__CLASS__, 'maybe_install']);
        add_action('rest_api_init', [__CLASS__, 'register_route']);
        add_action(self::CRON, [__CLASS__, 'cleanup']);
    }

    public static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'treffend_cookie_log';
    }

    public static function enabled()
    {
        // Empty (never saved) counts as on
        $value = treffend_cookie_field('treffend_cookie-log');

        return $value === null || $value === '' || (bool) $value;
    }

    /**
     * Create the table once per DB version, also after an auto-update.
     */
    public static function maybe_install()
    {
        if (get_option('treffend_cookie_log_db') !== self::DB_VERSION) {
            global $wpdb;
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            dbDelta('CREATE TABLE ' . self::table() . ' (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                consent_hash char(64) NOT NULL,
                analytics tinyint(1) NOT NULL DEFAULT 0,
                marketing tinyint(1) NOT NULL DEFAULT 0,
                preferences tinyint(1) NOT NULL DEFAULT 0,
                version int(10) unsigned NOT NULL DEFAULT 1,
                created datetime NOT NULL,
                PRIMARY KEY  (id),
                KEY consent_hash (consent_hash),
                KEY created (created)
            ) ' . $wpdb->get_charset_collate() . ';');

            update_option('treffend_cookie_log_db', self::DB_VERSION);
        }

        if (!wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON);
        }
    }

    public static function deactivate()
    {
        wp_clear_scheduled_hook(self::CRON);
    }

    public static function register_route()
    {
        register_rest_route('treffend-cookies/v1', '/log', array(
            'methods' => 'GET',
            'callback' => function ($request) {
                return rest_ensure_response(self::overview(sanitize_text_field((string) $request['search'])));
            },
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
        ));

        register_rest_route('treffend-cookies/v1', '/consent', array(
            'methods' => 'POST',
            'callback' => [__CLASS__, 'store'],
            // Public on purpose: visitors are not logged in
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'required' => true,
                    'type' => 'string',
                    'pattern' => '^[a-f0-9-]{36}$',
                ),
                'analytics' => array('type' => 'boolean', 'default' => false),
                'marketing' => array('type' => 'boolean', 'default' => false),
                'preferences' => array('type' => 'boolean', 'default' => false),
                'version' => array('type' => 'integer', 'default' => 1, 'minimum' => 1),
            ),
        ));
    }

    public static function store($request)
    {
        if (!self::enabled()) {
            return new WP_REST_Response(null, 204);
        }

        global $wpdb;

        $wpdb->insert(self::table(), array(
            'consent_hash' => self::hash($request['id']),
            'analytics' => $request['analytics'] ? 1 : 0,
            'marketing' => $request['marketing'] ? 1 : 0,
            'preferences' => $request['preferences'] ? 1 : 0,
            'version' => (int) $request['version'],
            'created' => current_time('mysql', true),
        ));

        return new WP_REST_Response(null, 204);
    }

    public static function hash($id)
    {
        return hash('sha256', strtolower(trim($id)));
    }

    public static function months()
    {
        return treffend_cookie_option_number('treffend_cookie-log_months', 24);
    }

    public static function cleanup()
    {
        global $wpdb;

        $wpdb->query($wpdb->prepare(
            'DELETE FROM ' . self::table() . ' WHERE created < %s',
            gmdate('Y-m-d H:i:s', time() - self::months() * (YEAR_IN_SECONDS / 12))
        ));
    }

    /**
     * Totals and the latest rows (or the rows of one consent ID), for the settings page.
     */
    public static function overview($search = '')
    {
        global $wpdb;

        $table = self::table();

        if ($search !== '') {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE consent_hash = %s ORDER BY created DESC", self::hash($search)), ARRAY_A);
        } else {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created DESC LIMIT 25", ARRAY_A);
        }

        $totals = $wpdb->get_row("SELECT COUNT(*) AS total, SUM(analytics) AS analytics, SUM(marketing) AS marketing, SUM(preferences) AS preferences FROM {$table}", ARRAY_A);

        return array(
            'totals' => array_map('intval', (array) $totals),
            'rows' => array_map(function ($row) {
                return array(
                    'created' => mysql2date('j M Y, H:i', get_date_from_gmt($row['created'])),
                    'analytics' => (bool) $row['analytics'],
                    'marketing' => (bool) $row['marketing'],
                    'preferences' => (bool) $row['preferences'],
                    'version' => (int) $row['version'],
                    'hash' => substr($row['consent_hash'], 0, 10),
                );
            }, (array) $rows),
        );
    }
}
