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
     * Resolve the active site/theme logo stored_file (checks theme brandlogo, then core logo/logocompact).
     *
     * @return \stored_file|null
     */
    public static function resolve_logo_file(): ?\stored_file {
        global $CFG;

        $fs = get_file_storage();
        $syscontext = \context_system::instance();

        $candidates = [
            ['theme_' . ($CFG->theme ?? 'sciencemind'), 'brandlogo'],
            ['theme_sciencemind', 'brandlogo'],
            ['core_admin', 'logo'],
            ['core_admin', 'logocompact'],
        ];

        foreach ($candidates as [$component, $filearea]) {
            $files = $fs->get_area_files($syscontext->id, $component, $filearea, 0, 'itemid, filepath, filename', false);
            if (!empty($files)) {
                $file = reset($files);
                if (!$file->is_directory()) {
                    return $file;
                }
            }
        }
        return null;
    }

    /**
     * Resolve public URL of the active logo for HTML invoice rendering.
     *
     * @return string
     */
    public static function resolve_logo_url(): string {
        $file = self::resolve_logo_file();
        if (!$file) {
            return '';
        }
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
        $companyemail = trim((string)(get_config('local_payid', 'companyemail') ?: ''));
        $companyphone = trim((string)(get_config('local_payid', 'companyphone') ?: ''));
        $companycontacts = [];
        if ($companyemail !== '') {
            $companycontacts[] = 'Email: ' . s($companyemail);
        }
        if ($companyphone !== '') {
            $companycontacts[] = 'WA: ' . s($companyphone);
        }
        $companycontactline = implode(' &bull; ', $companycontacts);
        $taxlabel = get_config('local_payid', 'tax_label') ?: 'PPN';

        $pdf = new \pdf('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('PayID Commerce');
        $pdf->SetAuthor($companyname);
        $pdf->SetTitle('Invoice ' . $order->order_number);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 14, 15);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->AddPage();

        // Prepare logo metadata (rendered via native TCPDF ImageSVG/Image using '@' in-memory data to avoid path issues).
        $logofile = self::resolve_logo_file();
        $logoext = $logofile ? strtolower(pathinfo($logofile->get_filename(), PATHINFO_EXTENSION)) : '';
        $haslogo = ($logofile && in_array($logoext, ['png', 'jpg', 'jpeg', 'gif', 'svg'], true));
        $logospacer = $haslogo ? '<div style="height:13mm;line-height:13mm;">&nbsp;</div>' : '';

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
                <td width="52%" style="border-bottom:1px solid #E2E8F0;padding:9px 10px;color:#182952;font-family:helvetica;"><strong>' . s($item->product_name) . '</strong></td>
                <td width="10%" style="border-bottom:1px solid #E2E8F0;padding:9px 6px;text-align:center;color:#475569;font-family:helvetica;">' . (int)$item->quantity . '</td>
                <td width="19%" style="border-bottom:1px solid #E2E8F0;padding:9px 8px;text-align:right;color:#475569;font-family:helvetica;">' . s($unitprice) . '</td>
                <td width="19%" style="border-bottom:1px solid #E2E8F0;padding:9px 10px;text-align:right;font-weight:bold;color:#182952;font-family:helvetica;">' . s($linetotal) . '</td>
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
                <td width="58%" style="padding:5px 10px;text-align:right;color:#15803D;font-size:9.5pt;">' . s(get_string('discount', 'local_payid')) . '</td>
                <td width="42%" style="padding:5px 10px;text-align:right;color:#15803D;font-weight:bold;font-size:9.5pt;">- ' .
                    s(catalog_manager::format_idr((float)$order->discount_amount, $order->currency)) . '</td>
            </tr>';
        }

        $taxrow = '';
        if (!empty($order->tax_amount) && (float)$order->tax_amount > 0) {
            $rate = rtrim(rtrim(number_format((float)$order->tax_rate, 2), '0'), '.');
            $taxrow = '<tr>
                <td width="58%" style="padding:5px 10px;text-align:right;color:#475569;font-size:9.5pt;">' . s($taxlabel) . ' (' . $rate . '%)</td>
                <td width="42%" style="padding:5px 10px;text-align:right;color:#182952;font-size:9.5pt;">' .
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
<table width="100%" cellspacing="0" cellpadding="0">
  <tr>
    <td width="72%" height="5" style="background-color:#182952;font-size:1pt;line-height:5px;">&nbsp;</td>
    <td width="28%" height="5" style="background-color:#13C2C2;font-size:1pt;line-height:5px;">&nbsp;</td>
  </tr>
</table>
<table width="100%" cellspacing="0" cellpadding="10" style="font-family:helvetica;">
  <tr>
    <td width="60%" style="vertical-align:top;">
      ' . $logospacer . '
      <div style="font-size:14pt;font-weight:bold;color:#182952;margin-top:2px;">' . s($companyname) . '</div>
      ' . ($companyaddress ? '<div style="font-size:8.5pt;color:#64748B;line-height:1.45;">' . nl2br(s($companyaddress)) . '</div>' : '') . '
      ' . ($companycontactline ? '<div style="font-size:8.5pt;color:#475569;line-height:1.45;margin-top:2px;">' . $companycontactline . '</div>' : '') . '
    </td>
    <td width="40%" align="right" style="vertical-align:top;">
      <div style="font-size:20pt;font-weight:bold;letter-spacing:1.5px;color:#182952;">INVOICE</div>
      <div style="font-size:10pt;font-weight:bold;color:#13C2C2;">#' . s($order->order_number) . '</div>
      <div style="margin-top:8px;">
        <span style="background-color:' . $statusbg . ';color:' . $statustxt . ';font-size:8pt;font-weight:bold;padding:3px 10px;">&nbsp;&nbsp;' . s($statuslabel) . '&nbsp;&nbsp;</span>
      </div>
    </td>
  </tr>
</table>
<table width="100%" cellspacing="0" cellpadding="0">
  <tr><td height="1" style="background-color:#E2E8F0;font-size:1pt;line-height:1px;">&nbsp;</td></tr>
</table>
<br><br>
<table width="100%" cellspacing="0" cellpadding="10" style="font-family:helvetica;">
  <tr>
    <td width="54%" style="background-color:#F8FAFC;border-left:3px solid #13C2C2;vertical-align:top;font-size:9.5pt;color:#334155;">
      <div style="font-size:7.5pt;font-weight:bold;color:#64748B;text-transform:uppercase;letter-spacing:0.6px;">' . s(get_string('billedto', 'local_payid')) . '</div>
      <div style="font-size:11pt;font-weight:bold;color:#182952;margin-top:3px;">' . s(fullname($buyer)) . '</div>
      <div style="color:#475569;font-size:9pt;">' . s($buyer->email) . $b2bhtml . '</div>
    </td>
    <td width="4%">&nbsp;</td>
    <td width="42%" style="background-color:#FDF6E3;border-left:3px solid #D97236;vertical-align:top;font-size:9pt;color:#334155;">
      <div style="font-size:7.5pt;font-weight:bold;color:#9A3412;text-transform:uppercase;letter-spacing:0.6px;">' . s(get_string('orderstatus', 'local_payid')) . '</div>
      <div style="margin-top:4px;line-height:1.65;">' . $metahtml . '</div>
    </td>
  </tr>
</table>
<br><br>
<table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;font-size:9.5pt;font-family:helvetica;">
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
<table width="100%" cellspacing="0" cellpadding="0" style="font-family:helvetica;">
  <tr>
    <td width="46%" style="vertical-align:bottom;font-size:8.5pt;color:#64748B;padding-right:10px;">
      ' . ($ispaid ? '<div style="color:#15803D;font-weight:bold;font-size:9pt;">STATUS: ' . s($statuslabel) . '</div>' : '') . '
      <div>' . s($companyname) . ' &bull; ' . s($order->order_number) . '</div>
    </td>
    <td width="54%">
      <table width="100%" cellspacing="0" cellpadding="5" style="background-color:#F8FAFC;border:1px solid #E2E8F0;font-family:helvetica;">
        <tr>
          <td width="58%" style="padding:6px 10px;text-align:right;color:#475569;font-size:9.5pt;">' . s(get_string('subtotal', 'local_payid')) . '</td>
          <td width="42%" style="padding:6px 10px;text-align:right;color:#182952;font-weight:bold;font-size:9.5pt;">' . s(catalog_manager::format_idr((float)$order->subtotal, $order->currency)) . '</td>
        </tr>
        ' . $discountrow . $taxrow . '
        <tr style="background-color:#182952;color:#FFFFFF;">
          <td width="58%" style="padding:9px 10px;text-align:right;font-size:11pt;font-weight:bold;color:#FFFFFF;">' . s(get_string('total', 'local_payid')) . '</td>
          <td width="42%" style="padding:9px 10px;text-align:right;font-size:11pt;font-weight:bold;color:#F5B942;">' . s(catalog_manager::format_idr((float)$order->total_amount, $order->currency)) . '</td>
        </tr>
      </table>
    </td>
  </tr>
</table>
<br><br>
<div style="border-top:1px solid #E2E8F0;padding-top:8px;text-align:center;font-size:8pt;color:#94A3B8;font-family:helvetica;">
  This invoice was generated electronically by ' . s($companyname) . ' and is valid without a physical signature.
</div>';

        $pdf->writeHTML($html, true, false, true, false, '');

        // Overlay brand logo cleanly at top-left using in-memory '@' content (immune to TCPDF path rewriting).
        if ($haslogo) {
            try {
                $raw = $logofile->get_content();
                if ($logoext === 'svg') {
                    $pdf->ImageSVG('@' . $raw, 17, 19, 44, 12, '', '', '', 0, false);
                } else {
                    $pdf->Image('@' . $raw, 17, 19, 0, 12);
                }
            } catch (\Throwable $e) {
                // Non-fatal: invoice still downloads cleanly if logo cannot be parsed by TCPDF.
            }
        }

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
