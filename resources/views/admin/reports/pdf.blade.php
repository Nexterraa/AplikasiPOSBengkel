<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - {{ $periodeLabel }}</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 24px;
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 13px;
            line-height: 1.45;
            color: #1e293b;
            background-color: #f1f5f9;
        }

        /* Toolbar Layar (Hilang saat dicetak / simpan PDF) */
        .print-toolbar {
            max-width: 210mm;
            margin: 0 auto 16px auto;
            padding: 12px 18px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }
        .toolbar-info h1 {
            margin: 0 0 2px 0;
            font-size: 15px;
            color: #0f172a;
        }
        .toolbar-info p {
            margin: 0;
            font-size: 12px;
            color: #64748b;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 6px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover { background: #f8fafc; }
        .btn-primary {
            background: #dc2626;
            color: #ffffff;
        }
        .btn-primary:hover { background: #b91c1c; }

        /* Lembar Kertas A4 */
        .sheet {
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 16mm 15mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }

        /* Kop Surat Resmi */
        .letterhead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 2px solid #0f172a;
        }
        .brand-title {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.4px;
            color: #0f172a;
        }
        .brand-sub {
            margin: 2px 0 0 0;
            font-size: 11.5px;
            color: #475569;
        }
        .doc-meta {
            text-align: right;
        }
        .doc-type {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 2px 8px;
            border-radius: 4px;
            margin-bottom: 4px;
        }
        .doc-period {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .doc-printed {
            font-size: 11px;
            color: #64748b;
        }

        /* Ringkasan Eksekutif */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        .summary-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 9px 10px;
            background: #f8fafc;
        }
        .summary-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 3px;
        }
        .summary-value {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .summary-value.omzet {
            color: #15803d;
        }

        /* Tabel Rincian */
        .section-title {
            margin: 0 0 8px 0;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #334155;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 20px;
        }
        table.report-table thead {
            display: table-header-group;
        }
        table.report-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        table.report-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: 700;
            text-align: left;
            padding: 7px 6px;
            border: 1px solid #1e293b;
            white-space: nowrap;
        }
        table.report-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        table.report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.report-table tfoot th {
            background-color: #e2e8f0;
            color: #0f172a;
            border: 1px solid #94a3b8;
            padding: 7px 6px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .mono {
            font-family: Consolas, "Courier New", monospace;
            font-variant-numeric: tabular-nums;
        }
        .sub-text {
            display: block;
            font-size: 9.5px;
            color: #64748b;
        }

        /* Blok Pengesahan */
        .footer-note {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 24px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .note-left {
            font-size: 10.5px;
            color: #64748b;
            max-width: 55%;
        }
        .signature-box {
            text-align: center;
            min-width: 180px;
            font-size: 11.5px;
        }
        .signature-space {
            height: 54px;
        }
        .signature-name {
            font-weight: 700;
            border-top: 1px solid #334155;
            padding-top: 4px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
            body {
                padding: 0;
                background: #ffffff;
            }
            .print-toolbar {
                display: none !important;
            }
            .sheet {
                max-width: 100%;
                min-height: auto;
                padding: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
            table.report-table th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .summary-box,
            table.report-table tbody tr:nth-child(even),
            table.report-table tfoot th,
            .doc-type {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <!-- Toolbar Layar -->
    <div class="print-toolbar">
        <div class="toolbar-info">
            <h1>Pratinjau Cetak Laporan PDF</h1>
            <p>Periode aktif: <strong>{{ $periodeLabel }}</strong> &bull; Total {{ $totalTransaksi }} transaksi lunas</p>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('admin.reports.index', request()->only(['bulan', 'tanggal_mulai', 'tanggal_akhir'])) }}" class="btn btn-secondary">
                &larr; Kembali
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Dokumen Cetak A4 -->
    <div class="sheet">
        <div class="letterhead">
            <div>
                <h2 class="brand-title">POS BENGKEL MOTOR</h2>
                <p class="brand-sub">Laporan Resmi Rekapitulasi Penjualan Sparepart &amp; Jasa Servis</p>
                <p class="brand-sub">Jl. Raya Bengkel No. 123 &bull; Telp/WA: 0812-3456-7890</p>
            </div>
            <div class="doc-meta">
                <span class="doc-type">Laporan Keuangan</span>
                <div class="doc-period">{{ $periodeLabel }}</div>
                <div class="doc-printed">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="summary-box">
                <div class="summary-label">Transaksi Lunas</div>
                <div class="summary-value">{{ number_format($totalTransaksi, 0, ',', '.') }} Trx</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Omzet</div>
                <div class="summary-value omzet">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Cash</div>
                <div class="summary-value">Rp {{ number_format($totalCash, 0, ',', '.') }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total QRIS</div>
                <div class="summary-value">Rp {{ number_format($totalQris, 0, ',', '.') }}</div>
            </div>
        </div>

        <h3 class="section-title">Rincian Transaksi Lunas</h3>
        <table class="report-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 4%;">No</th>
                    <th style="width: 19%;">No. Invoice</th>
                    <th class="text-center" style="width: 13%;">Waktu Bayar</th>
                    <th style="width: 18%;">Pelanggan</th>
                    <th style="width: 15%;">Kendaraan</th>
                    <th style="width: 11%;">Kasir</th>
                    <th class="text-center" style="width: 7%;">Metode</th>
                    <th class="text-right" style="width: 13%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $index => $trx)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="mono"><strong>{{ $trx->no_transaksi }}</strong></td>
                        <td class="text-center mono">{{ $trx->payment && $trx->payment->waktu_bayar ? $trx->payment->waktu_bayar->format('d/m/Y H:i') : $trx->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            {{ $trx->customer->name ?? '-' }}
                            @if (!empty($trx->customer->phone))
                                <span class="sub-text">{{ $trx->customer->phone }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="mono"><strong>{{ $trx->vehicle->plate_number ?? '-' }}</strong></span>
                            <span class="sub-text">{{ trim(($trx->vehicle->brand ?? '') . ' ' . ($trx->vehicle->model ?? '')) }}</span>
                        </td>
                        <td>{{ $trx->payment && $trx->payment->user ? $trx->payment->user->name : ($trx->user->name ?? 'Kasir') }}</td>
                        <td class="text-center">{{ strtoupper($trx->payment->metode ?? '-') }}</td>
                        <td class="text-right mono"><strong>Rp {{ number_format($trx->total, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 18px; color: #64748b;">
                            Tidak ada data transaksi lunas pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="7" class="text-right">GRAND TOTAL OMZET</th>
                    <th class="text-right mono">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

        <div class="footer-note">
            <div class="note-left">
                <strong>Catatan:</strong> Laporan ini hanya menghitung transaksi berstatus <em>LUNAS</em> berdasarkan tanggal pembayaran tercatat pada sistem.
            </div>
            <div class="signature-box">
                <div>Mengetahui, Admin Bengkel</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ Auth::user()->name }}</div>
            </div>
        </div>
    </div>
</body>
</html>
