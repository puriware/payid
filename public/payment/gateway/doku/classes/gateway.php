<?php
namespace paygw_doku;

/**
 * DOKU Jokul gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'clientid', get_string('clientid', 'paygw_doku'));
        $mform->setType('clientid', PARAM_TEXT);
        $mform->addHelpButton('clientid', 'clientid', 'paygw_doku');

        $mform->addElement('passwordunmask', 'secretkey', get_string('secretkey', 'paygw_doku'));
        $mform->setType('secretkey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('secretkey', 'secretkey', 'paygw_doku');

        $mform->addElement('select', 'environment', get_string('environment', 'paygw_doku'), [
            'sandbox' => get_string('sandbox', 'paygw_doku'),
            'production' => get_string('production', 'paygw_doku'),
        ]);
        $mform->setDefault('environment', 'sandbox');

        $mform->addElement('text', 'payment_method_types', get_string('payment_method_types', 'paygw_doku'), ['size' => 50]);
        $mform->setType('payment_method_types', PARAM_TEXT);
        $mform->addHelpButton('payment_method_types', 'payment_method_types', 'paygw_doku');

        $mform->addElement('text', 'expiry_minutes', get_string('expiry_minutes', 'paygw_doku'));
        $mform->setType('expiry_minutes', PARAM_INT);
        $mform->setDefault('expiry_minutes', 1440);

        $webhookurl = (new \moodle_url('/payment/gateway/doku/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_doku'), '<code>' . s($webhookurl) . '</code>');
    }

    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->clientid) || empty($data->secretkey))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
