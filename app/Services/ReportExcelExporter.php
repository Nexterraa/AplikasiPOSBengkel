<?php

namespace App\Services;

use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class ReportExcelExporter
{
    /**
     * Buat file Excel (.xlsx) asli dan kembalikan path file sementara.
     */
    public function generate(
        Collection $transactions,
        int $totalTransaksi,
        float $totalOmzet,
        float $totalCash,
        float $totalQris,
        string $periodeLabel
    ): string {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
        }

        $xlsxPath = $tempFile . '.xlsx';
        @unlink($tempFile);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuka arsip ZipArchive untuk export Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->sheetXml($transactions, $totalTransaksi, $totalOmzet, $totalCash, $totalQris, $periodeLabel)
        );

        $zip->close();

        return $xlsxPath;
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function strCell(string $ref, string $value, int $style = 0): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>'
            . $this->escapeXml($value)
            . '</t></is></c>';
    }

    private function numCell(string $ref, int|float $value, int $style = 0): string
    {
        return '<c r="' . $ref . '" t="n" s="' . $style . '"><v>' . $value . '</v></c>';
    }

    private function sheetXml(
        Collection $transactions,
        int $totalTransaksi,
        float $totalOmzet,
        float $totalCash,
        float $totalQris,
        string $periodeLabel
    ): string {
        $rows = [];
        $merges = [];

        // Row 1 & 2: Judul
        $rows[] = '<row r="1" ht="24" customHeight="1">' . $this->strCell('A1', 'LAPORAN TRANSAKSI PENJUALAN & SERVIS — POS BENGKEL MOTOR', 1) . '</row>';
        $rows[] = '<row r="2" ht="18" customHeight="1">' . $this->strCell('A2', 'Rekapitulasi Transaksi Lunas Resmi Bengkel', 2) . '</row>';
        $merges[] = 'A1:J1';
        $merges[] = 'A2:J2';

        // Row 4-6: Ringkasan Periode & Metrik
        $rows[] = '<row r="4" ht="20" customHeight="1">'
            . $this->strCell('A4', 'Periode Laporan', 3) . $this->strCell('B4', '', 3)
            . $this->strCell('C4', $periodeLabel, 4) . $this->strCell('D4', '', 4) . $this->strCell('E4', '', 4)
            . $this->strCell('F4', 'Tanggal Ekspor', 3) . $this->strCell('G4', '', 3)
            . $this->strCell('H4', now()->format('d/m/Y H:i') . ' WIB', 4) . $this->strCell('I4', '', 4) . $this->strCell('J4', '', 4)
            . '</row>';

        $rows[] = '<row r="5" ht="20" customHeight="1">'
            . $this->strCell('A5', 'Total Transaksi Lunas', 3) . $this->strCell('B5', '', 3)
            . $this->numCell('C5', $totalTransaksi, 5) . $this->strCell('D5', '', 5) . $this->strCell('E5', '', 5)
            . $this->strCell('F5', 'Total Omzet', 3) . $this->strCell('G5', '', 3)
            . $this->numCell('H5', (int) $totalOmzet, 6) . $this->strCell('I5', '', 6) . $this->strCell('J5', '', 6)
            . '</row>';

        $rows[] = '<row r="6" ht="20" customHeight="1">'
            . $this->strCell('A6', 'Total Pembayaran Cash', 3) . $this->strCell('B6', '', 3)
            . $this->numCell('C6', (int) $totalCash, 6) . $this->strCell('D6', '', 6) . $this->strCell('E6', '', 6)
            . $this->strCell('F6', 'Total Pembayaran QRIS', 3) . $this->strCell('G6', '', 3)
            . $this->numCell('H6', (int) $totalQris, 6) . $this->strCell('I6', '', 6) . $this->strCell('J6', '', 6)
            . '</row>';

        foreach ([4, 5, 6] as $r) {
            $merges[] = "A{$r}:B{$r}";
            $merges[] = "C{$r}:E{$r}";
            $merges[] = "F{$r}:G{$r}";
            $merges[] = "H{$r}:J{$r}";
        }

        // Row 8: Sub-heading tabel
        $rows[] = '<row r="8" ht="20" customHeight="1">' . $this->strCell('A8', 'RINCIAN DAFTAR TRANSAKSI', 1) . '</row>';
        $merges[] = 'A8:J8';

        // Row 9: Header Tabel
        $headers = ['No', 'No. Invoice', 'Waktu Bayar', 'Pelanggan', 'Plat Nomor', 'Kendaraan', 'Kasir', 'Metode', 'Total', 'Status'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $headerCells = '';
        foreach ($headers as $idx => $title) {
            $headerCells .= $this->strCell($cols[$idx] . '9', $title, 7);
        }
        $rows[] = '<row r="9" ht="24" customHeight="1">' . $headerCells . '</row>';

        // Data Rows mulai dari Row 10
        $rowNum = 10;
        if ($transactions->isEmpty()) {
            $emptyCells = $this->strCell("A{$rowNum}", 'Tidak ada data transaksi lunas pada periode ini.', 9);
            for ($i = 1; $i < 10; $i++) {
                $emptyCells .= $this->strCell($cols[$i] . $rowNum, '', 9);
            }
            $rows[] = '<row r="' . $rowNum . '" ht="22" customHeight="1">' . $emptyCells . '</row>';
            $merges[] = "A{$rowNum}:J{$rowNum}";
            $rowNum++;
        } else {
            foreach ($transactions as $index => $trx) {
                $isEven = ($index % 2 === 1);
                $sLeft = $isEven ? 11 : 8;
                $sCenter = $isEven ? 12 : 9;
                $sCurrency = $isEven ? 13 : 10;
                $sStatus = $isEven ? 17 : 16;

                $waktuBayar = $trx->payment && $trx->payment->waktu_bayar
                    ? $trx->payment->waktu_bayar->format('d/m/Y H:i')
                    : $trx->created_at->format('d/m/Y H:i');
                $kendaraan = trim(($trx->vehicle->brand ?? '') . ' ' . ($trx->vehicle->model ?? '')) ?: '-';
                $kasir = $trx->payment && $trx->payment->user
                    ? $trx->payment->user->name
                    : ($trx->user->name ?? 'Kasir');
                $metode = strtoupper($trx->payment->metode ?? '-');

                $cells = $this->numCell("A{$rowNum}", $index + 1, $sCenter)
                    . $this->strCell("B{$rowNum}", (string) $trx->no_transaksi, $sLeft)
                    . $this->strCell("C{$rowNum}", $waktuBayar, $sCenter)
                    . $this->strCell("D{$rowNum}", (string) ($trx->customer->name ?? '-'), $sLeft)
                    . $this->strCell("E{$rowNum}", (string) ($trx->vehicle->plate_number ?? '-'), $sCenter)
                    . $this->strCell("F{$rowNum}", $kendaraan, $sLeft)
                    . $this->strCell("G{$rowNum}", $kasir, $sLeft)
                    . $this->strCell("H{$rowNum}", $metode, $sCenter)
                    . $this->numCell("I{$rowNum}", (int) $trx->total, $sCurrency)
                    . $this->strCell("J{$rowNum}", 'LUNAS', $sStatus);

                $rows[] = '<row r="' . $rowNum . '" ht="20" customHeight="1">' . $cells . '</row>';
                $rowNum++;
            }
        }

        // Footer Grand Total
        $footerCells = $this->strCell("A{$rowNum}", 'GRAND TOTAL OMZET', 14);
        for ($i = 1; $i <= 7; $i++) {
            $footerCells .= $this->strCell($cols[$i] . $rowNum, '', 14);
        }
        $footerCells .= $this->numCell("I{$rowNum}", (int) $totalOmzet, 15);
        $footerCells .= $this->strCell("J{$rowNum}", '', 14);
        $rows[] = '<row r="' . $rowNum . '" ht="22" customHeight="1">' . $footerCells . '</row>';
        $merges[] = "A{$rowNum}:H{$rowNum}";

        $mergeXml = '';
        foreach ($merges as $m) {
            $mergeXml .= '<mergeCell ref="' . $m . '"/>';
        }

        $colWidths = [6, 22, 18, 24, 15, 22, 18, 12, 18, 12];
        $colsXml = '<cols>';
        foreach ($colWidths as $i => $w) {
            $colIdx = $i + 1;
            $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . implode('', $rows) . '</sheetData>'
            . '<mergeCells count="' . count($merges) . '">' . $mergeXml . '</mergeCells>'
            . '</worksheet>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="11"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="6">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="18">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="3" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Laporan Transaksi" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }
}

