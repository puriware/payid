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
 * PHPUnit tests for paygw_tripay webhook validation and currency support.
 *
 * @package    paygw_tripay
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_tripay;

/**
 * Tests Tripay supported currencies and invalid JSON webhook rejection.
 */
final class signature_test extends \basic_testcase {

    /**
     * Test supported currency and invalid payload rejection.
     */
    public function test_currency_and_invalid_payload(): void {
        $this->assertEquals(['IDR'], gateway::get_supported_currencies());
        $res = helper::handle_webhook('not-json', 'bad-sig');
        $this->assertEquals(400, $res['httpcode']);
    }
}
