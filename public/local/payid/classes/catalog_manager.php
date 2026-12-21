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
 * Catalog and Course Package (Bundle) manager for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages single-course products and multi-course packages/bundles.
 */
class catalog_manager {

    /**
     * Convert duration value and unit to seconds.
     *
     * @param int $value
     * @param string $unit day|week|month|year|lifetime
     * @return int 0 means lifetime
     */
    public static function duration_to_seconds(int $value, string $unit): int {
        if ($unit === 'lifetime' || $value <= 0) {
            return 0;
        }
        return match ($unit) {
            'day' => $value * DAYSECS,
            'week' => $value * WEEKSECS,
            'month' => $value * 30 * DAYSECS,
            'year' => $value * 365 * DAYSECS,
            default => 0,
        };
    }

    /**
     * Format duration into human-readable text.
     *
     * @param int $value
     * @param string $unit
     * @return string
     */
    public static function format_duration(int $value, string $unit): string {
        if ($unit === 'lifetime' || $value <= 0) {
            return get_string('duration_lifetime', 'local_payid');
        }
        $key = 'duration_' . $unit;
        if (get_string_manager()->string_exists($key, 'local_payid')) {
            return get_string($key, 'local_payid', $value);
        }
        return $value . ' ' . $unit;
    }

    /**
     * Format amount in Indonesian Rupiah (IDR).
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function format_idr(float $amount, string $currency = 'IDR'): string {
        if ($currency === 'IDR') {
            return 'Rp ' . number_format($amount, 0, ',', '.');
        }
        return $currency . ' ' . number_format($amount, 2, '.', ',');
    }

    /**
     * Get all active products visible in catalog (respecting sale_start/sale_end).
     *
     * @param string|null $type Optional filter: 'single' or 'bundle'
     * @param string $search Optional search term
     * @return array
     */
    public static function get_active_products(?string $type = null, string $search = ''): array {
        global $DB;

        $now = time();
        $params = ['status' => 'active', 'now1' => $now, 'now2' => $now];
        $where = "status = :status
                  AND (sale_start = 0 OR sale_start <= :now1)
                  AND (sale_end = 0 OR sale_end >= :now2)";

        if ($type === 'single' || $type === 'bundle') {
            $where .= " AND type = :type";
            $params['type'] = $type;
        }
        if ($search !== '') {
            $where .= " AND (" . $DB->sql_like('name', ':s1', false) . " OR " . $DB->sql_like('code', ':s2', false) . ")";
            $params['s1'] = '%' . $DB->sql_like_escape($search) . '%';
            $params['s2'] = '%' . $DB->sql_like_escape($search) . '%';
        }

        $products = $DB->get_records_select('local_payid_products', $where, $params, 'sortorder ASC, id DESC');
        foreach ($products as $product) {
            $product->courses = self::get_product_courses((int)$product->id);
        }
        return $products;
    }

    /**
     * Get active products (single or bundle) that include a given course.
     *
     * @param int $courseid
     * @return array
     */
    public static function get_active_products_for_course(int $courseid): array {
        global $DB;

        $now = time();
        $sql = "SELECT p.*
                  FROM {local_payid_products} p
                  JOIN {local_payid_prod_courses} pc ON pc.productid = p.id
                 WHERE pc.courseid = :courseid
                   AND p.status = :status
                   AND (p.sale_start = 0 OR p.sale_start <= :now1)
                   AND (p.sale_end = 0 OR p.sale_end >= :now2)
              ORDER BY p.type ASC, p.sortorder ASC, p.price ASC";
        $products = $DB->get_records_sql($sql, [
            'courseid' => $courseid,
            'status' => 'active',
            'now1' => $now,
            'now2' => $now,
        ]);
        foreach ($products as $product) {
            $product->courses = self::get_product_courses((int)$product->id);
        }
        return $products;
    }

