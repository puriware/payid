<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $webhookurl = (new moodle_url('/payment/gateway/payidduitku/webhook.php'))->out(false);
    $settings->add(new admin_setting_heading(
        'paygw_payidduitku_settings',
        '',
        get_string('pluginname_desc', 'paygw_payidduitku') . '<br><strong>Callback URL:</strong> <code>' . s($webhookurl) . '</code>'
    ));
    \core_payment\helper::add_common_gateway_settings($settings, 'paygw_payidduitku');
}
