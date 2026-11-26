<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\ReportExcelExporter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman laporan transaksi lunas dengan ringkasan & filter periode.
     * Omzet dihitung berdasarkan tanggal pembayaran (payments.waktu_bayar) sesuai PRD.
     */
    public function index(Request $request): View
    {
        $report = $this->buildFilteredReportData($request);

        // Daftar transaksi dengan eager loading (mencegah N+1 query)
        $transactions = (clone $report['baseQuery'])
            ->with(['customer', 'vehicle', 'user', 'payment.user'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', [
            'transactions'   => $transactions,
            'totalTransaksi' => $report['totalTransaksi'],
            'totalOmzet'     => $report['totalOmzet'],
            'totalCash'      => $report['totalCash'],
            'totalQris'      => $report['totalQris'],
            'bulan'          => $report['bulan'],
            'tanggalMulai'   => $report['tanggalMulai'],
            'tanggalAkhir'   => $report['tanggalAkhir'],
            'periodeLabel'   => $report['periodeLabel'],
        ]);
    }

    /**
     * Export laporan transaksi lunas ke format Excel (.xlsx) asli.
     */
    public function exportExcel(Request $request, ReportExcelExporter $exporter): BinaryFileResponse
    {
        $report = $this->buildFilteredReportData($request);

        $transactions = (clone $report['baseQuery'])
            ->with(['customer', 'vehicle', 'user', 'payment.user'])
            ->latest('created_at')
            ->get();

        $xlsxPath = $exporter->generate(
            $transactions,
            $report['totalTransaksi'],
            $report['totalOmzet'],
            $report['totalCash'],
            $report['totalQris'],
            $report['periodeLabel']
        );

        $filename = 'laporan-transaksi-' . $report['fileSuffix'] . '.xlsx';

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Tampilkan halaman cetak / simpan PDF laporan transaksi lunas.
     */
    public function exportPdf(Request $request): View
    {
        $report = $this->buildFilteredReportData($request);

        $transactions = (clone $report['baseQuery'])
            ->with(['customer', 'vehicle', 'user', 'payment.user'])
            ->latest('created_at')
            ->get();

        return view('admin.reports.pdf', [
            'transactions'   => $transactions,
            'totalTransaksi' => $report['totalTransaksi'],
            'totalOmzet'     => $report['totalOmzet'],
            'totalCash'      => $report['totalCash'],
            'totalQris'      => $report['totalQris'],
            'periodeLabel'   => $report['periodeLabel'],
        ]);
    }

    /**
     * Tampilkan detail satu transaksi untuk laporan.
     */
    public function show(Transaction $transaction): View
    {
        // Hanya transaksi lunas yang bisa dilihat detail laporannya
        if (!$transaction->isLunas()) {
            abort(404, 'Transaksi tidak ditemukan atau belum lunas.');
        }

        $transaction->load([
            'customer',
            'vehicle',
            'mekanik',
            'user',
            'payment.user',
            'details.jasaServis',
            'details.sparepart',
        ]);

        return view('admin.reports.show', compact('transaction'));
    }

    /**
     * Bangun query dasar dan ringkasan metrik laporan sesuai filter bulan atau tanggal.
     *
     * @return array{
     *     baseQuery: Builder,
     *     totalTransaksi: int,
     *     totalOmzet: float,
     *     totalCash: float,
     *     totalQris: float,
     *     bulan: ?string,
     *     tanggalMulai: ?string,
     *     tanggalAkhir: ?string,
     *     periodeLabel: string,
     *     fileSuffix: string
     * }
     */
    private function buildFilteredReportData(Request $request): array
    {
        $request->validate([
            'bulan'         => ['nullable', 'date_format:Y-m'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'bulan.date_format'            => 'Format bulan tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $bulan        = $request->input('bulan');
        $tanggalMulai = $bulan ? null : $request->input('tanggal_mulai');
        $tanggalAkhir = $bulan ? null : $request->input('tanggal_akhir');

        // Query dasar: transaksi lunas yang punya data pembayaran
        // Filter berdasarkan tanggal pembayaran (waktu_bayar) sesuai PRD
        $baseQuery = Transaction::query()
            ->where('status', 'lunas')
            ->whereHas('payment', function ($q) use ($bulan, $tanggalMulai, $tanggalAkhir) {
                if ($bulan) {
                    $date = Carbon::createFromFormat('Y-m', $bulan);
                    $q->whereYear('waktu_bayar', $date->year)
                        ->whereMonth('waktu_bayar', $date->month);
                } else {
                    if ($tanggalMulai) {
                        $q->whereDate('waktu_bayar', '>=', $tanggalMulai);
                    }
                    if ($tanggalAkhir) {
                        $q->whereDate('waktu_bayar', '<=', $tanggalAkhir);
                    }
                }
            });

        // Ringkasan data: hitung di database, bukan di PHP
        $totalTransaksi = (clone $baseQuery)->count();
        $totalOmzet     = (float) (clone $baseQuery)->sum('total');

        $totalCash = (float) (clone $baseQuery)->whereHas('payment', function ($q) {
            $q->where('metode', 'cash');
        })->sum('total');

        $totalQris = (float) (clone $baseQuery)->whereHas('payment', function ($q) {
            $q->where('metode', 'qris');
        })->sum('total');

        [$periodeLabel, $fileSuffix] = $this->formatPeriode($bulan, $tanggalMulai, $tanggalAkhir);

        return compact(
            'baseQuery',
            'totalTransaksi',
            'totalOmzet',
            'totalCash',
            'totalQris',
            'bulan',
            'tanggalMulai',
            'tanggalAkhir',
            'periodeLabel',
            'fileSuffix'
        );
    }

    /**
     * Format label periode yang mudah dibaca serta suffix nama file export.
     *
     * @return array{0: string, 1: string}
     */
    private function formatPeriode(?string $bulan, ?string $tanggalMulai, ?string $tanggalAkhir): array
    {
        if ($bulan) {
            $date = Carbon::createFromFormat('Y-m', $bulan);
            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $label = 'Bulan ' . ($namaBulan[$date->month] ?? $date->format('m')) . ' ' . $date->year;

            return [$label, $bulan];
        }

        if ($tanggalMulai || $tanggalAkhir) {
            $awal  = $tanggalMulai ? Carbon::parse($tanggalMulai)->format('d/m/Y') : 'Awal';
            $akhir = $tanggalAkhir ? Carbon::parse($tanggalAkhir)->format('d/m/Y') : 'Sekarang';
            $suffix = ($tanggalMulai ?: 'awal') . '-sd-' . ($tanggalAkhir ?: 'sekarang');

            return [$awal . ' s.d. ' . $akhir, $suffix];
        }

        return ['Semua Periode', 'semua-' . now()->format('Ymd')];
    }
}
