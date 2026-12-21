<?php
/** shared helpers for warranty rows */
function sn_short(string $sn): string
{
    return strlen($sn) > 12 ? substr($sn, 0, 5) . '-…' . substr($sn, -4) : $sn;
}
function lang_label(string $l): string
{
    return $l === 'en' ? 'English' : 'हिंदी';
}
function check_cell(array $w): string
{
    if ($w['source'] === 'customer') return '<span class="small mut">Bill photo</span>';
    if (Warranty::isSolarDrive((string)$w['serial_no'])) return '<span class="small mut">Solar drive · no checklist</span>';
    return check_count($w) . '/5 ✓';
}
function check_count(array $w): int
{
    return (int)$w['chk_acdb'] + (int)$w['chk_dcdb'] + (int)$w['chk_protector'] + (int)$w['chk_dc_mcb'] + (int)$w['chk_earthing'];
}
function sn_pill(string $c): string
{
    $l = ['valid' => 'Valid', 'duplicate' => 'Duplicate', 'not_in_master' => 'Not in master', 'invalid_series' => 'Invalid S.N.'][$c] ?? $c;
    return '<span class="pill p-' . e($c) . '">' . e($l) . '</span>';
}
function status_pill(array $w): string
{
    $v = Warranty::validity($w);
    $label = $w['status'] === 'pending' && $w['is_resubmission'] ? 'Resubmitted' : $v['label'];
    return '<span class="pill p-' . e($v['key']) . '">' . e($label) . '</span>';
}
