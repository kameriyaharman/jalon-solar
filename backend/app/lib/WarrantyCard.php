<?php

/** Bilingual (हिंदी + English) warranty card PDF with QR code for online check. */
final class WarrantyCard
{
    public static function path(array $wr): string
    {
        return STORAGE . '/pdf/warranty_' . $wr['card_token'] . '.pdf';
    }

    public static function filename(array $wr): string
    {
        $sn = preg_replace('/[^A-Z0-9]/', '', strtoupper($wr['serial_no']));
        return 'Warranty_Card_' . substr($sn, 0, 5) . '-' . substr($sn, -4) . '.pdf';
    }

    public static function generate(array $wr): string
    {
        if (!class_exists(\Mpdf\Mpdf::class)) {
            throw new RuntimeException('mPDF not installed (run composer install)');
        }
        $file = self::path($wr);
        $tmp = STORAGE . '/pdf/tmp';
        if (!is_dir($tmp)) @mkdir($tmp, 0775, true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => [210, 148],
            'margin_left' => 8, 'margin_right' => 8, 'margin_top' => 8, 'margin_bottom' => 8,
            'tempDir' => $tmp,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'default_font' => 'freesans',
        ]);
        $mpdf->SetTitle('Jalon E-Warranty Card ' . $wr['wr_no']);
        $mpdf->WriteHTML(self::html($wr));
        $mpdf->Output($file, \Mpdf\Output\Destination::FILE);
        return $file;
    }

    public static function html(array $wr): string
    {
        $checkUrl = url('/warranty-check?sn=' . rawurlencode($wr['serial_no']));
        $logo = APP_ROOT . '/public/assets/img/logo.jpg';
        $row = fn($hi, $en, $v) => '<td class="lbl">' . e($hi) . ' / ' . e($en) . '<br><b>' . e($v) . '</b></td>';
        $ok = '<span style="font-family:dejavusans;color:#1f7a3a">✓</span>';
        $checks = "ACDB $ok &nbsp; DCDB $ok &nbsp; Voltage protector / stabilizer $ok &nbsp; Battery DC MCB $ok &nbsp; Earthing kit $ok &nbsp;·&nbsp; Video verified";
        if ($wr['source'] === 'customer') {
            $checks = 'Bill verified by Jalon Solar Energy';
        }
        $helpline = e(setting('toll_free', '1800 570 4555'));
        $addr = e(setting('company_address'));
        return '
<style>
 body { font-family: freesans; color:#16301f; font-size: 9.5pt; }
 .card { border: 1.4mm solid #1f7a3a; border-radius: 4mm; padding: 5mm; }
 .head td { vertical-align: middle; }
 .brand { font-size: 16pt; font-weight: bold; color:#0f3d22; }
 .sub { color:#1f7a3a; font-size: 11pt; font-weight:bold; }
 .ewc { font-size: 22pt; font-weight: bold; color:#1f7a3a; letter-spacing: 1pt; line-height: 1.1; }
 .badge { background:#1f7a3a; color:#fff; padding: 2mm 3mm; border-radius: 2mm; font-weight:bold; text-align:center; }
 table.grid { width:100%; border-collapse: collapse; margin-top: 3mm; }
 table.grid td { border: 0.3mm solid #cfe3d4; padding: 2mm; width: 50%; vertical-align: top; }
 .lbl { color:#55705d; font-size: 8.5pt; }
 .lbl b { color:#0f3d22; font-size: 10.5pt; }
 .foot { font-size: 8pt; color:#55705d; margin-top: 3mm; }
 .checks { margin-top: 3mm; background:#eef7f0; padding: 2mm; border-radius: 2mm; font-size: 8.5pt; }
</style>
<div class="card">
 <table class="head" width="100%"><tr>
  <td width="16%"><img src="' . $logo . '" width="22mm"></td>
  <td width="54%"><div class="brand" style="font-size:20pt; font-weight:bold; color:#b45309; letter-spacing:1pt">JALON SOLAR ENERGY INDIA CO.</div><div class="ewc">E-WARRANTY CARD</div><div class="sub">ई-वारंटी कार्ड</div></td>
  <td width="30%" align="right"><div class="badge"><span style="font-family:dejavusans">✓</span> VERIFIED<br>' . e($wr['wr_no']) . '</div></td>
 </tr></table>
 <table class="grid">
  <tr>' . $row('आइटम', 'Item', $wr['item_name']) . $row('कैपेसिटी · वोल्ट', 'Capacity · Volt', trim(($wr['capacity'] ?? '') . ' · ' . ($wr['volt'] ?? ''), ' ·')) . '</tr>
  <tr>' . $row('सीरियल नंबर', 'S.N.', $wr['serial_no']) . $row('वारंटी', 'Warranty', $wr['warranty_months'] . ' महीने / months') . '</tr>
  <tr>' . $row('शुरू', 'From', fmt_date($wr['warranty_start'])) . $row('तक', 'Valid till', fmt_date($wr['warranty_end'])) . '</tr>
  <tr>' . $row('ग्राहक', 'Customer', $wr['customer_name']) . $row('ग्राहक WhatsApp', 'Customer WhatsApp', mask_mobile($wr['customer_whatsapp'])) . '</tr>
  <tr>' . $row('पता', 'Address', trim(($wr['customer_address'] ?? '') . ' — ' . ($wr['customer_pincode'] ?? ''), ' —')) . $row('डीलर', 'Dealer', trim(($wr['dealer_name_place'] ?? '-') . ' — ' . ($wr['dealer_pincode'] ?? ''), ' —')) . '</tr>
 </table>
 <table width="100%"><tr>
  <td width="78%" valign="top">
   <div class="checks">Installation checks: ' . $checks . '</div>
   <div class="foot">QR scan karke warranty online check karein · Scan the QR to check warranty online<br>
   Helpline ' . $helpline . ' · Terms as per company warranty policy<br>' . $addr . '</div>
  </td>
  <td width="22%" align="right"><barcode code="' . e($checkUrl) . '" type="QR" size="0.9" error="M" disableborder="1" /></td>
 </tr></table>
</div>';
    }
}
