<?php
namespace XaThongMinh;

/** Tải tệp lên an toàn: kiểm tra đuôi + loại MIME thật, đặt tên ngẫu nhiên, giới hạn dung lượng. */
class Upload
{
    const DOC_TYPES = array(
        'pdf' => array('application/pdf'),
        'doc' => array('application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'),
        'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'),
        'xls' => array('application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'),
        'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'),
        'jpg' => array('image/jpeg'), 'jpeg' => array('image/jpeg'), 'png' => array('image/png'), 'webp' => array('image/webp'),
    );
    const IMAGE_TYPES = array('jpg' => array('image/jpeg'), 'jpeg' => array('image/jpeg'), 'png' => array('image/png'), 'webp' => array('image/webp'));

    /** Lỗi của ô tải lên (null nếu không chọn tệp). Trả về [tệp tạm, tên gốc, đuôi, mime, kích thước] hoặc chuỗi lỗi. */
    public static function check($field, array $allowed, $maxMb = null)
    {
        if ($maxMb === null) $maxMb = UPLOAD_MAX_MB;
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
        $f = $_FILES[$field];
        if (is_array($f['name'])) return 'Chỉ chọn một tệp mỗi lần.';
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return 'Tệp vượt quá dung lượng cho phép của máy chủ.';
        if ($f['error'] !== UPLOAD_ERR_OK) return 'Tải tệp không thành công (mã ' . (int)$f['error'] . ').';
        if ($f['size'] > $maxMb * 1024 * 1024) return 'Tệp lớn hơn ' . $maxMb . ' MB.';
        if ($f['size'] <= 0) return 'Tệp rỗng.';
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$ext])) return 'Chỉ nhận tệp: ' . implode(', ', array_keys($allowed)) . '.';
        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) { $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = (string)finfo_file($fi, $f['tmp_name']); finfo_close($fi); }
        if (!in_array($mime, $allowed[$ext], true)) return 'Nội dung tệp không khớp với đuôi .' . $ext . '.';
        if (array_key_exists($ext, self::IMAGE_TYPES) && @getimagesize($f['tmp_name']) === false) return 'Tệp ảnh bị lỗi.';
        $name = preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename($f['name']));
        return array($f['tmp_name'], mb_substr($name, 0, 200), $ext, $mime, (int)$f['size']);
    }

    /** Kiểm tra từng tệp của ô chọn nhiều tệp (name="field[]"). Trả về danh sách [tên gốc => kết quả check]. */
    public static function checkMany($field, array $allowed, $maxMb = null, $maxFiles = 20)
    {
        $out = array();
        if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $out;
        $f = $_FILES[$field];
        $n = min(count($f['name']), $maxFiles);
        for ($i = 0; $i < $n; $i++) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $_FILES['__xtm_one'] = array('name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]);
            $out[] = array($f['name'][$i], self::check('__xtm_one', $allowed, $maxMb));
        }
        unset($_FILES['__xtm_one']);
        return $out;
    }

    /** Lưu tệp đính kèm vào storage/tep/{xa}/ (không truy cập trực tiếp từ web). Trả về đường dẫn tương đối. */
    public static function storePrivate(array $chk, $xaId)
    {
        $dir = XTM_ROOT . '/storage/tep/' . (int)$xaId . '/' . date('Y');
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new \RuntimeException('Không tạo được thư mục lưu tệp.');
        $rel = (int)$xaId . '/' . date('Y') . '/' . bin2hex(random_bytes(12)) . '.' . $chk[2];
        if (!move_uploaded_file($chk[0], XTM_ROOT . '/storage/tep/' . $rel)) throw new \RuntimeException('Không lưu được tệp.');
        return $rel;
    }

    /** Lưu ảnh công khai (logo, ảnh bìa) vào uploads/{xa}/, thu nhỏ nếu quá lớn. Trả về đường dẫn web. */
    public static function storeImage(array $chk, $xaId, $maxW = 1600)
    {
        $dir = XTM_ROOT . '/uploads/' . (int)$xaId;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new \RuntimeException('Không tạo được thư mục ảnh.');
        $name = bin2hex(random_bytes(8));
        $ext = $chk[2] === 'jpeg' ? 'jpg' : $chk[2];
        $target = $dir . '/' . $name . '.' . $ext;
        $done = false;
        if (function_exists('imagecreatefromstring')) {
            list($w, $h) = @getimagesize($chk[0]);
            if ($w > $maxW) {
                $src = @imagecreatefromstring(file_get_contents($chk[0]));
                if ($src) {
                    $nh = (int)round($h * $maxW / $w);
                    $dst = imagecreatetruecolor($maxW, $nh);
                    imagealphablending($dst, false); imagesavealpha($dst, true);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $nh, $w, $h);
                    if ($ext === 'png') $done = imagepng($dst, $target, 6);
                    elseif ($ext === 'webp' && function_exists('imagewebp')) $done = imagewebp($dst, $target, 82);
                    else { $target = $dir . '/' . $name . '.jpg'; $ext = 'jpg'; $done = imagejpeg($dst, $target, 84); }
                    imagedestroy($src); imagedestroy($dst);
                }
            }
        }
        if (!$done && !move_uploaded_file($chk[0], $target)) throw new \RuntimeException('Không lưu được ảnh.');
        return 'uploads/' . (int)$xaId . '/' . $name . '.' . $ext;
    }

    public static function deleteImage($rel)
    {
        if ($rel && preg_match('#^uploads/\d+/[a-f0-9]{16}\.(jpg|png|webp)$#', $rel)) @unlink(XTM_ROOT . '/' . $rel);
    }
}
