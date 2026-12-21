<?php
namespace paygw_duitku;

/**
 * Duitku gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'merchantcode', get_string('merchantcode', 'paygw_duitku'));
        $mform->setType('merchantcode', PARAM_TEXT);
        $mform->addHelpButton('merchantcode', 'merchantcode', 'paygw_duitku');

        $mform->addElement('passwordunmask', 'apikey', get_string('apikey', 'paygw_duitku'));
        $mform->setType('apikey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('apikey', 'apikey', 'paygw_duitku');

        $mform->addElement('select', 'environment', get_string('environment', 'paygw_duitku'), [
            'sandbox' => get_string('sandbox', 'paygw_duitku'),
            'production' => get_string('production', 'paygw_duitku'),
        ]);
        $mform->setDefault('environment', 'sandbox');

        $mform->addElement('text', 'paymentmethod', get_string('paymentmethod', 'paygw_duitku'), ['size' => 16]);
        $mform->setType('paymentmethod', PARAM_ALPHANUM);
        $mform->addHelpButton('paymentmethod', 'paymentmethod', 'paygw_duitku');

        $mform->addElement('text', 'expiry_minutes', get_string('expiry_minutes', 'paygw_duitku'));
        $mform->setType('expiry_minutes', PARAM_INT);
        $mform->setDefault('expiry_minutes', 1440);

        $webhookurl = (new \moodle_url('/payment/gateway/duitku/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_duitku'), '<code>' . s($webhookurl) . '</code>');
    }

    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->merchantcode) || empty($data->apikey))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
