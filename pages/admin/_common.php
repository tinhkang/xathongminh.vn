<?php
/** Hàm dùng chung cho các trang quản trị cấp xã. */
use XaThongMinh\HoSo;

/** Chọn kỳ theo ?ky=, mặc định kỳ hiện tại. */
function chon_ky(array $xa)
{
    $kyId = get_int('ky');
    $ky = $kyId ? HoSo::ky($xa['id'], $kyId) : null;
    return $ky ?: HoSo::kyHienTai($xa['id']);
}

/** Ô chọn kỳ (form GET). */
function ky_select(array $xa, array $ky, array $keep = array())
{
    $out = '<form method="get" class="toolbar no-print" style="margin:0">';
    foreach ($keep as $k => $v) $out .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    $out .= '<select name="ky" onchange="this.form.submit()" aria-label="Chọn kỳ">';
    foreach (HoSo::kyList($xa['id']) as $k) $out .= '<option value="' . (int)$k['id'] . '"' . ((int)$k['id'] === (int)$ky['id'] ? ' selected' : '') . '>' . h(ten_ky($k)) . ((int)$k['trang_thai'] === 2 ? ' (đã khóa)' : '') . '</option>';
    $out .= '</select><noscript><button class="btn" type="submit">Xem</button></noscript></form>';
    return $out;
}

function thon_by_id(array $xa, $id)
{
    return DB::one('SELECT * FROM ' . DB::t('thon') . ' WHERE id = ? AND xa_id = ?', array($id, $xa['id']));
}

function thon_active(array $xa)
{
    return DB::all('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY thu_tu, ten', array($xa['id']));
}
