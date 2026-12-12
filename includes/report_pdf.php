<?php
/**
 * Generator PDF sederhana untuk laporan penjualan.
 * Tidak membutuhkan library eksternal.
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

    private $columns = array(
        array('label' => 'No', 'width' => 24, 'align' => 'center'),
        array('label' => 'No. Transaksi', 'width' => 62, 'align' => 'left'),
        array('label' => 'Tanggal & Waktu', 'width' => 82, 'align' => 'left'),
        array('label' => 'Item Pesanan', 'width' => 205, 'align' => 'left'),
        array('label' => 'Total', 'width' => 64, 'align' => 'right'),
        array('label' => 'Metode', 'width' => 40, 'align' => 'left'),
        array('label' => 'Kasir', 'width' => 46, 'align' => 'left'),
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
        $this->beginPage();
        $this->drawSectionTitle();
        $this->drawTableHeader();

        if (!$this->transactions) {
            $this->drawEmptyRow();
        } else {
            $no = 1;
            foreach ($this->transactions as $trx) {
                $itemLines = $this->wrapText($trx['items'], $this->columns[3]['width'] - 10, 7.3);
                $rowHeight = max(1, count($itemLines)) * 9.2 + 6;

                if ($this->y - $rowHeight < 66) {
                    $this->endPage();
                    $this->beginPage();
                    $this->drawTableHeader();
                }

                $this->drawTransactionRow($trx, $no, $itemLines, $rowHeight);
                $no++;
            }
        }

        $totalHeight = 20;
        if ($this->y - $totalHeight < 66) {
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

        $this->addText($this->margin, $top - 2, $this->settings['store_name'], 15, true);
        if (!empty($this->settings['tagline'])) {
            $this->addText($this->margin, $top - 16, $this->settings['tagline'], 8, false, 'left', '0.55 0.45 0.38');
        }

        $right = $this->pageWidth - $this->margin;
        $this->addText($right, $top - 2, 'Laporan Penjualan', 15, true, 'right');
        $this->addText($right, $top - 16, $this->rangeLabel . ' · ' . $this->dateLabel($this->startDate) . ' - ' . $this->dateLabel($this->endDate), 8, false, 'right', '0.48 0.39 0.32');
        $this->addText($right, $top - 28, 'Dicetak ' . date('d/m/Y H:i') . ' WIB', 7.5, false, 'right', '0.60 0.52 0.44');

        $this->addLine($this->margin, $top - 37, $right, $top - 37, '0.86 0.76 0.62', 0.8);
        $this->y = $top - 49;
    }

    private function drawSectionTitle()
    {
        $this->addText($this->margin, $this->y, 'Riwayat Transaksi', 10.5, true, 'left', '0.35 0.25 0.20');
        $this->addText($this->pageWidth - $this->margin, $this->y, number_format(count($this->transactions), 0, ',', '.') . ' transaksi', 8, false, 'right', '0.58 0.50 0.42');
        $this->y -= 14;
    }

    private function drawTableHeader()
    {
        $height = 19;
        $bottom = $this->y - $height;
        $this->addRect($this->margin, $bottom, $this->contentWidth, $height, '0.97 0.93 0.86');

        $x = $this->margin;
        foreach ($this->columns as $column) {
            $this->addTextCell($x, $this->y - 12.5, $column['label'], 7.5, true, $column['align'], $column['width']);
            $x += $column['width'];
        }

        $this->addLine($this->margin, $bottom, $this->pageWidth - $this->margin, $bottom, '0.88 0.78 0.64', 0.6);
        $this->y = $bottom;
    }

    private function drawTransactionRow($trx, $no, $itemLines, $rowHeight)
    {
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
                    $this->addText($x + 5, $this->y - 11 - ($lineIndex * 9.2), $line, 7.3, false, 'left', '0.33 0.24 0.19');
                }
            } else {
                $this->addTextCell($x, $this->y - 11, $values[$index], 7.3, false, $column['align'], $column['width']);
            }
            $x += $column['width'];
        }

        $bottom = $this->y - $rowHeight;
        $this->addLine($this->margin, $bottom, $this->pageWidth - $this->margin, $bottom, '0.93 0.86 0.76', 0.45);
        $this->y = $bottom;
    }

    private function drawEmptyRow()
    {
        $height = 30;
        $this->addText($this->pageWidth / 2, $this->y - 18, 'Tidak ada transaksi pada periode ini.', 8.5, false, 'center', '0.55 0.47 0.40');
        $this->y -= $height;
    }

    private function drawTotalRow()
    {
        $height = 20;
        $this->addLine($this->margin, $this->y, $this->pageWidth - $this->margin, $this->y, '0.72 0.55 0.35', 0.9);
        $this->addText($this->margin + 5, $this->y - 13, 'Total Pendapatan', 8, true, 'left', '0.38 0.18 0.18');

        $x = $this->margin;
        foreach ($this->columns as $index => $column) {
            if ($index === 4) {
                $this->addTextCell($x, $this->y - 13, rupiah($this->summary['total_sales']), 8, true, 'right', $column['width']);
                break;
            }
            $x += $column['width'];
        }
        $this->y -= $height;
    }

    private function drawSignature()
    {
        $right = $this->pageWidth - $this->margin;
        $lineStart = $right - 125;
        $base = max(88, $this->y - 35);
        $this->addLine($lineStart, $base, $right, $base, '0.72 0.60 0.46', 0.6);
        $this->addText(($lineStart + $right) / 2, $base - 10, 'Penanggung Jawab', 7.5, false, 'center', '0.44 0.35 0.29');
    }

    private function addTextCell($x, $y, $text, $size, $bold, $align, $width)
    {
        if ($align === 'right') {
            $this->addText($x + $width - 5, $y, $text, $size, $bold, 'right');
        } elseif ($align === 'center') {
            $this->addText($x + ($width / 2), $y, $text, $size, $bold, 'center');
        } else {
            $this->addText($x + 5, $y, $text, $size, $bold);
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

    private function addRect($x, $y, $width, $height, $color)
    {
        $this->content .= $color . " rg\n" . $this->num($x) . ' ' . $this->num($y) . ' ' . $this->num($width) . ' ' . $this->num($height) . " re f\n";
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
        foreach ($this->pages as $index => &$page) {
            $page .= "BT\n0.58 0.50 0.42 rg\n/F1 7.5 Tf\n1 0 0 1 " . $this->num($this->pageWidth - $this->margin) . " 24 Tm\n(Halaman " . ($index + 1) . ' dari ' . $totalPages . ") Tj\nET\n";
        }
        unset($page);

        $objects = array();
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = array();
        $pageId = 5;
        foreach ($this->pages as $page) {
            $contentId = $pageId + 1;
            $kids[] = $pageId . ' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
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
