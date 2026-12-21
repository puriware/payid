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
 * PHPUnit tests for paygw_doku HMAC-SHA256 POST & GET signatures.
 *
 * @package    paygw_doku
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_doku;

/**
 * Tests DOKU Jokul POST (with Digest) and GET (without Digest) HMAC-SHA256 signatures.
 */
final class signature_test extends \basic_testcase {

    /**
     * Test POST and GET signature generation.
     */
    public function test_build_signatures(): void {
        $post = helper::build_signature('BRN-1', 'req-1', '2026-12-22T00:00:00Z', '/checkout/v1/payment', '{"a":1}', 'secret');
        $this->assertStringStartsWith('HMACSHA256=', $post);

        $get = helper::build_get_signature('BRN-1', 'req-2', '2026-12-22T00:00:00Z', '/orders/v1/status/DKU-1', 'secret');
        $this->assertStringStartsWith('HMACSHA256=', $get);
        $this->assertNotEquals($post, $get);
    }
}
