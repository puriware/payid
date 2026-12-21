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
 * PHPUnit tests for paygw_midtrans SHA-512 signature verification.
 *
 * @package    paygw_midtrans
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_midtrans;

/**
 * Tests Midtrans webhook SHA-512 signature verification.
 */
final class signature_test extends \basic_testcase {

    /**
     * Test valid and tampered SHA-512 signatures.
     */
    public function test_verify_signature(): void {
        $serverkey = 'SB-Mid-server-testkey123';
        $data = [
            'order_id' => 'MT-1-1700000000-abcdef',
            'status_code' => '200',
            'gross_amount' => '250000.00',
        ];
        $data['signature_key'] = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $serverkey);

        $this->assertTrue(helper::verify_signature($data, $serverkey));
        $this->assertFalse(helper::verify_signature($data, 'wrong-key'));

        $tampered = $data;
        $tampered['gross_amount'] = '1.00';
        $this->assertFalse(helper::verify_signature($tampered, $serverkey));
    }
}
