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
 * Downloadable PDF Invoice endpoint using invoice_pdf_generator.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\invoice_pdf_generator;
use local_payid\order_manager;

require_login();
$id = required_param('id', PARAM_INT);
$order = order_manager::get_order($id);
$context = context_system::instance();

if (!$order || ((int)$order->userid !== (int)$USER->id && !has_capability('local/payid:viewreports', $context))) {
    throw new moodle_exception('ordernotfound', 'local_payid');
}

$pdf = invoice_pdf_generator::build_pdf($order);
$filename = 'Invoice-' . preg_replace('/[^A-Za-z0-9\-_]/', '', $order->order_number) . '.pdf';
$pdf->Output($filename, 'D');
exit;
