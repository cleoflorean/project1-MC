<?php

namespace App\Http\Controllers;

use App\Models\Komplain;
use App\Services\LaporanKeuanganService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Menampilkan Halaman Laporan Keuangan (Mutasi Rekening Bersama per Bulan).
     */
    public function index(Request $request, LaporanKeuanganService $laporanKeuanganService)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $jenis = (string) $request->query('jenis', 'semua');
        $kategori = (string) $request->query('kategori', 'semua');
        $search = (string) $request->query('search', '');

        $laporan = $laporanKeuanganService->susunLaporanBulanan(
            $bulan,
            $tahun,
            $jenis,
            $kategori,
            $search,
            $request->user()
        );

        return view('admin.laporan', $laporan);
    }

    /**
     * Ekspor Laporan Mutasi Rekening Bersama ke format CSV (kompatibel Excel).
     */
    public function exportCsv(Request $request, LaporanKeuanganService $laporanKeuanganService): StreamedResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $jenis = (string) $request->query('jenis', 'semua');
        $kategori = (string) $request->query('kategori', 'semua');
        $search = (string) $request->query('search', '');

        $laporan = $laporanKeuanganService->susunLaporanBulanan(
            $bulan,
            $tahun,
            $jenis,
            $kategori,
            $search,
            $request->user()
        );

        $filename = 'laporan-mutasi-rekening-' . $laporan['periode']['kode'] . '.csv';

        return response()->streamDownload(function () use ($laporan) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar karakter dan kolom rapi saat dibuka di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN KEUANGAN - MUTASI REKENING BERSAMA TANI HARVEST']);
            fputcsv($handle, ['Periode', $laporan['periode']['label']]);
            fputcsv($handle, [
                'Rekening Bersama',
                $laporan['rekeningBersama']['nama_bank']
                    . ' - ' . $laporan['rekeningBersama']['nomor_rekening']
                    . ' a.n. ' . $laporan['rekeningBersama']['atas_nama'],
            ]);
            fputcsv($handle, ['Saldo Awal Bulan', number_format($laporan['ringkasan']['saldo_awal'], 2, '.', '')]);
            fputcsv($handle, ['Total Saldo Masuk (Kredit)', number_format($laporan['ringkasan']['total_masuk'], 2, '.', '')]);
            fputcsv($handle, ['Total Saldo Keluar (Debit)', number_format($laporan['ringkasan']['total_keluar'], 2, '.', '')]);
            fputcsv($handle, ['Saldo Akhir Bulan', number_format($laporan['ringkasan']['saldo_akhir'], 2, '.', '')]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Tanggal',
                'Waktu',
                'No. Referensi',
                'No. Pesanan',
                'Jenis Mutasi',
                'Kategori',
                'Pihak / Penerima',
                'Peran',
                'Bank Tujuan / Kanal',
                'No. Rekening',
                'Atas Nama',
                'Keterangan',
                'Saldo Masuk (Kredit)',
                'Saldo Keluar (Debit)',
                'Saldo Berjalan',
            ]);

            // Baris pembuka Saldo Awal
            fputcsv($handle, [
                $laporan['periode']['awal']->format('Y-m-d'),
                '00:00 WIB',
                '-',
                '-',
                'SALDO AWAL',
                'Saldo Awal Periode',
                '-',
                '-',
                '-',
                '-',
                '-',
                'Saldo awal rekening bersama per ' . $laporan['periode']['awal']->format('d/m/Y'),
                '0.00',
                '0.00',
                number_format($laporan['ringkasan']['saldo_awal'], 2, '.', ''),
            ]);

            foreach ($laporan['mutasi'] as $row) {
                fputcsv($handle, [
                    $row['tanggal']->format('Y-m-d'),
                    $row['waktu_formatted'],
                    $row['referensi'],
                    $row['no_pesanan'],
                    $row['jenis'] === 'masuk' ? 'MASUK (CR)' : 'KELUAR (DB)',
                    $row['label_kategori'],
                    $row['pihak_nama'],
                    $row['pihak_role'],
                    $row['nama_bank'],
                    $row['nomor_rekening'],
                    $row['atas_nama'],
                    trim($row['keterangan'] . ($row['rincian'] ? ' | ' . $row['rincian'] : '')),
                    number_format($row['kredit'], 2, '.', ''),
                    number_format($row['debit'], 2, '.', ''),
                    number_format($row['saldo'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // FUNGSI BARU: STRATEGI TINDAK TEGAS (BLOKIR PETANI & REFUND)
    public function tindakTegasKomplain($id)
    {
        $komplain = Komplain::with('pembayaran.penawaran.petani')->where('idKomplain', $id)->firstOrFail();
        $pembayaran = $komplain->pembayaran;
        $petani = $pembayaran->penawaran->petani;

        $pembayaran->update([
            'StatusPembayaran' => 'Ditolak',
            'StatusPesanan'    => 'Dibatalkan',
        ]);

        if ($petani) {
            $petani->update([
                'status' => 'Diblokir',
            ]);
        }

        $komplain->update([
            'status' => 'Selesai (Dana Dikembalikan)',
            'catatan_admin' => 'Petani terbukti melanggar. Pesanan dibatalkan, dana dikembalikan, dan akun petani diblokir.',
        ]);

        return back()->with('success', 'Tindakan tegas berhasil! Dana dikembalikan ke pembeli dan akun petani telah diblokir.');
    }

    // Mengupdate status komplain biasa
    public function updateStatusKomplain(Request $request, $id)
    {
        $komplain = Komplain::where('idKomplain', $id)->firstOrFail();

        $komplain->update([
            'status' => $request->status,
            'catatan_admin' => $request->catatan_admin,
        ]);

        return back()->with('success', 'Status komplain berhasil diperbarui!');
    }
}
