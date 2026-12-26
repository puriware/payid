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
 * Subscription & Membership Manager for local_payid (v2.3.0).
 *
 * Supports All-Access, Category-Scoped, and Course-Scoped plans,
 * optional Free Trial, admin-configurable Upgrade/Downgrade policy
 * (stack, prorate, immediate), Managed Renewal + Auto-Invoicing across
 * all 5 Indonesian payment gateways, optional native auto-debit recurring,
 * auto-enrol into newly published courses, and safe course ownership isolation.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Core Subscription & Membership lifecycle manager.
 */
class subscription_manager {

    /**
     * Convert billing interval to seconds.
     *
     * @param int $count
     * @param string $unit day|week|month|year
     * @return int
     */
    public static function interval_to_seconds(int $count, string $unit): int {
        $count = max(1, $count);
        switch ($unit) {
            case 'day':
                return $count * DAYSECS;
            case 'week':
                return $count * WEEKSECS;
            case 'month':
                return $count * 30 * DAYSECS;
            case 'year':
                return $count * 365 * DAYSECS;
            default:
                return 30 * DAYSECS;
        }
    }

    /**
     * Human-readable billing interval label (e.g. "/ Month", "/ 3 Months", "/ Year").
     *
     * @param int $count
     * @param string $unit
     * @return string
     */
    public static function format_interval(int $count, string $unit): string {
        $count = max(1, $count);
        $unitlabel = get_string('unit_' . $unit, 'local_payid');
        return ($count === 1) ? "/ {$unitlabel}" : "/ {$count} {$unitlabel}";
    }

    /**
     * Fetch all active plans ordered by sortorder.
     *
     * @return array
     */
    public static function get_active_plans(): array {
        global $DB;
        $plans = $DB->get_records('local_payid_plans', ['status' => 'active'], 'sortorder ASC, id ASC');
        foreach ($plans as $p) {
            $p->courses = self::resolve_plan_courses($p);
            $p->coursecount = count($p->courses);
            $p->imageurl = self::get_plan_image_url((int)$p->id);
        }
        return $plans;
    }

    /**
     * Fetch all global membership plans (admin), excluding internal product-linked plans.
     *
     * @return array
     */
    public static function get_all_plans(): array {
        global $DB;
        $plans = $DB->get_records_select(
            'local_payid_plans',
            "status <> :prodlinked",
            ['prodlinked' => 'product_linked'],
            'sortorder ASC, id DESC'
        );
        foreach ($plans as $p) {
            $p->coursecount = count(self::resolve_plan_courses($p));
            $p->imageurl = self::get_plan_image_url((int)$p->id);
        }
        return $plans;
    }

