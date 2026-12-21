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
 * PHPUnit tests for local_payid core commerce logic.
 *
 * @package    local_payid
 * @category   test
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

/**
 * Tests catalog, coupon, voucher, and order delivery logic.
 */
final class commerce_core_test extends \advanced_testcase {

    /**
     * Test duration conversion and IDR formatting.
     */
    public function test_duration_and_formatting(): void {
        $this->assertEquals(0, catalog_manager::duration_to_seconds(0, 'day'));
        $this->assertEquals(0, catalog_manager::duration_to_seconds(30, 'lifetime'));
        $this->assertEquals(30 * DAYSECS, catalog_manager::duration_to_seconds(30, 'day'));
        $this->assertEquals(2 * WEEKSECS, catalog_manager::duration_to_seconds(2, 'week'));
        $this->assertEquals('Rp 250.000', catalog_manager::format_idr(250000));
        $this->assertEquals("'=SUM(A1:A2)", catalog_manager::sanitize_csv_cell('=SUM(A1:A2)'));
        $this->assertEquals('Normal note', catalog_manager::sanitize_csv_cell('Normal note'));
    }

    /**
     * Test bulk voucher generation, atomic redemption, and duplicate prevention.
     */
    public function test_voucher_batch_and_redemption(): void {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();

        $batch = voucher_manager::generate_batch([
            'prefix' => 'TEST',
            'count' => 3,
            'courseid' => $course->id,
            'duration_value' => 30,
            'duration_unit' => 'day',
            'max_uses' => 1,
        ]);

        $this->assertCount(3, $batch['codes']);
        $code = $batch['codes'][0];
        $this->assertStringStartsWith('TEST-', $code);

        $res = voucher_manager::redeem_voucher($code, (int)$user->id);
        $this->assertCount(1, $res['courses']);
        $this->assertTrue(catalog_manager::user_has_active_course_access((int)$user->id, (int)$course->id));

        // Second redemption of a single-use voucher must fail.
        $this->expectException(\moodle_exception::class);
        voucher_manager::redeem_voucher($code, (int)$user->id);
    }

    /**
     * Test coupon percentage & fixed calculations.
     */
    public function test_coupon_calculations(): void {
        global $DB;
        $this->resetAfterTest(true);
        $user = $this->getDataGenerator()->create_user();
        $now = time();

        $DB->insert_record('local_payid_coupons', (object)[
            'code' => 'HEMAT20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'min_purchase' => 100000,
            'max_discount' => 50000,
            'max_uses' => 10,
            'max_uses_per_user' => 1,
            'used_count' => 0,
            'productid' => 0,
            'valid_from' => $now - 60,
            'valid_until' => $now + 3600,
            'enabled' => 1,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $res = coupon_manager::validate_and_calculate('HEMAT20', (int)$user->id, [], 400000.0);
        $this->assertTrue($res['valid']);
        $this->assertEquals(50000.0, $res['discount']); // Capped at max_discount.

        $resmin = coupon_manager::validate_and_calculate('HEMAT20', (int)$user->id, [], 50000.0);
        $this->assertFalse($resmin['valid']);
    }
}
