<?php
defined('ABSPATH') || exit;

$button_accept = treffend_cookie_option_text('treffend_cookie-button_accept', 'accept');
$button_decline = treffend_cookie_option_text('treffend_cookie-button_decline', 'decline');
$button_settings = treffend_cookie_option_text('treffend_cookie-button_settings', 'settings');
$primary_class = treffend_cookie_button_classes('treffend_cookie-button_class_primary', 'btn');
$secondary_class = treffend_cookie_button_classes('treffend_cookie-button_class_secondary', 'btn');
$privacy_link = treffend_cookie_get_link('treffend_cookie-privacy_link', treffend_cookie_default('privacy_label'));
$cookie_policy_link = treffend_cookie_get_link('treffend_cookie-cookie_policy_link', treffend_cookie_default('cookie_policy_label'));

$accept_class = trim($primary_class . ' btn-accept');
$decline_class = trim($secondary_class . ' btn-decline');
?>

<div class="inner-buttons">
    <button type="button" id="btn-accept-all" class="<?= esc_attr($accept_class); ?>" aria-label="Accepteer alle cookies">
        <?= esc_html($button_accept); ?>
    </button>

    <button type="button" id="btn-reject-all" class="<?= esc_attr($decline_class); ?>" aria-label="Weiger alle cookies">
        <?= esc_html($button_decline); ?>
    </button>
</div>

<div class="cookie-links">
    <?php if ($privacy_link) : ?>
        <a href="<?= esc_url($privacy_link['url']); ?>" target="<?= esc_attr($privacy_link['target']); ?>" rel="noopener noreferrer" class="cookie-link">
            <?= esc_html($privacy_link['title']); ?>
        </a>
    <?php endif; ?>

    <?php if ($cookie_policy_link) : ?>
        <a href="<?= esc_url($cookie_policy_link['url']); ?>" target="<?= esc_attr($cookie_policy_link['target']); ?>" rel="noopener noreferrer" class="cookie-link">
            <?= esc_html($cookie_policy_link['title']); ?>
        </a>
    <?php endif; ?>

    <button type="button" id="btn-cookie-settings" class="cookie-link" aria-label="Open cookie instellingen">
        <?= esc_html($button_settings); ?>
    </button>
</div>
