<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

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
        $mform->addHelpButton('merchantcode', 'merchantcode', 'paygw_tripay');

        $mform->addElement('passwordunmask', 'apikey', get_string('apikey', 'paygw_tripay'));
        $mform->setType('apikey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('apikey', 'apikey', 'paygw_tripay');

        $mform->addElement('passwordunmask', 'privatekey', get_string('privatekey', 'paygw_tripay'));
        $mform->setType('privatekey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('privatekey', 'privatekey', 'paygw_tripay');

        $mform->addElement('select', 'channel', get_string('channel', 'paygw_tripay'), [
            'QRIS' => 'QRIS (All E-Wallet & Mobile Banking)',
            'QRIS2' => 'QRIS 2 (All E-Wallet & Mobile Banking)',
            'QRISC' => 'QRIS (Customizable)',
            'BCAVA' => 'BCA Virtual Account',
            'BRIVA' => 'BRI Virtual Account',
            'BNIVA' => 'BNI Virtual Account',
            'MANDIRIVA' => 'Mandiri Virtual Account',
            'BSIVA' => 'BSI Virtual Account',
            'PERMATAVA' => 'Permata Virtual Account',
            'CIMBVA' => 'CIMB Niaga Virtual Account',
            'OCBCVA' => 'OCBC NISP Virtual Account',
            'DANAMONVA' => 'Danamon Virtual Account',
            'OVO' => 'OVO',
            'DANA' => 'DANA',
            'SHOPEEPAY' => 'ShopeePay',
            'ALFAMART' => 'Alfamart',
            'INDOMARET' => 'Indomaret',
            'ALFAMIDI' => 'Alfamidi',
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
