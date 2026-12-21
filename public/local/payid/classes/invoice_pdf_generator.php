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
 * Reusable TCPDF Invoice Generator for downloads and email attachments.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/pdflib.php');

/**
 * Generates clean A4 PDF invoices using Moodle's bundled TCPDF library.
 */
class invoice_pdf_generator {

    /**
     * Build a TCPDF instance for the given order.
     *
     * @param \stdClass $order Full order object (with ->items)
     * @return \pdf
     */
    public static function build_pdf(\stdClass $order): \pdf {
        global $DB, $SITE;

        if (!isset($order->items)) {
            $order = order_manager::get_order((int)$order->id);
        }

        $buyer = $DB->get_record('user', ['id' => $order->userid], '*', MUST_EXIST);
        $companyname = get_config('local_payid', 'companyname') ?: $SITE->fullname;
        $companyaddress = get_config('local_payid', 'companyaddress') ?: '';
        $taxlabel = get_config('local_payid', 'tax_label') ?: 'PPN';

        $pdf = new \pdf('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('PayID Commerce');
        $pdf->SetAuthor($companyname);
        $pdf->SetTitle('Invoice ' . $order->order_number);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        $statuslabel = get_string('status_' . $order->status, 'local_payid');
        $statuscolor = ($order->status === 'paid') ? '#198754' : '#b45309';

        $rows = '';
        foreach ($order->items as $item) {
            $rows .= '<tr>
                <td style="border:1px solid #dee2e6;padding:6px;">' . s($item->product_name) . '</td>
                <td style="border:1px solid #dee2e6;padding:6px;text-align:center;">' . (int)$item->quantity . '</td>
                <td style="border:1px solid #dee2e6;padding:6px;text-align:right;">' .
                    s(catalog_manager::format_idr((float)$item->price * (int)$item->quantity, $order->currency)) .
                '</td>
            </tr>';
        }

        $b2bhtml = '';
        if (!empty($order->buyer_company)) {
            $b2bhtml .= '<br>' . s($order->buyer_company);
        }
        if (!empty($order->buyer_npwp)) {
            $b2bhtml .= '<br>NPWP: ' . s($order->buyer_npwp);
        }

        $taxrow = '';
        if (!empty($order->tax_amount) && (float)$order->tax_amount > 0) {
            $taxrow = '<tr><td colspan="2" style="text-align:right;padding:4px;">' . s($taxlabel) . ' (' .
                rtrim(rtrim(number_format((float)$order->tax_rate, 2), '0'), '.') . '%):</td>
                <td style="text-align:right;padding:4px;">' . s(catalog_manager::format_idr((float)$order->tax_amount, $order->currency)) . '</td></tr>';
        }

        $discountrow = '';
        if ((float)$order->discount_amount > 0) {
            $discountrow = '<tr><td colspan="2" style="text-align:right;padding:4px;color:#198754;">' .
                s(get_string('discount', 'local_payid')) . ':</td>
                <td style="text-align:right;padding:4px;color:#198754;">- ' .
                s(catalog_manager::format_idr((float)$order->discount_amount, $order->currency)) . '</td></tr>';
        }

        $html = '
<table width="100%" cellpadding="4">
  <tr>
    <td width="60%">
      <h2 style="margin:0;color:#0d6efd;">' . s($companyname) . '</h2>
      <span style="color:#6c757d;font-size:9pt;">' . nl2br(s($companyaddress)) . '</span>
    </td>
    <td width="40%" align="right">
      <h2 style="margin:0;">INVOICE</h2>
      <strong>#' . s($order->order_number) . '</strong><br>
      <span style="font-size:9pt;color:#6c757d;">' . s(userdate($order->timecreated)) . '</span><br>
      <span style="font-weight:bold;color:' . $statuscolor . ';">' . s(strtoupper($statuslabel)) . '</span>
    </td>
  </tr>
</table>
<hr>
<table width="100%" cellpadding="4">
  <tr>
    <td width="60%">
      <strong>' . s(get_string('billedto', 'local_payid')) . ':</strong><br>
      ' . s(fullname($buyer)) . '<br>
      ' . s($buyer->email) . $b2bhtml . '
    </td>
    <td width="40%" align="right">
      ' . ($order->gateway ? '<strong>' . s(get_string('gateway', 'local_payid')) . ':</strong> ' . s(strtoupper($order->gateway)) . '<br>' : '') . '
      ' . ($order->timepaid ? '<strong>' . s(get_string('paidat', 'local_payid')) . ':</strong> ' . s(userdate($order->timepaid)) : '') . '
    </td>
  </tr>
</table>
<br><br>
<table width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse;">
  <thead>
    <tr style="background-color:#f8f9fa;font-weight:bold;">
      <th width="60%" style="border:1px solid #dee2e6;text-align:left;">' . s(get_string('product', 'local_payid')) . '</th>
      <th width="15%" style="border:1px solid #dee2e6;text-align:center;">Qty</th>
      <th width="25%" style="border:1px solid #dee2e6;text-align:right;">' . s(get_string('price', 'local_payid')) . '</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>
<br>
<table width="100%" cellpadding="4">
  <tr>
    <td colspan="2" width="75%" style="text-align:right;padding:4px;">' . s(get_string('subtotal', 'local_payid')) . ':</td>
    <td width="25%" style="text-align:right;padding:4px;">' . s(catalog_manager::format_idr((float)$order->subtotal, $order->currency)) . '</td>
  </tr>
  ' . $discountrow . $taxrow . '
  <tr>
    <td colspan="2" style="text-align:right;padding:6px;font-size:12pt;font-weight:bold;border-top:1px solid #212529;">' . s(get_string('total', 'local_payid')) . ':</td>
    <td style="text-align:right;padding:6px;font-size:12pt;font-weight:bold;border-top:1px solid #212529;color:#0d6efd;">' . s(catalog_manager::format_idr((float)$order->total_amount, $order->currency)) . '</td>
  </tr>
</table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf;
    }

    /**
     * Save invoice PDF to a temporary file and return its path + filename (for email attachment).
     *
     * @param \stdClass $order
     * @return array{filepath: string, filename: string}
     */
    public static function save_temp_pdf(\stdClass $order): array {
        $filename = 'Invoice-' . preg_replace('/[^A-Za-z0-9\-_]/', '', $order->order_number) . '.pdf';
        $tempdir = make_request_directory();
        $filepath = $tempdir . '/' . $filename;
        $pdf = self::build_pdf($order);
        $pdf->Output($filepath, 'F');
        return ['filepath' => $filepath, 'filename' => $filename];
    }
}
