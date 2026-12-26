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
 * Admin Subscription Plans management page for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\subscription_manager;
use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:manageproducts', $context);

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$editid = optional_param('id', 0, PARAM_INT);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/admin_plans.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('admin_plans', 'local_payid'));
$PAGE->set_heading(get_string('admin_plans', 'local_payid'));

if ($action === 'save' && confirm_sesskey()) {
    $scopetype = required_param('scope_type', PARAM_ALPHANUMEXT);
    $scopeids = [];
    if ($scopetype === 'categories') {
        $scopeids = optional_param_array('scope_categories', [], PARAM_INT);
    } else if ($scopetype === 'courses') {
        $scopeids = optional_param_array('scope_courses', [], PARAM_INT);
    }

    $data = (object)[
        'id' => optional_param('id', 0, PARAM_INT),
        'code' => optional_param('code', '', PARAM_ALPHANUMEXT),
        'name' => required_param('name', PARAM_TEXT),
        'description' => optional_param('description', '', PARAM_RAW),
        'description_id' => optional_param('description_id', '', PARAM_RAW),
        'scope_type' => $scopetype,
        'scope_ids' => $scopeids,
        'auto_enroll_new' => optional_param('auto_enroll_new', 0, PARAM_INT),
        'price' => optional_param('price', 0, PARAM_FLOAT),
        'compare_price' => optional_param('compare_price', 0, PARAM_FLOAT),
        'currency' => optional_param('currency', 'IDR', PARAM_ALPHA),
        'accountid' => optional_param('accountid', 0, PARAM_INT),
        'billing_interval' => optional_param('billing_interval', 'month', PARAM_ALPHA),
        'billing_interval_count' => optional_param('billing_interval_count', 1, PARAM_INT),
        'trial_days' => optional_param('trial_days', 0, PARAM_INT),
        'grace_days' => optional_param('grace_days', 3, PARAM_INT),
        'featured' => optional_param('featured', 0, PARAM_INT),
        'sortorder' => optional_param('sortorder', 0, PARAM_INT),
        'status' => optional_param('status', 'active', PARAM_ALPHA),
    ];
    $savedid = subscription_manager::save_plan($data);
    if (optional_param('remove_image', 0, PARAM_INT)) {
        subscription_manager::delete_plan_image($savedid);
    }
    if (!empty($_FILES['planimage']['tmp_name'])) {
        subscription_manager::save_plan_image($savedid, $_FILES['planimage']);
    }
    redirect(new moodle_url('/local/payid/admin_plans.php'), get_string('plansaved', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'archive' && $editid > 0 && confirm_sesskey()) {
    $DB->set_field('local_payid_plans', 'status', 'archived', ['id' => $editid]);
    redirect(new moodle_url('/local/payid/admin_plans.php'), get_string('planarchived', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
}

$editing = ($editid > 0) ? $DB->get_record('local_payid_plans', ['id' => $editid]) : null;
$editingimage = $editing ? subscription_manager::get_plan_image_url((int)$editing->id) : '';
$selectedscope = $editing ? (json_decode((string)$editing->scope_ids, true) ?: []) : [];

$accounts = $DB->get_records('payment_accounts', ['archived' => 0], 'name ASC');
$categories = $DB->get_records('course_categories', null, 'sortorder ASC', 'id, name');
$courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname ASC', 'id, fullname, shortname');
$plans = subscription_manager::get_all_plans();

echo $OUTPUT->header();

echo '<div class="d-flex justify-content-end gap-2 mb-3">';
echo '<a href="' . (new moodle_url('/local/payid/plans.php'))->out(false) . '" class="btn btn-outline-primary btn-sm">'
    . get_string('viewpublicplans', 'local_payid') . '</a>';
echo '<a href="' . (new moodle_url('/local/payid/admin_subscriptions.php'))->out(false) . '" class="btn btn-primary btn-sm">'
    . get_string('admin_subscriptions', 'local_payid') . '</a>';
echo '</div>';

// Plan Create / Edit Form.
echo '<div class="card shadow-sm border-0 rounded-4 mb-4"><div class="card-body p-4">';
echo '<h5 class="fw-bold mb-3">' . ($editing ? get_string('editplan', 'local_payid') : get_string('createplan', 'local_payid')) . '</h5>';
echo '<form method="post" enctype="multipart/form-data" action="' . (new moodle_url('/local/payid/admin_plans.php'))->out(false) . '">';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
echo '<input type="hidden" name="action" value="save">';
echo '<input type="hidden" name="id" value="' . ($editing ? (int)$editing->id : 0) . '">';

echo '<div class="row g-3">';
echo '<div class="col-md-5"><label class="form-label fw-semibold">' . get_string('planname', 'local_payid') . '</label>';
echo '<input type="text" name="name" class="form-control" required value="' . s($editing->name ?? '') . '" placeholder="All-Access Monthly Pass"></div>';

echo '<div class="col-md-3"><label class="form-label fw-semibold">' . get_string('plancode', 'local_payid') . '</label>';
echo '<input type="text" name="code" class="form-control" value="' . s($editing->code ?? '') . '" placeholder="PRO-MONTHLY"></div>';

echo '<div class="col-md-4"><label class="form-label fw-semibold">' . get_string('paymentaccount', 'local_payid') . '</label>';
echo '<select name="accountid" class="form-select"><option value="0">-- ' . get_string('choose') . ' --</option>';
foreach ($accounts as $acc) {
    $sel = ($editing && (int)$editing->accountid === (int)$acc->id) ? ' selected' : '';
    echo '<option value="' . (int)$acc->id . '"' . $sel . '>' . s($acc->name) . '</option>';
}
echo '</select></div>';

echo '<div class="col-md-3"><label class="form-label fw-semibold">' . get_string('price', 'local_payid') . ' (IDR)</label>';
echo '<input type="number" step="100" min="0" name="price" class="form-control" required value="' . ($editing ? (float)$editing->price : 149000) . '"></div>';

echo '<div class="col-md-3"><label class="form-label fw-semibold">' . get_string('compareprice', 'local_payid') . '</label>';
echo '<input type="number" step="100" min="0" name="compare_price" class="form-control" value="' . ($editing && $editing->compare_price ? (float)$editing->compare_price : '') . '"></div>';

echo '<div class="col-md-3"><label class="form-label fw-semibold">' . get_string('billinginterval', 'local_payid') . '</label>';
echo '<div class="input-group">';
echo '<input type="number" min="1" name="billing_interval_count" class="form-control" value="' . ($editing ? (int)$editing->billing_interval_count : 1) . '">';
echo '<select name="billing_interval" class="form-select">';
foreach (['day', 'week', 'month', 'year'] as $u) {
    $sel = (($editing->billing_interval ?? 'month') === $u) ? ' selected' : '';
    echo '<option value="' . $u . '"' . $sel . '>' . get_string('unit_' . $u, 'local_payid') . '</option>';
}
echo '</select></div></div>';

echo '<div class="col-md-3"><label class="form-label fw-semibold">' . get_string('status') . '</label>';
echo '<select name="status" class="form-select">';
foreach (['active', 'draft', 'archived'] as $st) {
    $sel = (($editing->status ?? 'active') === $st) ? ' selected' : '';
    echo '<option value="' . $st . '"' . $sel . '>' . ucfirst($st) . '</option>';
}
echo '</select></div>';

echo '<div class="col-md-4"><label class="form-label fw-semibold">' . get_string('planscope', 'local_payid') . '</label>';
echo '<select name="scope_type" id="payid-scope-type" class="form-select">';
foreach (['all_courses', 'categories', 'courses'] as $sc) {
    $sel = (($editing->scope_type ?? 'all_courses') === $sc) ? ' selected' : '';
    echo '<option value="' . $sc . '"' . $sel . '>' . get_string('scope_' . $sc, 'local_payid') . '</option>';
}
echo '</select></div>';

echo '<div class="col-md-2"><label class="form-label fw-semibold">' . get_string('trialdays', 'local_payid') . '</label>';
echo '<input type="number" min="0" name="trial_days" class="form-control" value="' . ($editing ? (int)$editing->trial_days : 0) . '"></div>';

echo '<div class="col-md-2"><label class="form-label fw-semibold">' . get_string('gracedays', 'local_payid') . '</label>';
echo '<input type="number" min="0" name="grace_days" class="form-control" value="' . ($editing ? (int)$editing->grace_days : 3) . '"></div>';

echo '<div class="col-md-2"><label class="form-label fw-semibold">' . get_string('sortorder', 'local_payid') . '</label>';
echo '<input type="number" name="sortorder" class="form-control" value="' . ($editing ? (int)$editing->sortorder : 0) . '"></div>';

echo '<div class="col-md-2 d-flex flex-column justify-content-end gap-1">';
$autochecked = (!$editing || !empty($editing->auto_enroll_new)) ? ' checked' : '';
$featchecked = ($editing && !empty($editing->featured)) ? ' checked' : '';
echo '<div class="form-check"><input class="form-check-input" type="checkbox" name="auto_enroll_new" value="1" id="autoenrol"' . $autochecked . '><label class="form-check-label small" for="autoenrol">' . get_string('autoenrollnew', 'local_payid') . '</label></div>';
echo '<div class="form-check"><input class="form-check-input" type="checkbox" name="featured" value="1" id="featured"' . $featchecked . '><label class="form-check-label small" for="featured">' . get_string('featuredplan', 'local_payid') . '</label></div>';
echo '</div>';

echo '<div class="col-md-6"><label class="form-label fw-semibold">' . get_string('scopecategories', 'local_payid') . '</label>';
echo '<select name="scope_categories[]" class="form-select" multiple size="4">';
foreach ($categories as $cat) {
    $sel = (($editing->scope_type ?? '') === 'categories' && in_array((int)$cat->id, $selectedscope, true)) ? ' selected' : '';
    echo '<option value="' . (int)$cat->id . '"' . $sel . '>' . format_string($cat->name) . '</option>';
}
echo '</select></div>';

echo '<div class="col-md-6"><label class="form-label fw-semibold">' . get_string('scopecourses', 'local_payid') . '</label>';
echo '<select name="scope_courses[]" class="form-select" multiple size="4">';
foreach ($courses as $c) {
    $sel = (($editing->scope_type ?? '') === 'courses' && in_array((int)$c->id, $selectedscope, true)) ? ' selected' : '';
    echo '<option value="' . (int)$c->id . '"' . $sel . '>' . format_string($c->fullname) . ' (' . s($c->shortname) . ')</option>';
}
echo '</select></div>';

echo '<div class="col-md-6"><label class="form-label fw-semibold">' . get_string('description_en', 'local_payid') . '</label>';
echo '<textarea name="description" class="form-control" rows="3">' . s($editing->description ?? '') . '</textarea></div>';

echo '<div class="col-md-6"><label class="form-label fw-semibold">' . get_string('description_id', 'local_payid') . '</label>';
echo '<textarea name="description_id" class="form-control" rows="3">' . s($editing->description_id ?? '') . '</textarea></div>';

echo '<div class="col-md-6"><label class="form-label fw-semibold">' . get_string('planimage', 'local_payid') . '</label>';
echo '<input type="file" name="planimage" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif">';
echo '<div class="form-text">' . get_string('planimage_help', 'local_payid') . '</div>';
if ($editingimage !== '') {
    echo '<div class="d-flex align-items-center gap-3 mt-2">';
    echo '<img src="' . s($editingimage) . '" alt="" style="height:56px;width:96px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">';
    echo '<div class="form-check"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeimg">'
        . '<label class="form-check-label small text-danger" for="removeimg">' . get_string('removeimage', 'local_payid') . '</label></div>';
    echo '</div>';
}
echo '</div>';

echo '</div>';
echo '<div class="mt-3 d-flex gap-2">';
echo '<button type="submit" class="btn btn-primary px-4">' . get_string('savechanges') . '</button>';
if ($editing) {
    echo '<a href="' . (new moodle_url('/local/payid/admin_plans.php'))->out(false) . '" class="btn btn-outline-secondary">' . get_string('cancel') . '</a>';
}
echo '</div></form></div></div>';

// Plans Table.
echo '<div class="card shadow-sm border-0 rounded-4"><div class="card-body p-0"><div class="table-responsive">';
echo '<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr>';
echo '<th>' . get_string('planname', 'local_payid') . '</th>';
echo '<th>' . get_string('price', 'local_payid') . '</th>';
echo '<th>' . get_string('planscope', 'local_payid') . '</th>';
echo '<th>' . get_string('trialdays', 'local_payid') . ' / ' . get_string('gracedays', 'local_payid') . '</th>';
echo '<th>' . get_string('status') . '</th>';
echo '<th class="text-end">' . get_string('actions') . '</th>';
echo '</tr></thead><tbody>';

if (empty($plans)) {
    echo '<tr><td colspan="6" class="text-center text-muted py-4">' . get_string('noplansyet', 'local_payid') . '</td></tr>';
} else {
    foreach ($plans as $p) {
        $badge = ($p->status === 'active') ? 'bg-success' : (($p->status === 'draft') ? 'bg-warning text-dark' : 'bg-secondary');
        $feat = !empty($p->featured) ? ' <span class="badge bg-info text-dark">BEST VALUE</span>' : '';
        echo '<tr>';
        echo '<td><div class="d-flex align-items-center gap-2">';
        if (!empty($p->imageurl)) {
            echo '<img src="' . s($p->imageurl) . '" alt="" style="width:52px;height:34px;object-fit:cover;border-radius:6px;flex-shrink:0;">';
        }
        echo '<div><strong>' . format_string($p->name) . '</strong>' . $feat . '<div class="small text-muted">' . s($p->code) . '</div></div></div></td>';
        echo '<td><strong>' . catalog_manager::format_idr((float)$p->price, $p->currency) . '</strong> <span class="small text-muted">'
            . subscription_manager::format_interval((int)$p->billing_interval_count, (string)$p->billing_interval) . '</span></td>';
        echo '<td>' . get_string('scope_' . $p->scope_type, 'local_payid') . ' <span class="badge bg-light text-dark border">' . (int)$p->coursecount . ' ' . get_string('courses') . '</span></td>';
        echo '<td class="small">' . (int)$p->trial_days . 'd / ' . (int)$p->grace_days . 'd</td>';
        echo '<td><span class="badge ' . $badge . '">' . s($p->status) . '</span></td>';
        echo '<td class="text-end">';
        echo '<a href="' . (new moodle_url('/local/payid/admin_plans.php', ['id' => $p->id]))->out(false) . '" class="btn btn-sm btn-outline-primary me-1">' . get_string('edit') . '</a>';
        if ($p->status !== 'archived') {
            echo '<a href="' . (new moodle_url('/local/payid/admin_plans.php', ['action' => 'archive', 'id' => $p->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-sm btn-outline-danger">' . get_string('archive', 'local_payid') . '</a>';
        }
        echo '</td></tr>';
    }
}
echo '</tbody></table></div></div></div>';

echo $OUTPUT->footer();
