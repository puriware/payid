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
 * Admin Enrolment Vouchers Management & CSV Export.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:managevouchers', $context);

$batch = optional_param('batch', '', PARAM_ALPHANUMEXT);
$export = optional_param('export', '', PARAM_ALPHA);
$toggleid = optional_param('toggle', 0, PARAM_INT);
$deleteid = optional_param('delete', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

if ($toggleid > 0 && confirm_sesskey()) {
    $v = $DB->get_record('local_payid_vouchers', ['id' => $toggleid], '*', MUST_EXIST);
    $DB->set_field('local_payid_vouchers', 'enabled', $v->enabled ? 0 : 1, ['id' => $toggleid]);
    redirect(new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch])));
}

if ($deleteid > 0 && confirm_sesskey()) {
    $DB->delete_records('local_payid_voucher_uses', ['voucherid' => $deleteid]);
    $DB->delete_records('local_payid_vouchers', ['id' => $deleteid]);
    redirect(new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch])), get_string('voucherdeleted', 'local_payid'));
}

$params = [];
$where = '1=1';
if ($batch !== '') {
    $where .= ' AND batch_id = :batch';
    $params['batch'] = $batch;
}

$totalcount = $DB->count_records_select('local_payid_vouchers', $where, $params);

// CSV export (all matching rows, sanitized against formula injection).
if ($export === 'csv') {
    $allvouchers = $DB->get_records_select('local_payid_vouchers', $where, $params, 'id DESC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payid_vouchers_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Code', 'Batch ID', 'Product ID', 'Course ID', 'Duration', 'Used', 'Max Uses', 'Valid Until', 'Enabled', 'Notes']);
    foreach ($allvouchers as $v) {
        $dur = $v->duration_unit === 'product'
            ? 'Follow Product'
            : catalog_manager::format_duration((int)$v->duration_value, (string)$v->duration_unit);
        fputcsv($out, array_map([catalog_manager::class, 'sanitize_csv_cell'], [
            $v->code,
            $v->batch_id,
            $v->productid,
            $v->courseid,
            $dur,
            $v->used_count,
            $v->max_uses,
            $v->valid_until ? date('Y-m-d H:i', (int)$v->valid_until) : '',
            $v->enabled ? 'YES' : 'NO',
            $v->notes,
        ]));
    }
    fclose($out);
    exit;
}

$vouchers = $DB->get_records_select('local_payid_vouchers', $where, $params, 'id DESC', '*', $page * $perpage, $perpage);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch])));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('managevouchers', 'local_payid'));
$PAGE->set_heading(get_string('managevouchers', 'local_payid'));

echo $OUTPUT->header();

echo catalog_manager::render_admin_tabs('vouchers');

echo html_writer::start_div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3');
echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/manage/voucher_generate.php'), '+ ' . get_string('generatevouchers', 'local_payid'), ['class' => 'btn btn-success btn-sm']) . ' ' .
    html_writer::link(new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch, 'export' => 'csv'])), get_string('exportcsv', 'local_payid'), ['class' => 'btn btn-outline-primary btn-sm'])
);

// Batch filter.
$batches = $DB->get_fieldset_sql("SELECT DISTINCT batch_id FROM {local_payid_vouchers} WHERE batch_id IS NOT NULL ORDER BY batch_id DESC");
if (!empty($batches)) {
    $batchopts = ['' => get_string('allbatches', 'local_payid')];
    foreach ($batches as $b) {
        $batchopts[$b] = $b;
    }
    echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'd-flex gap-2']);
    echo html_writer::select($batchopts, 'batch', $batch, false, ['class' => 'form-select form-select-sm', 'style' => 'width:auto;']);
    echo html_writer::tag('button', get_string('filter'), ['type' => 'submit', 'class' => 'btn btn-outline-secondary btn-sm']);
    echo html_writer::end_tag('form');
}
echo html_writer::end_div();

if (empty($vouchers)) {
    echo $OUTPUT->notification(get_string('novouchers', 'local_payid'), 'info');
} else {
    $productsmap = $DB->get_records_menu('local_payid_products', null, '', 'id, name');
    $coursesmap = $DB->get_records_menu('course', null, '', 'id, fullname');

    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm align-middle';
    $table->head = [
        get_string('vouchercode', 'local_payid'),
        get_string('batch', 'local_payid'),
        get_string('target', 'local_payid'),
        get_string('accessduration', 'local_payid'),
        get_string('usage', 'local_payid'),
        get_string('validuntil', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($vouchers as $v) {
        $target = !empty($v->productid)
            ? (get_string('product', 'local_payid') . ': ' . ($productsmap[$v->productid] ?? '#' . $v->productid))
            : (get_string('course') . ': ' . ($coursesmap[$v->courseid] ?? '#' . $v->courseid));
        $dur = $v->duration_unit === 'product'
            ? get_string('unit_followproduct', 'local_payid')
            : catalog_manager::format_duration((int)$v->duration_value, (string)$v->duration_unit);
        $toggleurl = new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch, 'toggle' => $v->id, 'sesskey' => sesskey()]));
        $delurl = new moodle_url('/local/payid/manage/vouchers.php', array_filter(['batch' => $batch, 'delete' => $v->id, 'sesskey' => sesskey()]));

        $copybtn = html_writer::tag('button', get_string('copycode', 'local_payid'), [
            'type' => 'button',
            'class' => 'btn btn-outline-secondary btn-sm ms-1 py-0 px-1',
            'onclick' => 'navigator.clipboard.writeText(' . json_encode($v->code) . '); this.textContent=' . json_encode(get_string('copied', 'local_payid')) . ';',
        ]);

        $table->data[] = [
            html_writer::tag('code', s($v->code)) . $copybtn,
            html_writer::tag('small', s($v->batch_id ?: '-')),
            s($target),
            s($dur),
            $v->used_count . ' / ' . $v->max_uses,
            $v->valid_until ? userdate($v->valid_until) : '-',
            $v->enabled ? html_writer::span(get_string('enabled', 'local_payid'), 'badge bg-success') : html_writer::span(get_string('disabled'), 'badge bg-secondary'),
            html_writer::link($toggleurl, $v->enabled ? get_string('disable') : get_string('enable'), ['class' => 'btn btn-outline-warning btn-sm me-1']) .
            html_writer::link($delurl, get_string('delete'), [
                'class' => 'btn btn-outline-danger btn-sm',
                'onclick' => 'return confirm(' . json_encode(get_string('confirmdelete', 'local_payid')) . ');',
            ]),
        ];
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($totalcount, $page, $perpage, $PAGE->url);
}

echo $OUTPUT->footer();