    /**
     * Get the public pluginfile URL of a plan's cover image, or empty string if none uploaded.
     *
     * @param int $planid
     * @return string
     */
    public static function get_plan_image_url(int $planid): string {
        if ($planid <= 0) {
            return '';
        }
        $fs = get_file_storage();
        $context = \context_system::instance();
        $files = $fs->get_area_files($context->id, 'local_payid', 'planimage', $planid, 'itemid, filepath, filename', false);
        if (empty($files)) {
            return '';
        }
        $file = reset($files);
        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        )->out(false);
    }

    /**
     * Save or replace a plan's cover image via Moodle File API.
     *
     * @param int $planid
     * @param array $fileinfo Entry from $_FILES['planimage']
     * @return bool
     */
    public static function save_plan_image(int $planid, array $fileinfo): bool {
        if ($planid <= 0 || empty($fileinfo['tmp_name']) || (int)($fileinfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return false;
        }
        $ext = strtolower(pathinfo((string)($fileinfo['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return false;
        }
        $imginfo = @getimagesize($fileinfo['tmp_name']);
        if ($imginfo === false) {
            return false;
        }

        $fs = get_file_storage();
        $context = \context_system::instance();
        $fs->delete_area_files($context->id, 'local_payid', 'planimage', $planid);

        $filename = 'plan_' . $planid . '_' . time() . '.' . $ext;
        $fs->create_file_from_pathname([
            'contextid' => $context->id,
            'component' => 'local_payid',
            'filearea' => 'planimage',
            'itemid' => $planid,
            'filepath' => '/',
            'filename' => $filename,
        ], $fileinfo['tmp_name']);

        return true;
    }

    /**
     * Delete a plan's uploaded cover image.
     *
     * @param int $planid
     */
    public static function delete_plan_image(int $planid): void {
        if ($planid <= 0) {
            return;
        }
        $fs = get_file_storage();
        $context = \context_system::instance();
        $fs->delete_area_files($context->id, 'local_payid', 'planimage', $planid);
    }

    /**
     * Fetch a single plan by ID with resolved courses.
     *
     * @param int $planid
     * @return \stdClass|false
     */
    public static function get_plan(int $planid) {
        global $DB;
        $plan = $DB->get_record('local_payid_plans', ['id' => $planid]);
        if (!$plan) {
            return false;
        }
        $plan->courses = self::resolve_plan_courses($plan);
        $plan->coursecount = count($plan->courses);
        return $plan;
    }

    /**
     * Create or update a subscription plan.
     *
     * @param \stdClass $data
     * @return int Plan ID
     */
    public static function save_plan(\stdClass $data): int {
        global $DB;

        $now = time();
        $scopeids = $data->scope_ids ?? [];
        if (is_array($scopeids)) {
            $scopeids = json_encode(array_values(array_unique(array_filter(array_map('intval', $scopeids)))));
        }

        $record = (object)[
            'code' => strtoupper(trim((string)$data->code)),
            'name' => trim((string)$data->name),
            'description' => (string)($data->description ?? ''),
            'descriptionformat' => (int)($data->descriptionformat ?? FORMAT_HTML),
            'description_id' => (string)($data->description_id ?? ''),
            'scope_type' => in_array($data->scope_type ?? 'all_courses', ['all_courses', 'categories', 'courses'], true)
                ? $data->scope_type
                : 'all_courses',
            'scope_ids' => $scopeids,
            'auto_enroll_new' => !empty($data->auto_enroll_new) ? 1 : 0,
            'price' => max(0, (float)($data->price ?? 0)),
            'compare_price' => !empty($data->compare_price) ? (float)$data->compare_price : null,
            'currency' => strtoupper(trim((string)($data->currency ?? 'IDR'))) ?: 'IDR',
            'accountid' => (int)($data->accountid ?? 0),
            'billing_interval' => in_array($data->billing_interval ?? 'month', ['day', 'week', 'month', 'year'], true)
                ? $data->billing_interval
                : 'month',
            'billing_interval_count' => max(1, (int)($data->billing_interval_count ?? 1)),
            'trial_days' => max(0, (int)($data->trial_days ?? 0)),
            'grace_days' => max(0, (int)($data->grace_days ?? (int)(get_config('local_payid', 'sub_default_grace_days') ?: 3))),
            'roleid' => (int)($data->roleid ?? 0),
            'featured' => !empty($data->featured) ? 1 : 0,
            'sortorder' => (int)($data->sortorder ?? 0),
            'status' => in_array($data->status ?? 'active', ['draft', 'active', 'archived', 'product_linked'], true)
                ? $data->status
                : 'active',
            'timemodified' => $now,
        ];

        if (!empty($data->id)) {
            $record->id = (int)$data->id;
            $DB->update_record('local_payid_plans', $record);
            return $record->id;
        }

        if ($record->code === '') {
            $record->code = 'PLAN-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        }
        $record->timecreated = $now;
        return (int)$DB->insert_record('local_payid_plans', $record);
    }

    /**
     * Auto-create, update, or archive the hidden product-linked subscription plan
     * for a catalog product whose purchase_mode is 'subscription' or 'both'.
     *
     * Product-linked plans use status = 'product_linked' so they NEVER appear on
     * the public /local/payid/plans.php Membership page while reusing 100% of the
     * subscription engine (renewals, grace period, My Subscriptions, MRR, webhooks).
     *
     * @param \stdClass $product Saved local_payid_products record
     * @param int[] $courseids Attached Moodle course IDs
     * @return int Linked plan ID (or 0 if none)
     */
    public static function sync_product_linked_plan(\stdClass $product, array $courseids): int {
        global $DB;

        $linkedid = (int)($product->linked_planid ?? 0);
        $mode = (string)($product->purchase_mode ?? 'one_time');
        $prodstatus = (string)($product->status ?? 'active');

        if ($mode === 'one_time') {
            if ($linkedid > 0 && $DB->record_exists('local_payid_plans', ['id' => $linkedid])) {
                $DB->set_field('local_payid_plans', 'status', 'archived', ['id' => $linkedid]);
                $DB->set_field('local_payid_plans', 'timemodified', time(), ['id' => $linkedid]);
            }
            return $linkedid;
        }

        $planstatus = ($prodstatus === 'active') ? 'product_linked' : 'archived';
        $plancode = 'PROD-' . (int)$product->id;

        // If linked_planid wasn't set yet, check by code to avoid duplicate unique code errors.
        if ($linkedid <= 0) {
            $existing = $DB->get_record('local_payid_plans', ['code' => $plancode], 'id');
            if ($existing) {
                $linkedid = (int)$existing->id;
            }
        }

        $plandata = (object)[
            'id' => $linkedid,
            'code' => $plancode,
            'name' => (string)$product->name,
            'description' => (string)($product->description ?? ''),
            'descriptionformat' => (int)($product->descriptionformat ?? FORMAT_HTML),
            'description_id' => (string)($product->description_id ?? ''),
            'scope_type' => 'courses',
            'scope_ids' => array_values(array_unique(array_filter(array_map('intval', $courseids)))),
            'auto_enroll_new' => 0,
            'price' => max(0, (float)($product->sub_price ?? 0)),
            'compare_price' => null,
            'currency' => (string)($product->currency ?? 'IDR'),
            'accountid' => (int)($product->accountid ?? 0),
            'billing_interval' => (string)($product->sub_interval ?? 'month'),
            'billing_interval_count' => max(1, (int)($product->sub_interval_count ?? 1)),
            'trial_days' => 0,
            'grace_days' => (int)(get_config('local_payid', 'sub_default_grace_days') ?: 3),
            'roleid' => (int)($product->roleid ?? 0),
            'featured' => 0,
            'sortorder' => (int)($product->sortorder ?? 0),
            'status' => $planstatus,
        ];

        return self::save_plan($plandata);
    }

    /**
     * Resolve all visible Moodle courses covered by a plan's scope.
     *
     * @param \stdClass $plan
     * @return array Keyed by course id
     */
    public static function resolve_plan_courses(\stdClass $plan): array {
        global $DB;

        if ($plan->scope_type === 'all_courses') {
            return $DB->get_records_select(
                'course',
                'id <> :siteid AND visible = 1',
                ['siteid' => SITEID],
                'sortorder ASC',
                'id, fullname, shortname, category'
            );
        }

        $ids = json_decode((string)($plan->scope_ids ?? '[]'), true);
        if (!is_array($ids) || empty($ids)) {
            return [];
        }
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return [];
        }

        if ($plan->scope_type === 'courses') {
            list($insql, $params) = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
            $params['siteid'] = SITEID;
            return $DB->get_records_select(
                'course',
                "id {$insql} AND id <> :siteid AND visible = 1",
                $params,
                'sortorder ASC',
                'id, fullname, shortname, category'
            );
        }

        if ($plan->scope_type === 'categories') {
            // Include child subcategories cleanly.
            $allcatids = $ids;
            foreach ($ids as $catid) {
                $children = $DB->get_fieldset_select(
                    'course_categories',
                    'id',
                    $DB->sql_like('path', ':path'),
                    ['path' => "%/{$catid}/%"]
                );
                if ($children) {
                    $allcatids = array_merge($allcatids, array_map('intval', $children));
                }
            }
            $allcatids = array_values(array_unique($allcatids));
            list($insql, $params) = $DB->get_in_or_equal($allcatids, SQL_PARAMS_NAMED);
            $params['siteid'] = SITEID;
            return $DB->get_records_select(
                'course',
                "category {$insql} AND id <> :siteid AND visible = 1",
                $params,
                'sortorder ASC',
                'id, fullname, shortname, category'
            );
        }

        return [];
    }

    /**
     * Get the user's current active/trialing/past_due/cancelled (still unexpired) subscription.
     *
     * @param int $userid
     * @return \stdClass|false
     */
    public static function get_user_active_subscription(int $userid) {
        global $DB;
        $now = time();
        $sql = "SELECT * FROM {local_payid_subscriptions}
                 WHERE userid = :userid
                   AND status IN ('trialing', 'active', 'past_due', 'cancelled')
                   AND (current_period_end > :now1 OR grace_end > :now2)
              ORDER BY current_period_end DESC, id DESC";
        $subs = $DB->get_records_sql($sql, ['userid' => $userid, 'now1' => $now, 'now2' => $now], 0, 1);
        return $subs ? reset($subs) : false;
    }

    /**
     * Get the user's active global membership subscription (excluding product-linked plans).
     *
     * @param int $userid
     * @return \stdClass|false
     */
    public static function get_user_active_membership_subscription(int $userid) {
        global $DB;
        $now = time();
        $sql = "SELECT s.*
                  FROM {local_payid_subscriptions} s
                  JOIN {local_payid_plans} p ON p.id = s.planid
                 WHERE s.userid = :userid
                   AND p.status <> :prodlinked
                   AND s.status IN ('trialing', 'active', 'past_due', 'cancelled')
                   AND (s.current_period_end > :now1 OR s.grace_end > :now2)
              ORDER BY s.current_period_end DESC, s.id DESC";
        $subs = $DB->get_records_sql(
            $sql,
            ['userid' => $userid, 'prodlinked' => 'product_linked', 'now1' => $now, 'now2' => $now],
            0,
            1
        );
        return $subs ? reset($subs) : false;
    }

    /**
     * Get the user's active subscription for a specific plan (e.g. a product-linked plan).
     *
     * @param int $userid
     * @param int $planid
     * @return \stdClass|false
     */
    public static function get_user_active_subscription_for_plan(int $userid, int $planid) {
        global $DB;
        if ($planid <= 0) {
            return false;
        }
        $now = time();
        $sql = "SELECT * FROM {local_payid_subscriptions}
                 WHERE userid = :userid
                   AND planid = :planid
                   AND status IN ('trialing', 'active', 'past_due', 'cancelled')
                   AND (current_period_end > :now1 OR grace_end > :now2)
              ORDER BY current_period_end DESC, id DESC";
        $subs = $DB->get_records_sql(
            $sql,
            ['userid' => $userid, 'planid' => $planid, 'now1' => $now, 'now2' => $now],
            0,
            1
        );
        return $subs ? reset($subs) : false;
    }

    /**
     * Get all subscriptions for a user (with plan details).
     *
     * @param int $userid
     * @return array
     */
    public static function get_user_subscriptions(int $userid): array {
        global $DB;
        $subs = $DB->get_records('local_payid_subscriptions', ['userid' => $userid], 'timecreated DESC');
        foreach ($subs as $sub) {
            $sub->plan = self::get_plan((int)$sub->planid);
        }
        return $subs;
    }

    /**
     * Check if a user is eligible for a free trial on a specific plan.
     *
     * @param int $userid
     * @param \stdClass $plan
     * @return bool
     */
    public static function can_start_trial(int $userid, \stdClass $plan): bool {
        global $DB;
        if (!get_config('local_payid', 'sub_enable_trial')) {
            return false;
        }
        if ((int)$plan->trial_days <= 0) {
            return false;
        }
        if (self::get_user_active_subscription($userid)) {
            return false;
        }
        // Only 1 free trial per user per plan.
        return !$DB->record_exists('local_payid_subscriptions', [
            'userid' => $userid,
            'planid' => (int)$plan->id,
        ]);
    }

    /**
     * Start a free trial subscription and immediately enrol the user.
     *
     * @param int $userid
     * @param int $planid
     * @return \stdClass
     */
    public static function start_free_trial(int $userid, int $planid): \stdClass {
        global $DB;

        $plan = self::get_plan($planid);
        if (!$plan || !in_array($plan->status, ['active', 'product_linked'], true)) {
            throw new \moodle_exception('plannotfound', 'local_payid');
        }
        if (!self::can_start_trial($userid, $plan)) {
            throw new \moodle_exception('trialnoteligible', 'local_payid');
        }

        $now = time();
        $end = $now + ((int)$plan->trial_days * DAYSECS);

        $sub = (object)[
            'userid' => $userid,
            'planid' => $planid,
            'status' => 'trialing',
            'billing_mode' => 'managed',
            'gateway' => '',
            'gateway_sub_id' => null,
            'gateway_customer_id' => null,
            'current_period_start' => $now,
            'current_period_end' => $end,
            'grace_end' => $end,
            'cancel_at_period_end' => 0,
            'timecancelled' => 0,
            'last_orderid' => 0,
            'pending_renewal_orderid' => 0,
            'renewal_count' => 0,
            'auto_invoice' => 1,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $sub->id = (int)$DB->insert_record('local_payid_subscriptions', $sub);

        self::sync_user_subscription_enrolments($sub, $plan);
        self::log_event($sub->id, $userid, 'trial_started', "Trial {$plan->trial_days} days for {$plan->name}");

        return $sub;
    }

    /**
     * Calculate prorated credit when switching plans under the 'prorate' admin policy.
     *
     * @param \stdClass $existingsub
     * @param \stdClass $newplan
     * @return float Credit amount in currency
     */
    public static function calculate_proration_credit(\stdClass $existingsub, \stdClass $newplan): float {
        $now = time();
        if ((int)$existingsub->current_period_end <= $now || $existingsub->status === 'trialing') {
            return 0.0;
        }
        $oldplan = self::get_plan((int)$existingsub->planid);
        if (!$oldplan || (float)$oldplan->price <= 0) {
            return 0.0;
        }
        $totalsecs = max(1, (int)$existingsub->current_period_end - (int)$existingsub->current_period_start);
        $remaining = max(0, (int)$existingsub->current_period_end - $now);
        $ratio = min(1.0, $remaining / $totalsecs);
        $credit = round((float)$oldplan->price * $ratio, 2);
        return min($credit, (float)$newplan->price);
    }

    /**
     * Create a checkout order for a new subscription, renewal, or plan switch.
     *
     * @param int $userid
     * @param int $planid
     * @param string $couponcode
     * @param bool $isrenewal
     * @param int $existingsubid
     * @param string $billingmode 'managed' or 'autodebit'
     * @return \stdClass Order record
     */
    public static function create_subscription_order(
        int $userid,
        int $planid,
        string $couponcode = '',
        bool $isrenewal = false,
        int $existingsubid = 0,
        string $billingmode = 'managed'
    ): \stdClass {
        global $DB;

        $plan = self::get_plan($planid);
        if (!$plan || !in_array($plan->status, ['active', 'product_linked'], true)) {
            throw new \moodle_exception('plannotfound', 'local_payid');
        }
        if ((float)$plan->price > 0 && empty($plan->accountid)) {
            throw new \moodle_exception('noaccountconfigured', 'local_payid');
        }

        if ($existingsubid > 0) {
            $existingsub = $DB->get_record('local_payid_subscriptions', ['id' => $existingsubid, 'userid' => $userid]);
        } else if ($plan->status === 'product_linked') {
            $existingsub = self::get_user_active_subscription_for_plan($userid, $planid);
        } else {
            $existingsub = self::get_user_active_membership_subscription($userid);
        }

        $isswitch = ($existingsub && (int)$existingsub->planid !== $planid && !$isrenewal);
        $switchpolicy = (string)(get_config('local_payid', 'sub_switch_policy') ?: 'stack');

        $subtotal = (float)$plan->price;
        $discount = 0.0;
        $couponid = 0;

        if ($isswitch && $switchpolicy === 'prorate') {
            $discount += self::calculate_proration_credit($existingsub, $plan);
        }

        if ($couponcode !== '') {
            $virtualitem = (object)['id' => $planid, 'price' => max(0, $subtotal - $discount), 'quantity' => 1];
            $c = coupon_manager::validate_and_calculate($couponcode, $userid, [$virtualitem], max(0, $subtotal - $discount));
            if (!empty($c['valid'])) {
                $discount += (float)$c['discount'];
                $couponid = (int)$c['coupon']->id;
            }
        }

        $discount = min($subtotal, round($discount, 2));
        $net = max(0.0, $subtotal - $discount);
        $tax = catalog_manager::calculate_tax($net);

        $now = time();
        $expiryhours = max(1, (int)get_config('local_payid', 'orderexpiryhours') ?: 24);
        $ordertype = $isrenewal ? 'subscription_renewal' : ($isswitch ? 'subscription_switch' : 'subscription');

        $meta = "sub:{$planid}:" . ($existingsub ? (int)$existingsub->id : 0) . ":{$switchpolicy}:{$billingmode}";

        $transaction = $DB->start_delegated_transaction();
        $order = (object)[
            'order_number' => order_manager::generate_order_number(),
            'userid' => $userid,
            'accountid' => (int)$plan->accountid,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_rate' => $tax['rate'],
            'tax_amount' => $tax['amount'],
            'total_amount' => $tax['total'],
            'currency' => $plan->currency ?: 'IDR',
            'couponid' => $couponid,
            'order_type' => $ordertype,
            'seat_batch_id' => $meta,
            'buyer_company' => '',
            'buyer_npwp' => '',
            'affiliate_id' => affiliate_manager::resolve_affiliate_for_buyer($userid),
            'status' => 'pending',
            'paymentid' => 0,
            'gateway' => '',
            'notes' => "Subscription {$ordertype}: {$plan->name}",
            'timepaid' => 0,
            'timeexpired' => $now + ($expiryhours * HOURSECS),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $order->id = (int)$DB->insert_record('local_payid_orders', $order);

        $durationsecs = self::interval_to_seconds((int)$plan->billing_interval_count, (string)$plan->billing_interval);
        $DB->insert_record('local_payid_order_items', (object)[
            'orderid' => $order->id,
            'productid' => $planid,
            'product_name' => $plan->name . ' (' . self::format_interval((int)$plan->billing_interval_count, (string)$plan->billing_interval) . ')',
            'product_type' => 'subscription',
            'price' => $subtotal,
            'duration_seconds' => $durationsecs,
            'quantity' => 1,
        ]);

        if ($isrenewal && $existingsub) {
            $DB->set_field('local_payid_subscriptions', 'pending_renewal_orderid', $order->id, ['id' => $existingsub->id]);
        }

        $transaction->allow_commit();

        \local_payid\event\order_created::create([
            'objectid' => $order->id,
            'context' => \context_system::instance(),
            'userid' => $userid,
        ])->trigger();

        if ((float)$order->total_amount <= 0.0) {
            order_manager::deliver_order($order->id, 0, $userid, 'free');
            $order = $DB->get_record('local_payid_orders', ['id' => $order->id], '*', MUST_EXIST);
        }

        return $order;
    }

    /**
     * Activate, renew, or switch a subscription when its order is paid.
     * Called inside order_manager::deliver_order() transaction.
     *
     * @param \stdClass $order
     * @param string $gateway
     * @return array Enrolled course objects for notification
     */
    public static function activate_or_renew_from_order(\stdClass $order, string $gateway = ''): array {
        global $DB;

        $parts = explode(':', (string)($order->seat_batch_id ?? ''));
        $item = $DB->get_record('local_payid_order_items', ['orderid' => $order->id]);
        $planid = (count($parts) >= 2 && $parts[0] === 'sub') ? (int)$parts[1] : ($item ? (int)$item->productid : 0);
        $existingsubid = (count($parts) >= 3 && $parts[0] === 'sub') ? (int)$parts[2] : 0;
        $switchpolicy = (count($parts) >= 4 && $parts[0] === 'sub' && $parts[3] !== '')
            ? (string)$parts[3]
            : (string)(get_config('local_payid', 'sub_switch_policy') ?: 'stack');
        $billingmode = (count($parts) >= 5 && $parts[0] === 'sub' && $parts[4] !== '')
            ? (string)$parts[4]
            : 'managed';
        $plan = self::get_plan($planid);
        if (!$plan) {
            return [];
        }

        $now = time();
        $durationsecs = self::interval_to_seconds((int)$plan->billing_interval_count, (string)$plan->billing_interval);
        $gracesecs = max(0, (int)$plan->grace_days) * DAYSECS;

        if ($existingsubid > 0) {
            $sub = $DB->get_record('local_payid_subscriptions', ['id' => $existingsubid, 'userid' => (int)$order->userid]);
        } else if ($plan->status === 'product_linked') {
            $sub = self::get_user_active_subscription_for_plan((int)$order->userid, $planid);
        } else {
            $sub = self::get_user_active_membership_subscription((int)$order->userid);
        }

        if ($sub) {
            $oldplanid = (int)$sub->planid;
            $isswitch = ($oldplanid !== $planid);

            if ($isswitch && in_array($switchpolicy, ['prorate', 'immediate'], true)) {
                $newstart = $now;
                $newend = $now + $durationsecs;
            } else {
                // Default stacking: extend from current_period_end if still in the future.
                $base = ((int)$sub->current_period_end > $now) ? (int)$sub->current_period_end : $now;
                $newstart = ((int)$sub->current_period_end > $now) ? (int)$sub->current_period_start : $now;
                $newend = $base + $durationsecs;
            }

            $sub->planid = $planid;
            $sub->status = 'active';
            $sub->current_period_start = $newstart;
            $sub->current_period_end = $newend;
            $sub->grace_end = $newend + $gracesecs;
            $sub->cancel_at_period_end = 0;
            $sub->timecancelled = 0;
            $sub->last_orderid = (int)$order->id;
            $sub->pending_renewal_orderid = 0;
            $sub->renewal_count = (int)$sub->renewal_count + 1;
            if ($gateway !== '') {
                $sub->gateway = $gateway;
            }
            $sub->timemodified = $now;
            $DB->update_record('local_payid_subscriptions', $sub);

            $eventtype = $isswitch ? 'plan_switched' : 'renewed';
            self::log_event($sub->id, (int)$order->userid, $eventtype, "Order {$order->order_number}, plan {$plan->name}");
        } else {
            $newend = $now + $durationsecs;
            $sub = (object)[
                'userid' => (int)$order->userid,
                'planid' => $planid,
                'status' => 'active',
                'billing_mode' => $billingmode,
                'gateway' => $gateway,
                'gateway_sub_id' => null,
                'gateway_customer_id' => null,
                'current_period_start' => $now,
                'current_period_end' => $newend,
                'grace_end' => $newend + $gracesecs,
                'cancel_at_period_end' => 0,
                'timecancelled' => 0,
                'last_orderid' => (int)$order->id,
                'pending_renewal_orderid' => 0,
                'renewal_count' => 0,
                'auto_invoice' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $sub->id = (int)$DB->insert_record('local_payid_subscriptions', $sub);
            self::log_event($sub->id, (int)$order->userid, 'created', "Order {$order->order_number}, plan {$plan->name}");
        }

        return self::sync_user_subscription_enrolments($sub, $plan, (int)$order->id);
    }

    /**
     * Synchronize Moodle course enrolments for an active subscription.
     *
     * @param \stdClass $sub
     * @param \stdClass|null $plan
     * @param int $orderid
     * @return array Enrolled course objects
     */
    public static function sync_user_subscription_enrolments(\stdClass $sub, ?\stdClass $plan = null, int $orderid = 0): array {
        global $DB;

        if (!$plan) {
            $plan = self::get_plan((int)$sub->planid);
        }
        if (!$plan) {
            return [];
        }

        /** @var \enrol_payid_plugin $enrolplugin */
        $enrolplugin = enrol_get_plugin('payid');
        if (!$enrolplugin) {
            return [];
        }

        $courses = self::resolve_plan_courses($plan);
        $roleid = !empty($plan->roleid) ? (int)$plan->roleid : null;
        $targetend = max((int)$sub->current_period_end, (int)$sub->grace_end);
        $now = time();
        $enrolled = [];

        foreach ($courses as $course) {
            $res = $enrolplugin->set_subscription_enrolment(
                (int)$course->id,
                (int)$sub->userid,
                $targetend,
                $roleid
            );

            $DB->insert_record('local_payid_enrol_logs', (object)[
                'orderid' => $orderid,
                'voucherid' => 0,
                'userid' => (int)$sub->userid,
                'courseid' => (int)$course->id,
                'timestart' => $res['timestart'],
                'timeend' => $res['timeend'],
                'action' => 'sub_' . $res['action'],
                'timecreated' => $now,
            ]);

            $cobj = clone $course;
            $cobj->timeend = $res['timeend'];
            $enrolled[$course->id] = $cobj;
        }

        return $enrolled;
    }

    /**
     * Safely suspend enrolments for an expired subscription WITHOUT revoking
     * any course that the learner owns via a separate active order, voucher, or subscription.
     *
     * @param \stdClass $sub
     * @return int Number of courses suspended
     */
    public static function suspend_expired_subscription(\stdClass $sub): int {
        global $DB;

        $plan = self::get_plan((int)$sub->planid);
        if (!$plan) {
            return 0;
        }

        /** @var \enrol_payid_plugin $enrolplugin */
        $enrolplugin = enrol_get_plugin('payid');
        if (!$enrolplugin) {
            return 0;
        }

        $now = time();
        $userid = (int)$sub->userid;
        $courses = self::resolve_plan_courses($plan);
        $suspended = 0;

        // Check if user has another active subscription covering any courses.
        $othersubs = $DB->get_records_select(
            'local_payid_subscriptions',
            "userid = :userid AND id <> :subid AND status IN ('trialing', 'active', 'past_due') AND grace_end > :now",
            ['userid' => $userid, 'subid' => (int)$sub->id, 'now' => $now]
        );
        $protectedcourseids = [];
        foreach ($othersubs as $osub) {
            $oplan = self::get_plan((int)$osub->planid);
            if ($oplan) {
                foreach (self::resolve_plan_courses($oplan) as $oc) {
                    $protectedcourseids[(int)$oc->id] = true;
                }
            }
        }

        foreach ($courses as $course) {
            $cid = (int)$course->id;
            if (!empty($protectedcourseids[$cid])) {
                continue;
            }

            // Course Ownership Isolation: check if user owns this course via non-subscription purchase/voucher.
            $standalone = $DB->record_exists_select(
                'local_payid_enrol_logs',
                "userid = :userid AND courseid = :courseid AND action NOT LIKE 'sub_%' AND (timeend = 0 OR timeend > :now)",
                ['userid' => $userid, 'courseid' => $cid, 'now' => $now]
            );
            if ($standalone) {
                continue;
            }

            if ($enrolplugin->suspend_user_enrolment($cid, $userid)) {
                $suspended++;
            }
        }

        return $suspended;
    }

    /**
     * Cancel a subscription (default: keep access until current_period_end).
     *
     * @param int $subid
     * @param int $userid
     * @param bool $immediate
     * @return void
     */
    public static function cancel_subscription(int $subid, int $userid, bool $immediate = false): void {
        global $DB;

        $sub = $DB->get_record('local_payid_subscriptions', ['id' => $subid], '*', MUST_EXIST);
        $context = \context_system::instance();
        if ((int)$sub->userid !== $userid && !has_capability('local/payid:manageorders', $context, $userid)) {
            throw new \moodle_exception('nopermissions', 'error');
        }

        $plan = self::get_plan((int)$sub->planid);
        if ($plan && !empty($sub->gateway_sub_id)) {
            recurring_gateway::cancel_native_recurring($sub, $plan);
        }

        $now = time();
        $sub->cancel_at_period_end = 1;
        $sub->auto_invoice = 0;
        $sub->timecancelled = $now;
        $sub->status = $immediate ? 'expired' : 'cancelled';
        $sub->timemodified = $now;
        $DB->update_record('local_payid_subscriptions', $sub);

        if ($immediate) {
            self::suspend_expired_subscription($sub);
        }

        self::log_event($sub->id, (int)$sub->userid, $immediate ? 'expired' : 'cancelled', 'Cancelled by user ' . $userid);
    }

    /**
     * Auto-enrol all active/trialing subscribers of matching plans into a newly created/visible course.
     *
     * @param int $courseid
     * @return int Number of subscribers enrolled
     */
    public static function sync_new_course_to_subscribers(int $courseid): int {
        global $DB;

        if ($courseid <= SITEID) {
            return 0;
        }
        $course = $DB->get_record('course', ['id' => $courseid, 'visible' => 1]);
        if (!$course) {
            return 0;
        }

        $plans = $DB->get_records('local_payid_plans', ['status' => 'active', 'auto_enroll_new' => 1]);
        if (empty($plans)) {
            return 0;
        }

        /** @var \enrol_payid_plugin $enrolplugin */
        $enrolplugin = enrol_get_plugin('payid');
        if (!$enrolplugin) {
            return 0;
        }

        $now = time();
        $count = 0;
        foreach ($plans as $plan) {
            $courses = self::resolve_plan_courses($plan);
            if (!isset($courses[$courseid])) {
                continue;
            }
            $subs = $DB->get_records_select(
                'local_payid_subscriptions',
                "planid = :planid AND status IN ('trialing', 'active') AND current_period_end > :now",
                ['planid' => (int)$plan->id, 'now' => $now]
            );
            foreach ($subs as $sub) {
                $targetend = max((int)$sub->current_period_end, (int)$sub->grace_end);
                $roleid = !empty($plan->roleid) ? (int)$plan->roleid : null;
                $enrolplugin->set_subscription_enrolment($courseid, (int)$sub->userid, $targetend, $roleid);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Compute MRR and live subscription KPI stats for Admin dashboard.
     *
     * @return array
     */
    public static function get_admin_stats(): array {
        global $DB;

        $active = $DB->get_records_select('local_payid_subscriptions', "status IN ('active', 'past_due')");
        $mrr = 0.0;
        $plans = [];
        foreach ($active as $sub) {
            if (!isset($plans[$sub->planid])) {
                $plans[$sub->planid] = $DB->get_record('local_payid_plans', ['id' => $sub->planid]);
            }
            $p = $plans[$sub->planid];
            if ($p && (float)$p->price > 0) {
                $days = max(1, self::interval_to_seconds((int)$p->billing_interval_count, (string)$p->billing_interval) / DAYSECS);
                $mrr += ((float)$p->price / $days) * 30.0;
            }
        }

        return [
            'mrr' => round($mrr, 2),
            'active_count' => $DB->count_records('local_payid_subscriptions', ['status' => 'active']),
            'trialing_count' => $DB->count_records('local_payid_subscriptions', ['status' => 'trialing']),
            'past_due_count' => $DB->count_records('local_payid_subscriptions', ['status' => 'past_due']),
            'cancelled_count' => $DB->count_records('local_payid_subscriptions', ['status' => 'cancelled']),
            'expired_count' => $DB->count_records('local_payid_subscriptions', ['status' => 'expired']),
        ];
    }

    /**
     * Record a subscription lifecycle audit event.
     *
     * @param int $subid
     * @param int $userid
     * @param string $eventtype
     * @param string $details
     */
    public static function log_event(int $subid, int $userid, string $eventtype, string $details = ''): void {
        global $DB;
        $DB->insert_record('local_payid_sub_events', (object)[
            'subscriptionid' => $subid,
            'userid' => $userid,
            'event_type' => $eventtype,
            'details' => $details,
            'timecreated' => time(),
        ]);
    }
}
