<?php
namespace XaThongMinh;

/**
 * Đọc/ghi tệp Excel .xlsx tối giản, không cần thư viện ngoài (chỉ cần ZipArchive).
 */
class Xlsx
{
    /* ---------------- GHI ---------------- */

    /**
     * @param array $sheets [ ['name'=>'Tên', 'rows'=>[[...],...], 'header'=>1, 'widths'=>[col=>w], 'hidden_rows'=>[2]], ... ]
     * Ô có thể là chuỗi, số, null; hoặc mảng ['v'=>giá trị, 's'=>'b'|'h'|'n'|'t'] (b đậm, h tiêu đề, n số, t tổng).
     */
    public static function build(array $sheets)
    {
        if (!class_exists('ZipArchive')) throw new \RuntimeException('Máy chủ chưa bật tiện ích zip để tạo tệp Excel.');
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $n = count($sheets);
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $n; $i++) $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $zip->addFromString('[Content_Types].xml', $ct . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $used = array();
        foreach ($sheets as $i => $s) {
            $name = self::sheetName(isset($s['name']) ? $s['name'] : 'Sheet' . ($i + 1), $used);
            $wb .= '<sheet name="' . self::esc($name) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            $rels .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', self::sheetXml($s));
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $zip->addFromString('xl/workbook.xml', $wb . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
        // Kiểu ô: 0 thường, 1 đậm, 2 tiêu đề (đậm, nền, viền, xuống dòng), 3 số #,##0.##, 4 dòng tổng
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.##"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><color rgb="FF8F1C23"/><name val="Arial"/></font></fonts><fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFF3DC"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF1F1F1"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border/><border><left style="thin"><color rgb="FFBFB5A3"/></left><right style="thin"><color rgb="FFBFB5A3"/></right><top style="thin"><color rgb="FFBFB5A3"/></top><bottom style="thin"><color rgb="FFBFB5A3"/></bottom></border></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="5"><xf/><xf fontId="1" applyFont="1"/><xf fontId="2" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment wrapText="1" vertical="center"/></xf><xf numFmtId="164" applyNumberFormat="1"/><xf numFmtId="164" fontId="1" fillId="3" applyNumberFormat="1" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
        $zip->close();
        $data = file_get_contents($tmp);
        @unlink($tmp);
        return $data;
    }

    public static function send($filename, array $sheets)
    {
        $data = self::build($sheets);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: no-store');
        echo $data;
        exit;
    }

    private static function sheetXml(array $s)
    {
        $rows = isset($s['rows']) ? $s['rows'] : array();
        $header = isset($s['header']) ? (int)$s['header'] : 0;
        $hidden = isset($s['hidden_rows']) ? array_flip($s['hidden_rows']) : array();
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        if ($header > 0) {
            $freezeCol = isset($s['freeze_cols']) ? (int)$s['freeze_cols'] : 0;
            $top = self::col($freezeCol + 1) . ($header + 1);
            $x .= '<sheetViews><sheetView workbookViewId="0"><pane ' . ($freezeCol ? 'xSplit="' . $freezeCol . '" ' : '') . 'ySplit="' . $header . '" topLeftCell="' . $top . '" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>';
        }
        if (!empty($s['widths'])) {
            $x .= '<cols>';
            foreach ($s['widths'] as $c => $w) $x .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . (float)$w . '" customWidth="1"/>';
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        foreach ($rows as $ri => $row) {
            $r = $ri + 1;
            $x .= '<row r="' . $r . '"' . (isset($hidden[$r]) ? ' hidden="1"' : '') . '>';
            foreach (array_values($row) as $ci => $cell) {
                $style = 0;
                $v = $cell;
                if (is_array($cell)) {
                    $v = isset($cell['v']) ? $cell['v'] : null;
                    $map = array('b' => 1, 'h' => 2, 'n' => 3, 't' => 4);
                    $style = isset($cell['s'], $map[$cell['s']]) ? $map[$cell['s']] : 0;
                } elseif ($ri < $header) { $style = 2; }
                if ($v === null || $v === '') { if ($style) $x .= '<c r="' . self::col($ci + 1) . $r . '" s="' . $style . '"/>'; continue; }
                $ref = self::col($ci + 1) . $r;
                if ((is_int($v) || is_float($v)) && is_finite($v)) {
                    if ($style === 0) $style = 3;
                    $x .= '<c r="' . $ref . '" s="' . $style . '"><v>' . (0 + $v) . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '" t="inlineStr"' . ($style ? ' s="' . $style . '"' : '') . '><is><t xml:space="preserve">' . self::esc((string)$v) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if (!empty($s['merge'])) {
            $x .= '<mergeCells count="' . count($s['merge']) . '">';
            foreach ($s['merge'] as $m) $x .= '<mergeCell ref="' . $m . '"/>';
            $x .= '</mergeCells>';
        }
        return $x . '</worksheet>';
    }

    public static function col($n)
    {
        $s = '';
        while ($n > 0) { $m = ($n - 1) % 26; $s = chr(65 + $m) . $s; $n = (int)(($n - $m) / 26); }
        return $s;
    }

    private static function esc($s)
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function sheetName($name, array &$used)
    {
        $name = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $name), 0, 31, 'UTF-8');
        $base = $name; $i = 2;
        while (isset($used[mb_strtolower($name, 'UTF-8')])) { $name = mb_substr($base, 0, 27, 'UTF-8') . ' (' . $i++ . ')'; }
        $used[mb_strtolower($name, 'UTF-8')] = 1;
        return $name;
    }

    /* ---------------- ĐỌC ---------------- */

    /** Đọc trang tính đầu tiên (hoặc theo chỉ số) thành mảng các dòng; mỗi dòng là mảng ô (chỉ số 0..n). */
    public static function read($file, $sheetIndex = 0, $maxRows = 5000)
    {
        if (!class_exists('ZipArchive')) throw new \RuntimeException('Máy chủ chưa bật tiện ích zip để đọc tệp Excel.');
        $zip = new \ZipArchive();
        if ($zip->open($file) !== true) throw new \RuntimeException('Tệp không phải Excel .xlsx hợp lệ.');
        $shared = array();
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false) {
            $xml = self::loadXml($ss);
            foreach ($xml->si as $si) {
                if (isset($si->t)) { $shared[] = (string)$si->t; continue; }
                $t = '';
                foreach ($si->r as $r) $t .= (string)$r->t;
                $shared[] = $t;
            }
        }
        // Xác định tệp trang tính theo thứ tự trong workbook
        $target = 'xl/worksheets/sheet' . ($sheetIndex + 1) . '.xml';
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $wbx = self::loadXml($wb);
            $rx = self::loadXml($rels);
            $sheets = array();
            foreach ($wbx->sheets->sheet as $sh) {
                $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $sheets[] = (string)$attrs['id'];
            }
            if (isset($sheets[$sheetIndex])) {
                foreach ($rx->Relationship as $rel) {
                    if ((string)$rel['Id'] === $sheets[$sheetIndex]) {
                        $t = (string)$rel['Target'];
                        $target = starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t;
                    }
                }
            }
        }
        $sx = $zip->getFromName($target);
        $zip->close();
        if ($sx === false) throw new \RuntimeException('Không tìm thấy trang tính trong tệp Excel.');
        $xml = self::loadXml($sx);
        $out = array();
        $count = 0;
        foreach ($xml->sheetData->row as $row) {
            if (++$count > $maxRows) break;
            $rIdx = (int)$row['r'] - 1;
            $cells = array();
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $ci = self::colIndex(preg_replace('/\d+/', '', $ref));
                $t = (string)$c['t'];
                if ($t === 's') $v = isset($shared[(int)$c->v]) ? $shared[(int)$c->v] : '';
                elseif ($t === 'inlineStr') { $v = isset($c->is->t) ? (string)$c->is->t : ''; if ($v === '' && isset($c->is->r)) foreach ($c->is->r as $r) $v .= (string)$r->t; }
                elseif ($t === 'b') $v = ((string)$c->v) === '1' ? 'TRUE' : 'FALSE';
                else $v = isset($c->v) ? (string)$c->v : '';
                $cells[$ci] = $v;
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $line = array();
                for ($i = 0; $i <= $max; $i++) $line[] = isset($cells[$i]) ? $cells[$i] : '';
                $out[$rIdx] = $line;
            }
        }
        ksort($out);
        return $out;
    }

    private static function loadXml($s)
    {
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string($s, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT);
        libxml_use_internal_errors($prev);
        if ($x === false) throw new \RuntimeException('Nội dung tệp Excel bị lỗi.');
        return $x;
    }

    private static function colIndex($letters)
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) $n = $n * 26 + (ord($ch) - 64);
        return $n - 1;
    }
}
