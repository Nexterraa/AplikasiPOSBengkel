<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $transaction->no_invoice ?? $transaction->no_transaksi }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #111;
            background: #e9ecef;
        }

        /* Toolbar layar */
        .toolbar {
            background: #fff;
            border-bottom: 1px solid #ccc;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .toolbar span { font-size: 13px; color: #555; }
        .btn {
            padding: 6px 14px;
            font-size: 13px;
            border-radius: 4px;
            cursor: pointer;
            border: 1px solid #aaa;
            background: #f8f9fa;
            text-decoration: none;
            color: #333;
        }
        .btn-print { background: #0d6efd; color: #fff; border-color: #0d6efd; }
        .btn + .btn { margin-left: 6px; }

        /* Halaman invoice */
        .page {
            max-width: 800px;
            margin: 24px auto 40px;
            background: #fff;
            padding: 32px 36px;
            border: 1px solid #ccc;
        }

        /* Header: nama bengkel kiri, nomor invoice kanan */
        .inv-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .bengkel-name { font-size: 20px; font-weight: bold; }
        .bengkel-sub  { font-size: 11px; color: #555; margin-top: 3px; }
        .inv-meta { text-align: right; }
        .inv-meta .label  { font-size: 11px; color: #777; }
        .inv-meta .nomor  { font-size: 15px; font-weight: bold; font-family: 'Courier New', monospace; }
        .inv-meta .tanggal { font-size: 11px; color: #555; margin-top: 2px; }
        .status-lunas {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 10px;
            border: 1px solid #198754;
            color: #198754;
            font-size: 11px;
            font-weight: bold;
            border-radius: 3px;
            letter-spacing: .5px;
        }

        /* Info pelanggan & kendaraan */
        .info-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
        }
        .info-col { flex: 1; }
        .info-col h6 {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .8px;
            color: #888;
            margin-bottom: 5px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 3px;
        }
        .info-col p { font-size: 13px; line-height: 1.6; }
        .info-col .sub { font-size: 12px; color: #555; }

        /* Keluhan */
        .keluhan {
            border-left: 3px solid #ffc107;
            padding: 6px 10px;
            background: #fffdf0;
            margin-bottom: 16px;
            font-size: 12px;
            color: #555;
        }
        .keluhan strong { color: #333; }

        /* Tabel item */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 12px;
        }
        table thead th {
            background: #f0f0f0;
            border-top: 1px solid #bbb;
            border-bottom: 1px solid #bbb;
            padding: 7px 8px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #444;
        }
        table thead th.r { text-align: right; }
        table thead th.c { text-align: center; }
        table tbody td { padding: 7px 8px; border-bottom: 1px solid #eee; vertical-align: middle; }
        table tbody td.r { text-align: right; }
        table tbody td.c { text-align: center; color: #555; }
        table tbody tr:last-child td { border-bottom: 1px solid #bbb; }

        /* Subtotal di tfoot */
        table tfoot td {
            padding: 5px 8px;
            font-size: 12px;
            color: #555;
        }
        table tfoot .total-row td {
            border-top: 2px solid #333;
            font-size: 14px;
            font-weight: bold;
            color: #111;
            padding-top: 8px;
        }

        /* Jenis item */
        .jenis {
            font-size: 10px;
            padding: 1px 7px;
            border-radius: 10px;
            border: 1px solid;
        }
        .jenis-jasa  { border-color: #6ea8fe; color: #0a58ca; }
        .jenis-part  { border-color: #aaa; color: #555; }
        .jenis-promo { border-color: #ffc107; color: #856404; }

        /* Bagian bawah: catatan kiri, ringkasan bayar kanan */
        .inv-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            margin-top: 10px;
        }

        .footer-notes { flex: 1; font-size: 11.5px; color: #555; }
        .footer-notes strong { display: block; color: #333; margin-bottom: 4px; }
        .footer-notes ul { padding-left: 16px; }
        .footer-notes li { margin-bottom: 2px; }

        .summary-box { width: 240px; }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px solid #eee;
            font-size: 12px;
        }
        .summary-row:last-child { border-bottom: none; }
        .summary-row .s-label { color: #666; }
        .summary-row .s-val   { font-weight: 600; }
        .grand {
            display: flex;
            justify-content: space-between;
            padding: 8px 0 6px;
            border-top: 2px solid #111;
            border-bottom: 2px solid #111;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        /* Tanda tangan */
        .sign { text-align: center; margin-top: 32px; padding-top: 6px; }
        .sign .sign-line { border-top: 1px solid #333; display: inline-block; min-width: 150px; padding-top: 4px; font-size: 13px; font-weight: bold; }
        .sign .sign-role { font-size: 11px; color: #777; margin-top: 2px; }

        /* ═══ PRINT ═══ */
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #fff; font-size: 11.5px; }
            .toolbar { display: none !important; }
            .page { max-width: 100%; margin: 0; border: none; padding: 0; box-shadow: none; }
            table tbody tr:nth-child(even) { background: none; }
        }
    </style>
</head>
<body>

{{-- Toolbar layar --}}
<div class="toolbar">
    <span>Invoice &mdash; {{ $transaction->no_invoice ?? $transaction->no_transaksi }}</span>
    <div>
        <a href="{{ route('transactions.show', $transaction) }}" class="btn">Kembali</a>
        <a href="{{ route('transactions.create') }}" class="btn">Transaksi Baru</a>
        <button class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</div>

<div class="page">

    {{-- Header --}}
    <div class="inv-header">
        <div>
            <div class="bengkel-name">POS Bengkel Motor</div>
            <div class="bengkel-sub">Jl. Raya Bengkel No. 123 &bull; Telp. 0812-3456-7890</div>
        </div>
        <div class="inv-meta">
            <div class="label">INVOICE</div>
            <div class="nomor">{{ $transaction->no_invoice ?? $transaction->no_transaksi }}</div>
            <div class="tanggal">
                {{ optional($transaction->payment?->waktu_bayar ? \Carbon\Carbon::parse($transaction->payment->waktu_bayar) : $transaction->created_at)->format('d/m/Y H:i') }} WIB
            </div>
            <div><span class="status-lunas">LUNAS</span></div>
        </div>
    </div>

    {{-- Info Pelanggan, Kendaraan, Pelaksana --}}
    <div class="info-row">
        <div class="info-col">
            <h6>Pelanggan</h6>
            <p><strong>{{ $transaction->customer->name ?? '-' }}</strong></p>
            <p class="sub">{{ $transaction->customer->phone ?? '-' }}</p>
        </div>
        <div class="info-col">
            <h6>Kendaraan</h6>
            <p><strong>{{ $transaction->vehicle->plate_number ?? '-' }}</strong></p>
            <p class="sub">
                {{ trim(($transaction->vehicle->brand ?? '') . ' ' . ($transaction->vehicle->model ?? '')) ?: '-' }}
                @if($transaction->vehicle?->year) ({{ $transaction->vehicle->year }})@endif
            </p>
        </div>
        <div class="info-col">
            <h6>Pelaksana</h6>
            <p>Kasir: <strong>{{ $transaction->payment?->user?->name ?? ($transaction->user->name ?? '-') }}</strong></p>
            <p class="sub">Mekanik: {{ $transaction->mekanik?->nama_mekanik ?? 'Tanpa Mekanik' }}</p>
        </div>
    </div>

    {{-- Keluhan --}}
    @if($transaction->keluhan)
    <div class="keluhan">
        <strong>Keluhan / Catatan:</strong> {{ $transaction->keluhan }}
    </div>
    @endif

    {{-- Tabel Rincian --}}
    @php
        $totalJasa = 0;
        $totalPart = 0;
    @endphp
    <table>
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:46%">Nama Item</th>
                <th class="c" style="width:12%">Jenis</th>
                <th class="r" style="width:16%">Harga</th>
                <th class="c" style="width:8%">Qty</th>
                <th class="r" style="width:14%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->details as $i => $d)
            @php
                $d->isJasa() ? ($totalJasa += $d->subtotal) : ($totalPart += $d->subtotal);
            @endphp
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td>{{ $d->nama_item }}</td>
                <td class="c">
                    @if($d->isJasa())
                        <span class="jenis jenis-jasa">Jasa</span>
                    @elseif($d->isPromo())
                        <span class="jenis jenis-promo">Promo</span>
                    @else
                        <span class="jenis jenis-part">Part</span>
                    @endif
                </td>
                <td class="r">{{ number_format($d->harga, 0, ',', '.') }}</td>
                <td class="c">{{ $d->jumlah }}</td>
                <td class="r"><strong>{{ number_format($d->subtotal, 0, ',', '.') }}</strong></td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            @if($totalJasa > 0 && $totalPart > 0)
            <tr>
                <td colspan="5" class="r" style="color:#777;">Subtotal Jasa</td>
                <td class="r" style="color:#555;">{{ number_format($totalJasa, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="5" class="r" style="color:#777;">Subtotal Sparepart</td>
                <td class="r" style="color:#555;">{{ number_format($totalPart, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td colspan="5" class="r">Total</td>
                <td class="r">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Footer: catatan + ringkasan bayar --}}
    <div class="inv-footer">
        <div class="footer-notes">
            <strong>Catatan:</strong>
            <ul>
                <li>Terima kasih telah mempercayakan servis kendaraan Anda.</li>
            </ul>
        </div>

        <div>
            <div class="summary-box">
                <div class="grand">
                    <span>Total Tagihan</span>
                    <span>Rp {{ number_format($transaction->total, 0, ',', '.') }}</span>
                </div>
                <div class="summary-row">
                    <span class="s-label">Metode Bayar</span>
                    <span class="s-val">{{ strtoupper($transaction->payment?->metode ?? 'Cash') }}</span>
                </div>
                <div class="summary-row">
                    <span class="s-label">Diterima</span>
                    <span class="s-val">Rp {{ number_format($transaction->payment?->jumlah_diterima ?? $transaction->total, 0, ',', '.') }}</span>
                </div>
                @if(strtolower($transaction->payment?->metode ?? 'cash') === 'cash')
                <div class="summary-row">
                    <span class="s-label">Kembalian</span>
                    <span class="s-val">Rp {{ number_format($transaction->payment?->kembalian ?? 0, 0, ',', '.') }}</span>
                </div>
                @endif
                @if($transaction->payment?->catatan)
                <div class="summary-row">
                    <span class="s-label">Catatan Bayar</span>
                    <span class="s-val">{{ $transaction->payment->catatan }}</span>
                </div>
                @endif
            </div>

            <div class="sign">
                <div style="font-size:11px; color:#777; margin-bottom:36px;">Hormat Kami,</div>
                <div class="sign-line">{{ $transaction->payment?->user?->name ?? ($transaction->user->name ?? '-') }}</div>
                <div class="sign-role">Kasir</div>
            </div>
        </div>
    </div>

</div>
</body>
</html>
