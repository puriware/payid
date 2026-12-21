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

/**
 * PHPUnit tests for paygw_payidduitku MD5 callback signature verification.
 *
 * @package    paygw_payidduitku
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_payidduitku;

/**
 * Tests Duitku callback MD5 signature verification.
 */
final class signature_test extends \basic_testcase {

    /**
     * Test valid and invalid Duitku callback signatures.
     */
    public function test_verify_callback_signature(): void {
        $merchantcode = 'D12345';
        $apikey = 'secret-api-key';
        $data = [
            'merchantOrderId' => 'DTK-5-1700000000-123456',
            'amount' => '150000',
        ];
        $data['signature'] = md5($merchantcode . $data['amount'] . $data['merchantOrderId'] . $apikey);

        $this->assertTrue(helper::verify_callback_signature($data, $merchantcode, $apikey));
        $this->assertFalse(helper::verify_callback_signature($data, $merchantcode, 'wrong-key'));
    }
}