    /**
     * Get single product with its attached courses.
     *
     * @param int $productid
     * @param int $strictness
     * @return \stdClass|false
     */
    public static function get_product(int $productid, int $strictness = IGNORE_MISSING) {
        global $DB;
        $product = $DB->get_record('local_payid_products', ['id' => $productid], '*', $strictness);
        if ($product) {
            $product->courses = self::get_product_courses((int)$product->id);
        }
        return $product;
    }

    /**
     * Get courses attached to a product.
     *
     * @param int $productid
     * @return array
     */
    public static function get_product_courses(int $productid): array {
        global $DB;
        $sql = "SELECT c.id, c.fullname, c.shortname, c.summary, c.summaryformat, pc.duration_override, pc.sortorder
                  FROM {local_payid_prod_courses} pc
                  JOIN {course} c ON c.id = pc.courseid
                 WHERE pc.productid = :productid
              ORDER BY pc.sortorder ASC, c.fullname ASC";
        return $DB->get_records_sql($sql, ['productid' => $productid]);
    }

    /**
     * Create or update a product and sync its course list.
     *
     * @param \stdClass $data
     * @param int[] $courseids
     * @return int Product ID
     */
    public static function save_product(\stdClass $data, array $courseids): int {
        global $DB;

        $now = time();
        $transaction = $DB->start_delegated_transaction();

        $record = new \stdClass();
        $record->code = strtoupper(trim($data->code));
        $record->name = trim($data->name);
        $record->description = $data->description ?? '';
        $record->descriptionformat = $data->descriptionformat ?? FORMAT_HTML;
        $record->type = (count($courseids) > 1) ? 'bundle' : ($data->type ?? 'single');
        $record->price = max(0, (float)$data->price);
        $record->compare_price = !empty($data->compare_price) ? (float)$data->compare_price : null;
        $record->currency = !empty($data->currency) ? strtoupper($data->currency) : 'IDR';
        $record->accountid = (int)($data->accountid ?? 0);
        $record->duration_value = max(0, (int)($data->duration_value ?? 0));
        $record->duration_unit = $data->duration_unit ?? 'lifetime';
        if ($record->duration_value === 0) {
            $record->duration_unit = 'lifetime';
        }
        $record->roleid = (int)($data->roleid ?? 0);
        $record->max_sales = max(0, (int)($data->max_sales ?? 0));
        $record->sale_start = (int)($data->sale_start ?? 0);
        $record->sale_end = (int)($data->sale_end ?? 0);
        $record->status = $data->status ?? 'active';
        $record->sortorder = (int)($data->sortorder ?? 0);
        $record->timemodified = $now;

        if (!empty($data->id)) {
            $record->id = (int)$data->id;
            $DB->update_record('local_payid_products', $record);
            $productid = $record->id;
        } else {
            $record->timecreated = $now;
            $productid = (int)$DB->insert_record('local_payid_products', $record);
        }

        // Sync attached courses.
        $DB->delete_records('local_payid_prod_courses', ['productid' => $productid]);
        $sort = 0;
        $enrolplugin = enrol_get_plugin('payid');
        foreach (array_unique(array_map('intval', $courseids)) as $courseid) {
            if ($courseid <= SITEID) {
                continue;
            }
            $DB->insert_record('local_payid_prod_courses', (object)[
                'productid' => $productid,
                'courseid' => $courseid,
                'duration_override' => 0,
                'sortorder' => $sort++,
            ]);
            // Ensure enrol_payid instance is enabled on each course in the product.
            if ($enrolplugin) {
                $enrolplugin->get_or_create_instance($courseid);
            }
        }

        $transaction->allow_commit();
        return $productid;
    }

