<?php
namespace paygw_tripay;

/**
 * Tripay gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'merchantcode', get_string('merchantcode', 'paygw_tripay'));
        $mform->setType('merchantcode', PARAM_TEXT);

        $mform->addElement('passwordunmask', 'apikey', get_string('apikey', 'paygw_tripay'));
        $mform->setType('apikey', PARAM_RAW_TRIMMED);

        $mform->addElement('passwordunmask', 'privatekey', get_string('privatekey', 'paygw_tripay'));
        $mform->setType('privatekey', PARAM_RAW_TRIMMED);

        $mform->addElement('select', 'channel', get_string('channel', 'paygw_tripay'), [
            'QRIS' => 'QRIS (All E-Wallet & Mobile Banking)',
            'QRISC' => 'QRIS (Customizable)',
            'BCAVA' => 'BCA Virtual Account',
            'BRIVA' => 'BRI Virtual Account',
            'BNIVA' => 'BNI Virtual Account',
            'MANDIRIVA' => 'Mandiri Virtual Account',
            'BSIVA' => 'BSI Virtual Account',
            'PERMATAVA' => 'Permata Virtual Account',
            'ALFAMART' => 'Alfamart',
            'INDOMARET' => 'Indomaret',
        ]);
        $mform->setDefault('channel', 'QRIS');

        $mform->addElement('select', 'environment', get_string('environment', 'paygw_tripay'), [
            'sandbox' => get_string('sandbox', 'paygw_tripay'),
            'production' => get_string('production', 'paygw_tripay'),
        ]);
        $mform->setDefault('environment', 'sandbox');

        $mform->addElement('text', 'expiry_hours', get_string('expiry_hours', 'paygw_tripay'));
        $mform->setType('expiry_hours', PARAM_INT);
        $mform->setDefault('expiry_hours', 24);

        $webhookurl = (new \moodle_url('/payment/gateway/tripay/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_tripay'), '<code>' . s($webhookurl) . '</code>');
    }

    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->merchantcode) || empty($data->apikey) || empty($data->privatekey))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
