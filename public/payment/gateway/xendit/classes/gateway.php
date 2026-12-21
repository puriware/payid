<?php
namespace paygw_xendit;

/**
 * Xendit gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('passwordunmask', 'secretkey', get_string('secretkey', 'paygw_xendit'));
        $mform->setType('secretkey', PARAM_RAW_TRIMMED);

        $mform->addElement('passwordunmask', 'callbacktoken', get_string('callbacktoken', 'paygw_xendit'));
        $mform->setType('callbacktoken', PARAM_RAW_TRIMMED);

        $mform->addElement('text', 'invoice_duration', get_string('invoice_duration', 'paygw_xendit'));
        $mform->setType('invoice_duration', PARAM_INT);
        $mform->setDefault('invoice_duration', 86400);

        $webhookurl = (new \moodle_url('/payment/gateway/xendit/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_xendit'), '<code>' . s($webhookurl) . '</code>');
    }

    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->secretkey) || empty($data->callbacktoken))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
