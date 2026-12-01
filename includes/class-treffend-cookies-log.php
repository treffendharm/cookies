<?php

/**
 * Class Treffend_Cookies_Log
 *
 * Proof of consent (GDPR art. 7(1)), privacy friendly:
 * - the browser keeps a random consent ID; we store only its SHA-256 hash,
 * - no IP address, user agent or other personal data,
 * - rows older than the retention period are removed daily.
 *
 * A visitor can find their ID in the cookie settings; the admin page looks it up.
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
        add_action('admin_menu', [__CLASS__, 'admin_page'], 20);
    }

    public static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'treffend_cookie_log';
    }

    public static function enabled()
    {
        if (!function_exists('get_field')) {
            return false;
        }

        // Empty (never saved) counts as on
        $value = get_field('treffend_cookie-log', 'option');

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

    public static function admin_page()
    {
        add_submenu_page('options-general.php', 'Cookie-log', 'Cookie-log', 'manage_options', 'cookie-log', [__CLASS__, 'render_admin_page']);
    }

    public static function render_admin_page()
    {
        global $wpdb;

        $table = self::table();
        $search = isset($_GET['consent_id']) ? sanitize_text_field(wp_unslash($_GET['consent_id'])) : '';

        if ($search !== '') {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE consent_hash = %s ORDER BY created DESC", self::hash($search)));
        } else {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created DESC LIMIT 50");
        }

        $totals = $wpdb->get_row("SELECT COUNT(*) AS total, SUM(analytics) AS analytics, SUM(marketing) AS marketing, SUM(preferences) AS preferences FROM {$table}");
        $yes_no = function ($value) {
            return $value ? 'Ja' : 'Nee';
        };
?>
        <div class="wrap">
            <h1>Cookie-log</h1>
            <p>
                Bewijs van toestemming. Per keuze staat er een gehasht toestemmings-ID, de keuze, de consentversie en het tijdstip (UTC). Geen IP-adres of andere persoonsgegevens.
                Regels ouder dan <?= esc_html(self::months()); ?> maanden worden automatisch verwijderd.
                <?php if (!self::enabled()) : ?><strong>Loggen staat uit</strong> (Cookie Options &gt; Toestemming).<?php endif; ?>
            </p>

            <?php if ($totals && $totals->total) : ?>
                <p>
                    <?= esc_html($totals->total); ?> keuzes.
                    Analytics: <?= esc_html($totals->analytics); ?>,
                    marketing: <?= esc_html($totals->marketing); ?>,
                    voorkeuren: <?= esc_html($totals->preferences); ?>.
                </p>
            <?php endif; ?>

            <form method="get">
                <input type="hidden" name="page" value="cookie-log">
                <label for="consent-id">Zoek op toestemmings-ID (de bezoeker vindt dit in de cookie-instellingen)</label><br>
                <input type="text" id="consent-id" name="consent_id" value="<?= esc_attr($search); ?>" class="regular-text">
                <?php submit_button('Zoeken', 'secondary', '', false); ?>
            </form>

            <table class="widefat striped" style="margin-top: 1em">
                <thead>
                    <tr>
                        <th>Tijdstip (UTC)</th>
                        <th>Analytics</th>
                        <th>Marketing</th>
                        <th>Voorkeuren</th>
                        <th>Versie</th>
                        <th>ID-hash</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows) : ?>
                        <tr><td colspan="6">Niets gevonden.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <td><?= esc_html($row->created); ?></td>
                            <td><?= esc_html($yes_no($row->analytics)); ?></td>
                            <td><?= esc_html($yes_no($row->marketing)); ?></td>
                            <td><?= esc_html($yes_no($row->preferences)); ?></td>
                            <td><?= esc_html($row->version); ?></td>
                            <td><code><?= esc_html(substr($row->consent_hash, 0, 12)); ?>…</code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php
    }
}
