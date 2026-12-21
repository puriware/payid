<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $webhookurl = (new moodle_url('/payment/gateway/doku/webhook.php'))->out(false);
    $settings->add(new admin_setting_heading(
        'paygw_doku_settings',
        '',
        get_string('pluginname_desc', 'paygw_doku') . '<br><strong>Notification URL:</strong> <code>' . s($webhookurl) . '</code>'
    ));
    \core_payment\helper::add_common_gateway_settings($settings, 'paygw_doku');
}
