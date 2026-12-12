<?php
/**
 * Generator PDF sederhana untuk laporan penjualan.
 * Tidak membutuhkan library eksternal.
 *
 * Tujuannya agar hasil "Simpan PDF" semirip mungkin dengan hasil "Cetak":
 * logo, judul, ringkasan periode, tabel, total, dan tanda tangan.
 */
class ReportPdf
{
    private $transactions;
    private $summary;
    private $settings;
    private $startDate;
    private $endDate;
    private $rangeLabel;

    private $pageWidth = 595.28;
    private $pageHeight = 841.89;
    private $margin = 36;
    private $contentWidth = 523.28;
    private $y = 0;
    private $content = '';
    private $pages = array();
    private $logo = null;

    private $columns = array(
        array('label' => 'No', 'width' => 24, 'align' => 'center'),
        array('label' => 'No. Transaksi', 'width' => 68, 'align' => 'left'),
        array('label' => 'Tanggal & Waktu', 'width' => 82, 'align' => 'left'),
        array('label' => 'Item Pesanan', 'width' => 195, 'align' => 'left'),
        array('label' => 'Total', 'width' => 74, 'align' => 'right'),
        array('label' => 'Metode', 'width' => 38, 'align' => 'left'),
        array('label' => 'Kasir', 'width' => 42, 'align' => 'left'),
    );

    public function __construct($transactions, $summary, $settings, $startDate, $endDate, $rangeLabel)
    {
        $this->transactions = $transactions;
        $this->summary = $summary;
        $this->settings = $settings;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->rangeLabel = $rangeLabel;
    }

    public function build()
    {
        $this->logo = $this->loadLogo();

        $this->beginPage();
        $this->drawSectionTitle();
        $this->drawTableHeader();

        if (!$this->transactions) {
            $this->drawEmptyRow();
        } else {
            $no = 1;
            foreach ($this->transactions as $trx) {
                $itemLines = $this->wrapText($trx['items'], $this->columns[3]['width'] - 12, 7.2);
                $rowHeight = max(1, count($itemLines)) * 9.6 + 6.5;

                if ($this->y - $rowHeight < 62) {
                    $this->endPage();
                    $this->beginPage();
                    $this->drawTableHeader();
                }

                $this->drawTransactionRow($trx, $no, $itemLines, $rowHeight);
                $no++;
            }
        }

        $totalHeight = 21;
        if ($this->y - $totalHeight < 62) {
            $this->endPage();
            $this->beginPage();
            $this->drawTableHeader();
        }
        $this->drawTotalRow();
        $this->drawSignature();
        $this->endPage();

        return $this->renderPdf();
    }

    private function beginPage()
    {
        $this->content = '';
        $this->y = $this->pageHeight - $this->margin;
        $this->drawReportHeader();
    }

