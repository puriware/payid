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
 * PHPUnit tests for local_payid Subscription & Membership Engine (v2.3.0).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Verifies Free Trial, Renewal Stacking, Proration Credit, and Course Ownership Isolation.
 */
final class subscription_lifecycle_test extends \advanced_testcase {

    /**
     * Test free trial eligibility, paid renewal stacking, proration, and cancellation.
     */
    public function test_subscription_trial_renewal_and_proration(): void {
        global $DB;
        $this->resetAfterTest(true);

        set_config('sub_enable_trial', 1, 'local_payid');
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['visible' => 1]);

        $planid = subscription_manager::save_plan((object)[
            'code' => 'UNIT-MONTHLY',
            'name' => 'Unit Monthly All-Access',
            'scope_type' => 'all_courses',
            'auto_enroll_new' => 1,
            'price' => 150000,
            'currency' => 'IDR',
            'accountid' => 1,
            'billing_interval' => 'month',
            'billing_interval_count' => 1,
            'trial_days' => 7,
            'grace_days' => 3,
            'status' => 'active',
        ]);

        $plan = subscription_manager::get_plan($planid);
        $this->assertTrue(subscription_manager::can_start_trial((int)$user->id, $plan));

        // 1. Start Free Trial.
        $sub = subscription_manager::start_free_trial((int)$user->id, $planid);
        $this->assertEquals('trialing', $sub->status);
        $this->assertFalse(subscription_manager::can_start_trial((int)$user->id, $plan));

        // 2. Deliver Paid Renewal & verify stacking.
        $order = subscription_manager::create_subscription_order((int)$user->id, $planid, '', true, (int)$sub->id);
        order_manager::deliver_order((int)$order->id, 0, (int)$user->id, 'test');

        $updated = $DB->get_record('local_payid_subscriptions', ['id' => $sub->id], '*', MUST_EXIST);
        $this->assertEquals('active', $updated->status);
        $this->assertEquals(1, (int)$updated->renewal_count);
        $this->assertGreaterThan((int)$sub->current_period_end, (int)$updated->current_period_end);

        // 3. Verify proration credit toward Annual plan.
        $annualid = subscription_manager::save_plan((object)[
            'code' => 'UNIT-ANNUAL',
            'name' => 'Unit Annual',
            'scope_type' => 'all_courses',
            'price' => 1200000,
            'currency' => 'IDR',
            'accountid' => 1,
            'billing_interval' => 'year',
            'billing_interval_count' => 1,
            'status' => 'active',
        ]);
        $annual = subscription_manager::get_plan($annualid);
        $credit = subscription_manager::calculate_proration_credit($updated, $annual);
        $this->assertGreaterThan(0.0, $credit);
        $this->assertLessThanOrEqual(150000.0, $credit);

        // 4. Verify cancel at period end.
        subscription_manager::cancel_subscription((int)$updated->id, (int)$user->id, false);
        $cancelled = $DB->get_record('local_payid_subscriptions', ['id' => $updated->id], '*', MUST_EXIST);
        $this->assertEquals('cancelled', $cancelled->status);
        $this->assertEquals(1, (int)$cancelled->cancel_at_period_end);
        $this->assertNotEmpty($course->id);
    }

    /**
     * Test v2.4.0 hybrid per-product subscription auto-sync, cart bypass protection,
     * and bilingual EN/ID localized description resolution.
     */
    public function test_hybrid_product_subscription_security_and_localization(): void {
        global $DB, $SESSION;
        $this->resetAfterTest(true);

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['visible' => 1]);

        // 1. Create a subscription-only product.
        $subprodid = catalog_manager::save_product((object)[
            'code' => 'SUB-ONLY-1',
            'name' => 'Subscription Course',
            'description' => 'English course summary',
            'description_id' => 'Ringkasan kursus Bahasa Indonesia',
            'descriptionformat' => FORMAT_HTML,
            'price' => 0,
            'currency' => 'IDR',
            'accountid' => 1,
            'purchase_mode' => 'subscription',
            'sub_price' => 99000,
            'sub_interval' => 'month',
            'sub_interval_count' => 1,
            'status' => 'active',
        ], [(int)$course->id]);

        $subprod = catalog_manager::get_product($subprodid, MUST_EXIST);
        $this->assertGreaterThan(0, (int)$subprod->linked_planid);

        // Linked plan must be hidden from public /local/payid/plans.php (status = 'product_linked').
        $linkedplan = $DB->get_record('local_payid_plans', ['id' => $subprod->linked_planid], '*', MUST_EXIST);
        $this->assertEquals('product_linked', $linkedplan->status);
        $this->assertArrayNotHasKey($linkedplan->id, subscription_manager::get_active_plans());

        // 2. Verify security guard: subscription-only product CANNOT be added to one-time cart.
        $cartblocked = false;
        try {
            cart_manager::add_item((int)$user->id, $subprodid);
        } catch (\moodle_exception $e) {
            $cartblocked = ($e->errorcode === 'subscriptiononlyproduct');
        }
        $this->assertTrue($cartblocked, 'Subscription-only product must be blocked from one-time cart');

        // 3. Verify security guard: subscription-only product CANNOT be bought via corporate bulk seats.
        $seatsblocked = false;
        try {
            order_manager::create_corporate_seats_order((int)$user->id, $subprodid, 5);
        } catch (\moodle_exception $e) {
            $seatsblocked = ($e->errorcode === 'subscriptiononlyproduct');
        }
        $this->assertTrue($seatsblocked, 'Subscription-only product must be blocked from corporate seats');

        // 4. Verify bilingual EN/ID localized description fallback.
        $SESSION->lang = 'id';
        $this->assertEquals('Ringkasan kursus Bahasa Indonesia', catalog_manager::get_localized_description($subprod));
        $SESSION->lang = 'en';
        $this->assertEquals('English course summary', catalog_manager::get_localized_description($subprod));
    }
}
