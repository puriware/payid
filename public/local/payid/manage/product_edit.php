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
 * Create / Edit Product or Course Package.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;
use local_payid\form\product_form;

require_login();
$context = context_system::instance();
require_capability('local/payid:manageproducts', $context);

$id = optional_param('id', 0, PARAM_INT);
$returnurl = new moodle_url('/local/payid/manage/products.php');

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/product_edit.php', ['id' => $id]));
$PAGE->set_pagelayout('admin');
$title = $id ? get_string('editproduct', 'local_payid') : get_string('addproduct', 'local_payid');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$mform = new product_form();

if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $mform->get_data()) {
    $data->description = $data->description_editor['text'] ?? '';
    $data->descriptionformat = $data->description_editor['format'] ?? FORMAT_HTML;
    $data->description_id = $data->description_id_editor['text'] ?? '';
    $productid = catalog_manager::save_product($data, $data->courseids ?? []);
    if (!empty($data->coverimage)) {
        file_save_draft_area_files(
            $data->coverimage,
            $context->id,
            'local_payid',
            'productimage',
            $productid,
            ['subdirs' => 0, 'maxfiles' => 1]
        );
    }
    redirect($returnurl, get_string('productsaved', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($id > 0) {
    $product = catalog_manager::get_product($id, MUST_EXIST);
    $product->description_editor = [
        'text' => $product->description,
        'format' => $product->descriptionformat,
    ];
    $product->description_id_editor = [
        'text' => $product->description_id ?? '',
        'format' => $product->descriptionformat,
    ];
    $product->courseids = array_keys($product->courses);
    $draftitemid = file_get_submitted_draft_itemid('coverimage');
    file_prepare_draft_area($draftitemid, $context->id, 'local_payid', 'productimage', $id, ['subdirs' => 0, 'maxfiles' => 1]);
    $product->coverimage = $draftitemid;
    $mform->set_data($product);
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