    private function endPage()
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
            $this->content = '';
        }
    }

    private function drawReportHeader()
    {
        $top = $this->pageHeight - $this->margin;
        $right = $this->pageWidth - $this->margin;

        // Logo + nama warung + tagline (kiri)
        $textX = $this->margin;
        if ($this->logo) {
            $logoHeight = 42;
            $logoWidth = $this->logo['width'] * ($logoHeight / $this->logo['height']);
            $this->addImage($this->margin, $top - $logoHeight, $logoWidth, $logoHeight);
            $textX = $this->margin + $logoWidth + 12;
        }

        $this->addText($textX, $top - 17, $this->settings['store_name'], 16, true, 'left', '0.44 0.13 0.15');
        if (!empty($this->settings['tagline'])) {
            $this->addText($textX, $top - 31, $this->settings['tagline'], 8, false, 'left', '0.61 0.51 0.44');
        }

        // Judul + periode + tanggal cetak (kanan)
        $this->addText($right, $top - 17, 'Laporan Penjualan', 16, true, 'right', '0.46 0.13 0.15');

        $rangeText = $this->rangeLabel . ' · ' . $this->dateLabel($this->startDate) . ' - ' . $this->dateLabel($this->endDate);
        $pillTextWidth = $this->textWidth($this->encode($rangeText), 8, false);
        $pillWidth = $pillTextWidth + 20;
        $pillHeight = 15;
        $pillX = $right - $pillWidth;
        $pillY = $top - 45;
        $this->addRoundRect($pillX, $pillY, $pillWidth, $pillHeight, 4, '0.98 0.93 0.84', '0.93 0.84 0.68');
        $this->addText($pillX + $pillWidth / 2, $pillY + 4.4, $rangeText, 8, false, 'center', '0.56 0.41 0.19');

        $this->addText($right, $top - 55, 'Dicetak ' . date('d/m/Y H:i') . ' WIB', 7.5, false, 'right', '0.63 0.54 0.46');

        // Garis pemisah maroon
        $this->addLine($this->margin, $top - 64, $right, $top - 64, '0.49 0.14 0.16', 1.6);
        $this->y = $top - 78;
    }

    private function drawSectionTitle()
    {
        $this->addText($this->margin, $this->y, 'Riwayat Transaksi', 10.5, true, 'left', '0.35 0.25 0.20');
        $this->addText($this->pageWidth - $this->margin, $this->y, number_format(count($this->transactions), 0, ',', '.') . ' transaksi', 8, false, 'right', '0.58 0.50 0.42');
        $this->y -= 15;
    }

    private function drawTableHeader()
    {
        $height = 18;
        $bottom = $this->y - $height;
        $this->addRect($this->margin, $bottom, $this->contentWidth, $height, '0.97 0.93 0.85');

        $x = $this->margin;
        foreach ($this->columns as $column) {
            $this->addTextCell($x, $this->y - 11.5, $column['label'], 7.5, true, $column['align'], $column['width'], '0.44 0.35 0.28');
            $x += $column['width'];
        }

        $this->addLine($this->margin, $bottom, $this->pageWidth - $this->margin, $bottom, '0.88 0.78 0.64', 0.6);
        $this->y = $bottom;
    }

    private function drawTransactionRow($trx, $no, $itemLines, $rowHeight)
    {
        $bottom = $this->y - $rowHeight;

        // Baris zebra agar mudah dibaca, sama seperti tampilan cetak.
        if ($no % 2 === 0) {
            $this->addRect($this->margin, $bottom, $this->contentWidth, $rowHeight, '0.998 0.984 0.955');
        }

        $x = $this->margin;
        $values = array(
            (string) $no,
            '#' . $trx['invoice'],
            date('d/m/Y H:i', strtotime($trx['created_at'])),
            '',
            rupiah($trx['total']),
            $trx['method'],
            $trx['cashier'] ? $trx['cashier'] : 'Kasir',
        );

        foreach ($this->columns as $index => $column) {
            if ($index === 3) {
                foreach ($itemLines as $lineIndex => $line) {
                    $this->addText($x + 6, $this->y - 11.5 - ($lineIndex * 9.6), $line, 7.2, false, 'left', '0.56 0.47 0.39');
                }
            } else {
                $this->addTextCell($x, $this->y - 11.5, $values[$index], 7.2, false, $column['align'], $column['width'], '0.38 0.29 0.24');
            }
            $x += $column['width'];
        }

        $this->addLine($this->margin, $bottom, $this->pageWidth - $this->margin, $bottom, '0.94 0.89 0.81', 0.45);
        $this->y = $bottom;
    }

    private function drawEmptyRow()
    {
        $height = 34;
        $this->addText($this->pageWidth / 2, $this->y - 20, 'Tidak ada transaksi pada periode ini.', 8.5, false, 'center', '0.58 0.50 0.42');
        $this->y -= $height;
    }

    private function drawTotalRow()
    {
        $height = 21;
        $this->addLine($this->margin, $this->y, $this->pageWidth - $this->margin, $this->y, '0.72 0.55 0.35', 1.1);
        $this->addText($this->margin + 6, $this->y - 14, 'Total Pendapatan', 8.5, true, 'left', '0.42 0.13 0.15');

        $x = $this->margin;
        foreach ($this->columns as $index => $column) {
            if ($index === 4) {
                $this->addTextCell($x, $this->y - 14, rupiah($this->summary['total_sales']), 8.5, true, 'right', $column['width'], '0.42 0.13 0.15');
                break;
            }
            $x += $column['width'];
        }
        $this->y -= $height;
    }

    private function drawSignature()
    {
        $right = $this->pageWidth - $this->margin;

        if ($this->y < 150) {
            $this->endPage();
            $this->beginPage();
        }

        // Garis putus-putus di atas blok tanda tangan.
        $dashY = $this->y - 18;
        $this->addDashedLine($this->margin, $dashY, $right, $dashY, '0.87 0.80 0.66', 0.6);

        $lineStart = $right - 130;
        $base = $dashY - 56;
        $this->addLine($lineStart, $base, $right, $base, '0.72 0.60 0.46', 0.6);
        $this->addText(($lineStart + $right) / 2, $base - 11, 'Penanggung Jawab', 7.5, false, 'center', '0.49 0.40 0.33');
    }

    private function addTextCell($x, $y, $text, $size, $bold, $align, $width, $color)
    {
        if ($align === 'right') {
            $this->addText($x + $width - 8, $y, $text, $size, $bold, 'right', $color);
        } elseif ($align === 'center') {
            $this->addText($x + ($width / 2), $y, $text, $size, $bold, 'center', $color);
        } else {
            $this->addText($x + 6, $y, $text, $size, $bold, 'left', $color);
        }
    }

    private function addText($x, $y, $text, $size, $bold = false, $align = 'left', $color = '0.24 0.16 0.14')
    {
        $text = $this->encode($text);
        if ($text === '') {
            return;
        }

        $width = $this->textWidth($text, $size, $bold);
        if ($align === 'right') {
            $x -= $width;
        } elseif ($align === 'center') {
            $x -= $width / 2;
        }

        $font = $bold ? 'F2' : 'F1';
        $this->content .= "BT\n" . $color . " rg\n/" . $font . ' ' . $this->num($size) . " Tf\n1 0 0 1 " . $this->num($x) . ' ' . $this->num($y) . " Tm\n(" . $this->escapePdf($text) . ") Tj\nET\n";
    }

    private function addLine($x1, $y1, $x2, $y2, $color, $width)
    {
        $this->content .= $color . " RG\n" . $this->num($width) . ' w ' . $this->num($x1) . ' ' . $this->num($y1) . ' m ' . $this->num($x2) . ' ' . $this->num($y2) . " l S\n";
    }

    private function addDashedLine($x1, $y1, $x2, $y2, $color, $width)
    {
        $this->content .= $color . " RG\n" . $this->num($width) . " w [3 2] 0 d " . $this->num($x1) . ' ' . $this->num($y1) . ' m ' . $this->num($x2) . ' ' . $this->num($y2) . " l S\n[] 0 d\n";
    }

    private function addRect($x, $y, $width, $height, $color)
    {
        $this->content .= $color . " rg\n" . $this->num($x) . ' ' . $this->num($y) . ' ' . $this->num($width) . ' ' . $this->num($height) . " re f\n";
    }

    private function addRoundRect($x, $y, $width, $height, $radius, $fillColor, $strokeColor = null)
    {
        $r = min($radius, $width / 2, $height / 2);
        $k = 0.5523 * $r;
        $right = $x + $width;
        $top = $y + $height;

        $path = $this->num($x + $r) . ' ' . $this->num($y) . " m\n";
        $path .= $this->num($right - $r) . ' ' . $this->num($y) . " l\n";
        $path .= $this->num($right - $r + $k) . ' ' . $this->num($y) . ' ' . $this->num($right) . ' ' . $this->num($y + $r - $k) . ' ' . $this->num($right) . ' ' . $this->num($y + $r) . " c\n";
        $path .= $this->num($right) . ' ' . $this->num($top - $r) . " l\n";
        $path .= $this->num($right) . ' ' . $this->num($top - $r + $k) . ' ' . $this->num($right - $r + $k) . ' ' . $this->num($top) . ' ' . $this->num($right - $r) . ' ' . $this->num($top) . " c\n";
        $path .= $this->num($x + $r) . ' ' . $this->num($top) . " l\n";
        $path .= $this->num($x + $r - $k) . ' ' . $this->num($top) . ' ' . $this->num($x) . ' ' . $this->num($top - $r + $k) . ' ' . $this->num($x) . ' ' . $this->num($top - $r) . " c\n";
        $path .= $this->num($x) . ' ' . $this->num($y + $r) . " l\n";
        $path .= $this->num($x) . ' ' . $this->num($y + $r - $k) . ' ' . $this->num($x + $r - $k) . ' ' . $this->num($y) . ' ' . $this->num($x + $r) . ' ' . $this->num($y) . " c\nh\n";

        $this->content .= $fillColor . " rg\n" . $path . "f\n";
        if ($strokeColor !== null) {
            $this->content .= $strokeColor . " RG\n0.6 w\n" . $path . "S\n";
        }
    }

    private function addImage($x, $y, $width, $height)
    {
        $this->content .= "q\n" . $this->num($width) . " 0 0 " . $this->num($height) . ' ' . $this->num($x) . ' ' . $this->num($y) . " cm\n/X1 Do\nQ\n";
    }

    private function loadLogo()
    {
        $root = dirname(__DIR__);
        $logo = function_exists('settings_logo_url') ? settings_logo_url() : '';

        if ($logo === '' || preg_match('#^https?://#i', $logo)) {
            return null;
        }

        $relative = preg_replace('/[?#].*$/', '', $logo);
        $path = $root . '/' . ltrim(str_replace('\\', '/', $relative), '/');
        if (!is_file($path)) {
            return null;
        }

        $data = @file_get_contents($path);
        if ($data === false) {
            return null;
        }

        $source = @imagecreatefromstring($data);
        if (!$source) {
            return null;
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        if ($sourceWidth < 1 || $sourceHeight < 1) {
            imagedestroy($source);
            return null;
        }

        // Logo dirapikan ke kanvas putih agar transparansi tetap tampil baik di PDF.
        $targetHeight = 84;
        $targetWidth = max(1, (int) round($sourceWidth * ($targetHeight / $sourceHeight)));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

        ob_start();
        imagejpeg($canvas, null, 92);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        if ($jpeg === false || $jpeg === '') {
            return null;
        }

        return array(
            'data' => $jpeg,
            'width' => $targetWidth,
            'height' => $targetHeight,
        );
    }

    private function wrapText($text, $maxWidth, $size)
    {
        $text = trim(preg_replace('/\s+/', ' ', $this->encode($text)));
        if ($text === '') {
            return array('');
        }

        $words = explode(' ', $text);
        $lines = array();
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($line === '' || $this->textWidth($candidate, $size, false) <= $maxWidth) {
                $line = $candidate;
            } else {
                $lines[] = $line;
                $line = $word;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines ? $lines : array('');
    }

    private function textWidth($text, $size, $bold)
    {
        $factor = $bold ? 0.56 : 0.53;
        return strlen($text) * $size * $factor;
    }

    private function encode($text)
    {
        $text = (string) $text;
        $text = str_replace(array("\r", "\n", "\t"), ' ', $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
        $text = str_replace(array('–', '—', '’', '‘', '“', '”'), array('-', '-', "'", "'", '"', '"'), $text);
        return trim($text);
    }

    private function escapePdf($text)
    {
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
    }

    private function num($value)
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function dateLabel($date)
    {
        return date('d/m/Y', strtotime($date));
    }

    private function renderPdf()
    {
        $totalPages = count($this->pages);

        $objects = array();
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $imageId = 0;
        if ($this->logo) {
            $imageId = 5;
            $objects[$imageId] = '<< /Type /XObject /Subtype /Image /Width ' . $this->logo['width'] . ' /Height ' . $this->logo['height'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($this->logo['data']) . " >>\nstream\n" . $this->logo['data'] . "\nendstream";
        }

        $xObjectResource = $imageId ? ' /XObject << /X1 ' . $imageId . ' 0 R >>' : '';
        $pageId = $imageId ? 6 : 5;
        $kids = array();

        foreach ($this->pages as $index => $page) {
            $page .= "BT\n0.63 0.54 0.46 rg\n/F1 7 Tf\n1 0 0 1 " . $this->num($this->pageWidth / 2) . " 26 Tm\n(Halaman " . ($index + 1) . ' dari ' . $totalPages . ") Tj\nET\n";

            $contentId = $pageId + 1;
            $kids[] = $pageId . ' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>' . $xObjectResource . ' >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($page) . " >>\nstream\n" . $page . "\nendstream";
            $pageId += 2;
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($this->pages) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array();
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $maxId = max(array_keys($objects));
        $xrefOffset = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            if (isset($offsets[$id])) {
                $pdf .= sprintf('%010d 00000 n ', $offsets[$id]) . "\n";
            } else {
                $pdf .= "0000000000 65535 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }
}

function send_report_pdf($transactions, $summary, $settings, $startDate, $endDate, $rangeLabel)
{
    $generator = new ReportPdf($transactions, $summary, $settings, $startDate, $endDate, $rangeLabel);
    $pdf = $generator->build();
    $filename = 'laporan-penjualan-' . $startDate . '_' . $endDate . '.pdf';

    // application/octet-stream memaksa browser menyimpan file, bukan membuka PDF di tab.
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdf));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    echo $pdf;
    exit;
}
