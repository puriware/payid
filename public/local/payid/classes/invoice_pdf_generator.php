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
 * Executive A4 TCPDF Invoice Generator for downloads and email attachments.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/pdflib.php');

/**
 * Generates modern, executive A4 PDF invoices using Moodle's bundled TCPDF library.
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
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AddPage();

        $ispaid = ($order->status === 'paid');
        $statuslabel = strtoupper(get_string('status_' . $order->status, 'local_payid'));
        $statusbg = $ispaid ? '#A7D654' : '#F5B942';
        $statustxt = '#182952';

        $rows = '';
        $idx = 0;
        foreach ($order->items as $item) {
            $rowbg = ($idx % 2 === 1) ? '#F8FAFC' : '#FFFFFF';
            $unitprice = catalog_manager::format_idr((float)$item->price, $order->currency);
            $linetotal = catalog_manager::format_idr((float)$item->price * (int)$item->quantity, $order->currency);
            $rows .= '<tr style="background-color:' . $rowbg . ';">
                <td width="52%" style="border-bottom:1px solid #E2E8F0;padding:8px 10px;color:#182952;"><strong>' . s($item->product_name) . '</strong></td>
                <td width="10%" style="border-bottom:1px solid #E2E8F0;padding:8px 6px;text-align:center;color:#475569;">' . (int)$item->quantity . '</td>
                <td width="19%" style="border-bottom:1px solid #E2E8F0;padding:8px 8px;text-align:right;color:#475569;">' . s($unitprice) . '</td>
                <td width="19%" style="border-bottom:1px solid #E2E8F0;padding:8px 10px;text-align:right;font-weight:bold;color:#182952;">' . s($linetotal) . '</td>
            </tr>';
            $idx++;
        }

        $b2bhtml = '';
        if (!empty($order->buyer_company)) {
            $b2bhtml .= '<br><span style="color:#182952;font-weight:bold;">' . s($order->buyer_company) . '</span>';
        }
        if (!empty($order->buyer_npwp)) {
            $b2bhtml .= '<br><span style="color:#64748B;">NPWP: ' . s($order->buyer_npwp) . '</span>';
        }

        $discountrow = '';
        if ((float)$order->discount_amount > 0) {
            $discountrow = '<tr>
                <td width="60%" style="padding:5px 10px;text-align:right;color:#15803D;font-size:9.5pt;">' . s(get_string('discount', 'local_payid')) . '</td>
                <td width="40%" style="padding:5px 10px;text-align:right;color:#15803D;font-weight:bold;font-size:9.5pt;">- ' .
                    s(catalog_manager::format_idr((float)$order->discount_amount, $order->currency)) . '</td>
            </tr>';
        }

        $taxrow = '';
        if (!empty($order->tax_amount) && (float)$order->tax_amount > 0) {
            $rate = rtrim(rtrim(number_format((float)$order->tax_rate, 2), '0'), '.');
            $taxrow = '<tr>
                <td width="60%" style="padding:5px 10px;text-align:right;color:#475569;font-size:9.5pt;">' . s($taxlabel) . ' (' . $rate . '%)</td>
                <td width="40%" style="padding:5px 10px;text-align:right;color:#182952;font-size:9.5pt;">' .
                    s(catalog_manager::format_idr((float)$order->tax_amount, $order->currency)) . '</td>
            </tr>';
        }

        $metahtml = '<strong>' . s(get_string('date')) . ':</strong> ' . s(userdate($order->timecreated, '%d %b %Y %H:%M')) . '<br>';
        if (!empty($order->gateway)) {
            $metahtml .= '<strong>' . s(get_string('gateway', 'local_payid')) . ':</strong> ' . s(strtoupper($order->gateway)) . '<br>';
        }
        if (!empty($order->timepaid)) {
            $metahtml .= '<strong>' . s(get_string('paidat', 'local_payid')) . ':</strong> ' . s(userdate($order->timepaid, '%d %b %Y %H:%M'));
        }

        $html = '
<table width="100%" cellspacing="0" cellpadding="12" style="background-color:#182952;color:#FFFFFF;">
  <tr>
    <td width="62%" style="vertical-align:middle;">
      <div style="font-size:16pt;font-weight:bold;color:#FFFFFF;">' . s($companyname) . '</div>
      ' . ($companyaddress ? '<div style="font-size:8.5pt;color:#CBD5E1;margin-top:4px;">' . nl2br(s($companyaddress)) . '</div>' : '') . '
    </td>
    <td width="38%" align="right" style="vertical-align:middle;">
      <div style="font-size:18pt;font-weight:bold;letter-spacing:1px;color:#13C2C2;">INVOICE</div>
      <div style="font-size:10pt;font-weight:bold;color:#FFFFFF;">#' . s($order->order_number) . '</div>
      <div style="margin-top:6px;">
        <span style="background-color:' . $statusbg . ';color:' . $statustxt . ';font-size:8pt;font-weight:bold;padding:3px 8px;">&nbsp;&nbsp;' . s($statuslabel) . '&nbsp;&nbsp;</span>
      </div>
    </td>
  </tr>
</table>
<table width="100%" cellspacing="0" cellpadding="0">
  <tr><td height="4" style="background-color:#13C2C2;font-size:1pt;line-height:4px;">&nbsp;</td></tr>
</table>
<br><br>
<table width="100%" cellspacing="0" cellpadding="10">
  <tr>
    <td width="54%" style="background-color:#F8FAFC;border-left:3px solid #13C2C2;vertical-align:top;font-size:9.5pt;color:#334155;">
      <div style="font-size:8pt;font-weight:bold;color:#64748B;text-transform:uppercase;">' . s(get_string('billedto', 'local_payid')) . '</div>
      <div style="font-size:11pt;font-weight:bold;color:#182952;margin-top:3px;">' . s(fullname($buyer)) . '</div>
      <div style="color:#475569;">' . s($buyer->email) . $b2bhtml . '</div>
    </td>
    <td width="4%">&nbsp;</td>
    <td width="42%" style="background-color:#FDF6E3;border-left:3px solid #D97236;vertical-align:top;font-size:9pt;color:#334155;">
      <div style="font-size:8pt;font-weight:bold;color:#9A3412;text-transform:uppercase;">' . s(get_string('orderstatus', 'local_payid')) . '</div>
      <div style="margin-top:4px;line-height:1.6;">' . $metahtml . '</div>
    </td>
  </tr>
</table>
<br><br>
<table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;font-size:9.5pt;">
  <thead>
    <tr style="background-color:#182952;color:#FFFFFF;font-weight:bold;">
      <th width="52%" style="text-align:left;padding:9px 10px;">' . s(get_string('product', 'local_payid')) . '</th>
      <th width="10%" style="text-align:center;padding:9px 6px;">Qty</th>
      <th width="19%" style="text-align:right;padding:9px 8px;">' . s(get_string('price', 'local_payid')) . '</th>
      <th width="19%" style="text-align:right;padding:9px 10px;">' . s(get_string('subtotal', 'local_payid')) . '</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>
<br>
<table width="100%" cellspacing="0" cellpadding="0">
  <tr>
    <td width="48%" style="vertical-align:bottom;font-size:8.5pt;color:#64748B;padding-right:10px;">
      ' . ($ispaid ? '<div style="color:#15803D;font-weight:bold;font-size:9pt;">&#10003; ' . s($statuslabel) . '</div>' : '') . '
      <div>' . s($companyname) . ' &bull; ' . s($order->order_number) . '</div>
    </td>
    <td width="52%">
      <table width="100%" cellspacing="0" cellpadding="5" style="background-color:#F8FAFC;border:1px solid #E2E8F0;">
        <tr>
          <td width="60%" style="padding:6px 10px;text-align:right;color:#475569;font-size:9.5pt;">' . s(get_string('subtotal', 'local_payid')) . '</td>
          <td width="40%" style="padding:6px 10px;text-align:right;color:#182952;font-weight:bold;font-size:9.5pt;">' . s(catalog_manager::format_idr((float)$order->subtotal, $order->currency)) . '</td>
        </tr>
        ' . $discountrow . $taxrow . '
        <tr style="background-color:#182952;color:#FFFFFF;">
          <td width="60%" style="padding:9px 10px;text-align:right;font-size:11pt;font-weight:bold;color:#FFFFFF;">' . s(get_string('total', 'local_payid')) . '</td>
          <td width="40%" style="padding:9px 10px;text-align:right;font-size:11pt;font-weight:bold;color:#F5B942;">' . s(catalog_manager::format_idr((float)$order->total_amount, $order->currency)) . '</td>
        </tr>
      </table>
    </td>
  </tr>
</table>
<br><br>
<div style="border-top:1px solid #E2E8F0;padding-top:8px;text-align:center;font-size:8pt;color:#94A3B8;">
  This invoice was generated electronically by ' . s($companyname) . ' and is valid without a physical signature.
</div>';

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