    /**
     * Delete (or archive if already purchased) a product.
     *
     * @param int $productid
     */
    public static function delete_product(int $productid): void {
        global $DB;
        if ($DB->record_exists('local_payid_order_items', ['productid' => $productid])) {
            $DB->set_field('local_payid_products', 'status', 'archived', ['id' => $productid]);
            $DB->set_field('local_payid_products', 'timemodified', time(), ['id' => $productid]);
            return;
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('local_payid_cart', ['productid' => $productid]);
        $DB->delete_records('local_payid_prod_courses', ['productid' => $productid]);
        $DB->delete_records('local_payid_products', ['id' => $productid]);
        $transaction->allow_commit();
    }

    /**
     * Check if a product has reached its max_sales quota.
     *
     * @param \stdClass $product
     * @return bool
     */
    public static function is_sold_out(\stdClass $product): bool {
        global $DB;
        if ((int)$product->max_sales <= 0) {
            return false;
        }
        $sql = "SELECT COALESCE(SUM(oi.quantity), 0)
                  FROM {local_payid_order_items} oi
                  JOIN {local_payid_orders} o ON o.id = oi.orderid
                 WHERE oi.productid = :productid AND o.status = :status";
        $sold = (int)$DB->get_field_sql($sql, ['productid' => $product->id, 'status' => 'paid']);
        return $sold >= (int)$product->max_sales;
    }

    /**
     * Check whether a user currently has active (non-expired, non-suspended) enrolment in a course.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function user_has_active_course_access(int $userid, int $courseid): bool {
        global $DB;
        if ($userid <= 0 || $courseid <= SITEID) {
            return false;
        }
        $now = time();
        $sql = "SELECT 1
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid
                   AND e.courseid = :courseid
                   AND ue.status = :active
                   AND e.status = :enabled
                   AND (ue.timestart = 0 OR ue.timestart <= :now1)
                   AND (ue.timeend = 0 OR ue.timeend > :now2)";
        return $DB->record_exists_sql($sql, [
            'userid' => $userid,
            'courseid' => $courseid,
            'active' => ENROL_USER_ACTIVE,
            'enabled' => ENROL_INSTANCE_ENABLED,
            'now1' => $now,
            'now2' => $now,
        ]);
    }

    /**
     * Check whether a user already owns (has active access to all courses in) a product or package.
     *
     * @param int $userid
     * @param \stdClass $product
     * @return bool
     */
    public static function user_owns_product(int $userid, \stdClass $product): bool {
        if ($userid <= 0) {
            return false;
        }
        $courses = $product->courses ?? self::get_product_courses((int)$product->id);
        if (empty($courses)) {
            return false;
        }
        foreach ($courses as $course) {
            if (!self::user_has_active_course_access($userid, (int)$course->id)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Sanitize a CSV cell value to prevent spreadsheet formula injection (Excel/Calc DDE).
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_csv_cell($value): string {
        $str = (string)$value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Render consistent admin navigation tabs across all local_payid/manage pages.
     *
     * @param string $active Active tab key: dashboard|products|coupons|vouchers|orders
     * @return string HTML
     */
    public static function render_admin_tabs(string $active): string {
        $tabs = [
            'dashboard' => ['/local/payid/manage/dashboard.php', get_string('dashboard', 'local_payid')],
            'products' => ['/local/payid/manage/products.php', get_string('manageproducts', 'local_payid')],
            'coupons' => ['/local/payid/manage/coupons.php', get_string('managecoupons', 'local_payid')],
            'vouchers' => ['/local/payid/manage/vouchers.php', get_string('managevouchers', 'local_payid')],
            'orders' => ['/local/payid/manage/orders.php', get_string('manageorders', 'local_payid')],
        ];
        $html = \html_writer::start_div('d-flex flex-wrap gap-2 mb-4 pb-2 border-bottom');
        foreach ($tabs as $key => [$url, $label]) {
            $cls = ($key === $active) ? 'btn btn-primary btn-sm' : 'btn btn-outline-primary btn-sm';
            $html .= \html_writer::link(new \moodle_url($url), $label, ['class' => $cls]);
        }
        $html .= \html_writer::link(
            new \moodle_url('/payment/accounts.php'),
            get_string('paymentaccounts', 'payment'),
            ['class' => 'btn btn-outline-secondary btn-sm ms-auto']
        );
        $html .= \html_writer::end_div();
        return $html;
    }
}
