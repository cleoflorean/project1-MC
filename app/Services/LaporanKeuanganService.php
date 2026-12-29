<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pencairan;
use App\Models\Refund;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LaporanKeuanganService
{
    public const DAFTAR_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Susun data laporan mutasi rekening bersama per bulan.
     */
    public function susunLaporanBulanan(
        int $bulan,
        int $tahun,
        string $jenis = 'semua',
        string $kategori = 'semua',
        string $search = '',
        ?User $adminUser = null
    ): array {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $jenis = in_array($jenis, ['semua', 'masuk', 'keluar'], true) ? $jenis : 'semua';
        $kategori = in_array($kategori, ['semua', 'pembayaran', 'petani', 'kurir', 'refund'], true) ? $kategori : 'semua';
        $search = trim($search);

        $periodStart = Carbon::create($tahun, $bulan, 1, 0, 0, 0)->startOfMonth();
        $periodEnd = Carbon::create($tahun, $bulan, 1, 0, 0, 0)->endOfMonth();

        // 1. Ambil info rekening bersama admin
        $rekeningBersama = $this->ambilInfoRekeningBersama($adminUser);

        // 2. Kumpulkan seluruh mutasi terealisasi (Masuk & Keluar) + antrean pencairan
        [$semuaMutasi, $semuaAntrean, $tahunTersedia] = $this->kumpulkanSemuaMutasi();

        // Urutkan kronologis menaik untuk menghitung saldo berjalan secara akurat
        $semuaMutasi = $semuaMutasi->sort(function (array $a, array $b) {
            $cmpTanggal = $a['tanggal']->getTimestamp() <=> $b['tanggal']->getTimestamp();
            if ($cmpTanggal !== 0) {
                return $cmpTanggal;
            }

            $cmpTipe = $a['urutan_tipe'] <=> $b['urutan_tipe'];
            if ($cmpTipe !== 0) {
                return $cmpTipe;
            }

            return strcmp((string) $a['sort_key'], (string) $b['sort_key']);
        })->values();

        // 3. Hitung Saldo Awal Bulan (akumulasi seluruh mutasi sebelum awal bulan terpilih)
        $saldoAwal = 0.0;
        $mutasiBulanIni = collect();

        foreach ($semuaMutasi as $item) {
            /** @var Carbon $tgl */
            $tgl = $item['tanggal'];
            if ($tgl->lt($periodStart)) {
                $saldoAwal += $item['kredit'] - $item['debit'];
            } elseif ($tgl->lte($periodEnd)) {
                $mutasiBulanIni->push($item);
            }
        }

        // 4. Hitung Saldo Berjalan (running balance) pada periode bulan terpilih
        $runningSaldo = $saldoAwal;
        $totalMasuk = 0.0;
        $jumlahMasuk = 0;
        $totalKeluar = 0.0;
        $jumlahKeluar = 0;
        $totalKeluarPetani = 0.0;
        $jumlahKeluarPetani = 0;
        $totalKeluarKurir = 0.0;
        $jumlahKeluarKurir = 0;
        $totalKeluarRefund = 0.0;
        $jumlahKeluarRefund = 0;
        $totalKomisiBulanIni = 0.0;

        $mutasiDenganSaldo = $mutasiBulanIni->map(function (array $item) use (
            &$runningSaldo,
            &$totalMasuk,
            &$jumlahMasuk,
            &$totalKeluar,
            &$jumlahKeluar,
            &$totalKeluarPetani,
            &$jumlahKeluarPetani,
            &$totalKeluarKurir,
            &$jumlahKeluarKurir,
            &$totalKeluarRefund,
            &$jumlahKeluarRefund,
            &$totalKomisiBulanIni
        ) {
            $runningSaldo += $item['kredit'] - $item['debit'];
            $item['saldo'] = $runningSaldo;

            if ($item['jenis'] === 'masuk') {
                $totalMasuk += $item['kredit'];
                $jumlahMasuk++;
                $totalKomisiBulanIni += (float) ($item['biaya_layanan'] ?? 0);
            } else {
                $totalKeluar += $item['debit'];
                $jumlahKeluar++;

                if ($item['kategori'] === 'petani') {
                    $totalKeluarPetani += $item['debit'];
                    $jumlahKeluarPetani++;
                } elseif ($item['kategori'] === 'kurir') {
                    $totalKeluarKurir += $item['debit'];
                    $jumlahKeluarKurir++;
                } elseif ($item['kategori'] === 'refund') {
                    $totalKeluarRefund += $item['debit'];
                    $jumlahKeluarRefund++;
                }
            }

            return $item;
        });

        $saldoAkhir = $saldoAwal + $totalMasuk - $totalKeluar;

        // 5. Terapkan filter tampilan (saldo berjalan tetap mencerminkan posisi riil rekening)
        $mutasiTampil = $mutasiDenganSaldo->filter(function (array $item) use ($jenis, $kategori, $search) {
            if ($jenis !== 'semua' && $item['jenis'] !== $jenis) {
                return false;
            }

            if ($kategori !== 'semua' && $item['kategori'] !== $kategori) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $item['referensi'] ?? '',
                    $item['no_pesanan'] ?? '',
                    $item['keterangan'] ?? '',
                    $item['rincian'] ?? '',
                    $item['pihak_nama'] ?? '',
                    $item['pihak_username'] ?? '',
                    $item['pihak_role'] ?? '',
                    $item['nama_bank'] ?? '',
                    $item['nomor_rekening'] ?? '',
                    $item['atas_nama'] ?? '',
                    $item['kanal'] ?? '',
                ]));

                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // 6. Antrean pencairan aktif (seluruh pencairan yang belum ditransfer agar tidak terlewat lintas bulan)
        $antreanAktif = $semuaAntrean
            ->sortByDesc(fn (array $row) => $row['tanggal']->getTimestamp())
            ->values();

        $totalAntreanPencairan = (float) $antreanAktif->sum('nominal');

        // 7. Tahun tersedia untuk dropdown
        $tahunTersedia = $tahunTersedia
            ->push((int) now()->year)
            ->push($tahun)
            ->unique()
            ->sortDesc()
            ->values();

        $prevPeriod = $periodStart->copy()->subMonth();
        $nextPeriod = $periodStart->copy()->addMonth();

        $isFiltered = $jenis !== 'semua' || $kategori !== 'semua' || $search !== '';

        return [
            'rekeningBersama' => $rekeningBersama,
            'periode' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'nama_bulan' => self::DAFTAR_BULAN[$bulan],
                'label' => self::DAFTAR_BULAN[$bulan] . ' ' . $tahun,
                'kode' => sprintf('%04d-%02d', $tahun, $bulan),
                'awal' => $periodStart,
                'akhir' => $periodEnd,
                'prev' => ['bulan' => (int) $prevPeriod->month, 'tahun' => (int) $prevPeriod->year],
                'next' => ['bulan' => (int) $nextPeriod->month, 'tahun' => (int) $nextPeriod->year],
                'daftar_bulan' => self::DAFTAR_BULAN,
                'daftar_tahun' => $tahunTersedia->all(),
            ],
            'ringkasan' => [
                'saldo_awal' => $saldoAwal,
                'total_masuk' => $totalMasuk,
                'jumlah_masuk' => $jumlahMasuk,
                'total_keluar' => $totalKeluar,
                'jumlah_keluar' => $jumlahKeluar,
                'total_keluar_petani' => $totalKeluarPetani,
                'jumlah_keluar_petani' => $jumlahKeluarPetani,
                'total_keluar_kurir' => $totalKeluarKurir,
                'jumlah_keluar_kurir' => $jumlahKeluarKurir,
                'total_keluar_refund' => $totalKeluarRefund,
                'jumlah_keluar_refund' => $jumlahKeluarRefund,
                'total_komisi' => $totalKomisiBulanIni,
                'mutasi_bersih' => $totalMasuk - $totalKeluar,
                'saldo_akhir' => $saldoAkhir,
                'total_antrean_pencairan' => $totalAntreanPencairan,
                'jumlah_antrean_pencairan' => $antreanAktif->count(),
            ],
            'mutasi' => $mutasiTampil,
            'mutasi_total_count' => $mutasiDenganSaldo->count(),
            'filtered_totals' => [
                'is_filtered' => $isFiltered,
                'total_masuk' => (float) $mutasiTampil->sum('kredit'),
                'total_keluar' => (float) $mutasiTampil->sum('debit'),
                'jumlah_baris' => $mutasiTampil->count(),
            ],
            'antrean_pencairan' => $antreanAktif,
            'filter' => [
                'jenis' => $jenis,
                'kategori' => $kategori,
                'search' => $search,
            ],
        ];
    }

    /**
     * Ambil informasi Rekening Bersama dari akun admin.
     */
    private function ambilInfoRekeningBersama(?User $adminUser): array
    {
        $admin = $adminUser;
        if (!$admin || $admin->role !== 'admin') {
            $admin = User::where('role', 'admin')->first();
        }

        if ($admin) {
            $admin->loadMissing(['rekening', 'profile']);
        }

        $rekening = $admin?->rekening;

        return [
            'nama_bank' => $rekening?->NamaBank ?: 'Midtrans / Rekening Bersama',
            'nomor_rekening' => $rekening?->NoRekening ?: 'Belum diatur',
            'atas_nama' => $rekening?->AtasNama ?: ($admin?->profile?->NamaLengkap ?: 'Tani Harvest Escrow'),
            'terkonfigurasi' => (bool) ($rekening && $rekening->NamaBank && $rekening->NoRekening),
        ];
    }

    /**
     * Kumpulkan seluruh mutasi rekening bersama (Masuk dari Pembayaran, Keluar ke Petani/Kurir & Refund).
     *
     * @return array{0: Collection, 1: Collection, 2: Collection}
     */
    private function kumpulkanSemuaMutasi(): array
    {
        $mutasi = collect();
        $antrean = collect();
        $tahunTersedia = collect();

        // A. Ambil semua pembayaran yang telah berhasil masuk ke rekening bersama
        $pembayarans = Pembayaran::with([
            'penawaran.permintaan.user.profile',
            'penawaran.permintaan.user.rekening',
            'penawaran.permintaan.komoditas',
            'penawaran.petani.profile',
            'penawaran.petani.rekening',
            'pengiriman.kurir.kurir',
            'pengiriman.kurir.profile',
            'pengiriman.kurir.rekening',
            'pencairans',
        ])->get();

        // Peta pencairan per pembayaran agar tidak terjadi pencatatan ganda pada data legacy
        $petaPencairanAda = [];

        foreach ($pembayarans as $pembayaran) {
            if (!$this->adalahPembayaranMasuk($pembayaran)) {
                continue;
            }

            $tanggalMasuk = $this->parseTanggal($pembayaran->WaktuBayar ?? $pembayaran->created_at);
            $tahunTersedia->push((int) $tanggalMasuk->year);

            $pembeli = $pembayaran->penawaran?->permintaan?->user;
            $komoditas = $pembayaran->penawaran?->permintaan?->komoditas?->namatanaman;
            $jumlahTawar = $pembayaran->penawaran?->JumlahTawar;
            $noPesanan = $pembayaran->no_pesanan ?: ('#' . $pembayaran->idPembayaran);
            $kanal = $this->formatKanalPembayaran($pembayaran);

            $rincianBagian = [];
            if ($komoditas) {
                $rincianBagian[] = $komoditas . ($jumlahTawar ? ' (' . $jumlahTawar . ' kg)' : '');
            }
            $rincianBagian[] = 'Barang Rp ' . number_format((float) $pembayaran->hak_petani, 0, ',', '.')
                . ' • Ongkir Rp ' . number_format((float) $pembayaran->hak_kurir, 0, ',', '.')
                . ' • Layanan Rp ' . number_format((float) $pembayaran->hak_admin, 0, ',', '.');

            $mutasi->push([
                'tanggal' => $tanggalMasuk,
                'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalMasuk),
                'waktu_formatted' => $tanggalMasuk->format('H:i') . ' WIB',
                'urutan_tipe' => 1,
                'sort_key' => 'IN-' . str_pad((string) $pembayaran->idPembayaran, 10, '0', STR_PAD_LEFT),
                'referensi' => $pembayaran->transaction_id ?: $noPesanan,
                'no_pesanan' => $noPesanan,
                'jenis' => 'masuk',
                'kategori' => 'pembayaran',
                'label_kategori' => 'Pembayaran Masuk',
                'keterangan' => 'Dana masuk pembayaran pesanan ' . $noPesanan,
                'rincian' => implode(' — ', $rincianBagian),
                'pihak_nama' => $this->ambilNamaPengguna($pembeli, 'Pembeli'),
                'pihak_username' => $pembeli?->username ?? '-',
                'pihak_role' => 'Pembeli',
                'nama_bank' => $pembeli?->rekening?->NamaBank ?: $kanal,
                'nomor_rekening' => $pembeli?->rekening?->NoRekening ?: '-',
                'atas_nama' => $pembeli?->rekening?->AtasNama ?: ($this->ambilNamaPengguna($pembeli, 'Pembeli')),
                'kanal' => $kanal,
                'kredit' => (float) $pembayaran->TotalBayar,
                'debit' => 0.0,
                'biaya_layanan' => (float) $pembayaran->hak_admin,
                'status' => 'Masuk Rekening',
            ]);

            foreach ($pembayaran->pencairans as $pencairanRow) {
                $petaPencairanAda[$pembayaran->idPembayaran][strtolower(trim((string) $pencairanRow->jenis_penerima))] = true;
            }
        }

        // B. Ambil semua catatan pencairan (transfer ke Petani dan Kurir)
        $pencairans = Pencairan::with([
            'pembayaran.penawaran.permintaan.komoditas',
            'pembayaran.pengiriman',
            'penerima.profile',
            'penerima.kurir',
            'penerima.rekening',
        ])->get();

        foreach ($pencairans as $pencairan) {
            $statusLower = strtolower(trim((string) $pencairan->status_pencairan));
            $jenisLower = strtolower(trim((string) $pencairan->jenis_penerima));
            $isKurir = $jenisLower === 'kurir';
            $kategoriPenerima = $isKurir ? 'kurir' : 'petani';
            $labelPenerima = $isKurir ? 'Kurir' : 'Petani';

            $pembayaran = $pencairan->pembayaran;
            $noPesanan = $pembayaran?->no_pesanan ?: ('#' . $pencairan->idPembayaran);
            $komoditas = $pembayaran?->penawaran?->permintaan?->komoditas?->namatanaman;
            $noResi = $pembayaran?->pengiriman?->no_resi;

            $penerima = $pencairan->penerima;
            $namaPenerima = $this->ambilNamaPengguna($penerima, $labelPenerima);
            $namaBank = $pencairan->nama_bank ?: ($penerima?->rekening?->NamaBank ?: '-');
            $noRekening = $pencairan->nomor_rekening ?: ($penerima?->rekening?->NoRekening ?: '-');
            $atasNama = $pencairan->nama_pemilik_rekening ?: ($penerima?->rekening?->AtasNama ?: $namaPenerima);

            if ($statusLower === 'berhasil') {
                $tanggalKeluar = $this->parseTanggal(
                    $pencairan->waktu_berhasil
                        ?? $pencairan->updated_at
                        ?? $pencairan->created_at
                );
                $tahunTersedia->push((int) $tanggalKeluar->year);

                $keterangan = $isKurir
                    ? 'Transfer ongkos kirim ke Kurir (' . $noPesanan . ')'
                    : 'Transfer pencairan hasil panen ke Petani (' . $noPesanan . ')';

                $rincianParts = [];
                if ($isKurir && $noResi) {
                    $rincianParts[] = 'Resi: ' . $noResi;
                } elseif (!$isKurir && $komoditas) {
                    $rincianParts[] = 'Komoditas: ' . $komoditas;
                }
                if ($pencairan->iris_reference) {
                    $rincianParts[] = 'Ref Iris: ' . $pencairan->iris_reference;
                }

                $mutasi->push([
                    'tanggal' => $tanggalKeluar,
                    'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalKeluar),
                    'waktu_formatted' => $tanggalKeluar->format('H:i') . ' WIB',
                    'urutan_tipe' => $isKurir ? 3 : 2,
                    'sort_key' => 'OUT-PC-' . str_pad((string) $pencairan->idPencairan, 10, '0', STR_PAD_LEFT),
                    'referensi' => $pencairan->iris_reference ?: $noPesanan,
                    'no_pesanan' => $noPesanan,
                    'jenis' => 'keluar',
                    'kategori' => $kategoriPenerima,
                    'label_kategori' => 'Transfer ke ' . $labelPenerima,
                    'keterangan' => $keterangan,
                    'rincian' => implode(' • ', $rincianParts),
                    'pihak_nama' => $namaPenerima,
                    'pihak_username' => $penerima?->username ?? '-',
                    'pihak_role' => $labelPenerima,
                    'nama_bank' => $namaBank,
                    'nomor_rekening' => $noRekening,
                    'atas_nama' => $atasNama,
                    'kanal' => $pencairan->iris_reference ? 'Midtrans Iris' : 'Transfer Bank',
                    'kredit' => 0.0,
                    'debit' => (float) $pencairan->nominal,
                    'biaya_layanan' => 0.0,
                    'status' => 'Transfer Berhasil',
                ]);
            } elseif (!in_array($statusLower, ['gagal', 'dibatalkan', 'ditolak'], true)) {
                $tanggalAntrean = $this->parseTanggal(
                    $pencairan->waktu_diajukan
                        ?? $pencairan->created_at
                        ?? $pencairan->updated_at
                );
                $tahunTersedia->push((int) $tanggalAntrean->year);

                $bankLive = $pencairan->nama_bank ?: ($penerima?->rekening?->NamaBank ?: '');
                $norekLive = $pencairan->nomor_rekening ?: ($penerima?->rekening?->NoRekening ?: '');
                $atasNamaLive = $pencairan->nama_pemilik_rekening ?: ($penerima?->rekening?->AtasNama ?: '');
                $rekeningLengkap = $bankLive !== '' && $norekLive !== '' && $atasNamaLive !== '';

                $antrean->push([
                    'id_pencairan' => $pencairan->idPencairan,
                    'id_pembayaran' => $pencairan->idPembayaran,
                    'tanggal' => $tanggalAntrean,
                    'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalAntrean),
                    'waktu_formatted' => $tanggalAntrean->format('H:i') . ' WIB',
                    'no_pesanan' => $noPesanan,
                    'kategori' => $kategoriPenerima,
                    'pihak_role' => $labelPenerima,
                    'pihak_nama' => $namaPenerima,
                    'pihak_username' => $penerima?->username ?? '-',
                    'nama_bank' => $bankLive ?: 'Belum diatur',
                    'nomor_rekening' => $norekLive ?: 'Belum diatur',
                    'atas_nama' => $atasNamaLive ?: 'Belum diatur',
                    'rekening_lengkap' => $rekeningLengkap,
                    'nominal' => (float) $pencairan->nominal,
                    'status_pencairan' => $rekeningLengkap && $statusLower === 'menunggu data rekening'
                        ? 'Siap Ditransfer'
                        : ($pencairan->status_pencairan ?: 'Menunggu Transfer'),
                ]);
            }
        }

        // C. Fallback data lama: pembayaran berstatus 'Dana Dicairkan' yang belum punya baris di tabel pencairans
        foreach ($pembayarans as $pembayaran) {
            if (strtolower(trim((string) $pembayaran->StatusPembayaran)) !== 'dana dicairkan') {
                continue;
            }

            $noPesanan = $pembayaran->no_pesanan ?: ('#' . $pembayaran->idPembayaran);
            $komoditas = $pembayaran->penawaran?->permintaan?->komoditas?->namatanaman;
            $noResi = $pembayaran->pengiriman?->no_resi;
            $tanggalCair = $this->parseTanggal(
                $pembayaran->pengiriman?->WaktuSelesai
                    ?? $pembayaran->updated_at
                    ?? $pembayaran->WaktuBayar
                    ?? $pembayaran->created_at
            );

            // Fallback Petani
            if (empty($petaPencairanAda[$pembayaran->idPembayaran]['petani']) && $pembayaran->hak_petani > 0) {
                $petani = $pembayaran->penawaran?->petani;
                $namaPetani = $this->ambilNamaPengguna($petani, 'Petani');
                $tahunTersedia->push((int) $tanggalCair->year);

                $mutasi->push([
                    'tanggal' => $tanggalCair,
                    'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalCair),
                    'waktu_formatted' => $tanggalCair->format('H:i') . ' WIB',
                    'urutan_tipe' => 2,
                    'sort_key' => 'OUT-LG-P-' . str_pad((string) $pembayaran->idPembayaran, 10, '0', STR_PAD_LEFT),
                    'referensi' => $noPesanan,
                    'no_pesanan' => $noPesanan,
                    'jenis' => 'keluar',
                    'kategori' => 'petani',
                    'label_kategori' => 'Transfer ke Petani',
                    'keterangan' => 'Transfer pencairan hasil panen ke Petani (' . $noPesanan . ')',
                    'rincian' => $komoditas ? 'Komoditas: ' . $komoditas : 'Pencairan dana pesanan selesai',
                    'pihak_nama' => $namaPetani,
                    'pihak_username' => $petani?->username ?? '-',
                    'pihak_role' => 'Petani',
                    'nama_bank' => $petani?->rekening?->NamaBank ?: '-',
                    'nomor_rekening' => $petani?->rekening?->NoRekening ?: '-',
                    'atas_nama' => $petani?->rekening?->AtasNama ?: $namaPetani,
                    'kanal' => 'Transfer Rekening Bersama',
                    'kredit' => 0.0,
                    'debit' => (float) $pembayaran->hak_petani,
                    'biaya_layanan' => 0.0,
                    'status' => 'Dana Dicairkan',
                ]);
            }

            // Fallback Kurir
            if (empty($petaPencairanAda[$pembayaran->idPembayaran]['kurir']) && $pembayaran->hak_kurir > 0) {
                $kurir = $pembayaran->pengiriman?->kurir;
                $namaKurir = $this->ambilNamaPengguna($kurir, 'Kurir');
                $tahunTersedia->push((int) $tanggalCair->year);

                $mutasi->push([
                    'tanggal' => $tanggalCair,
                    'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalCair),
                    'waktu_formatted' => $tanggalCair->format('H:i') . ' WIB',
                    'urutan_tipe' => 3,
                    'sort_key' => 'OUT-LG-K-' . str_pad((string) $pembayaran->idPembayaran, 10, '0', STR_PAD_LEFT),
                    'referensi' => $noPesanan,
                    'no_pesanan' => $noPesanan,
                    'jenis' => 'keluar',
                    'kategori' => 'kurir',
                    'label_kategori' => 'Transfer ke Kurir',
                    'keterangan' => 'Transfer ongkos kirim ke Kurir (' . $noPesanan . ')',
                    'rincian' => $noResi ? 'Resi: ' . $noResi : 'Pencairan biaya pengiriman',
                    'pihak_nama' => $namaKurir,
                    'pihak_username' => $kurir?->username ?? '-',
                    'pihak_role' => 'Kurir',
                    'nama_bank' => $kurir?->rekening?->NamaBank ?: '-',
                    'nomor_rekening' => $kurir?->rekening?->NoRekening ?: '-',
                    'atas_nama' => $kurir?->rekening?->AtasNama ?: $namaKurir,
                    'kanal' => 'Transfer Rekening Bersama',
                    'kredit' => 0.0,
                    'debit' => (float) $pembayaran->hak_kurir,
                    'biaya_layanan' => 0.0,
                    'status' => 'Dana Dicairkan',
                ]);
            }
        }

        // D. Ambil semua Refund yang telah berhasil ditransfer kembali ke Pembeli
        $refunds = Refund::with([
            'pembayaran',
            'user.profile',
            'user.rekening',
        ])->get();

        foreach ($refunds as $refund) {
            if (strtolower(trim((string) $refund->status_refund)) !== 'berhasil') {
                continue;
            }

            $tanggalRefund = $this->parseTanggal(
                $refund->waktu_refund
                    ?? $refund->updated_at
                    ?? $refund->created_at
            );
            $tahunTersedia->push((int) $tanggalRefund->year);

            $noPesanan = $refund->pembayaran?->no_pesanan ?: ('#' . $refund->idPembayaran);
            $pembeli = $refund->user;
            $namaPembeli = $this->ambilNamaPengguna($pembeli, 'Pembeli');
            $alasanSingkat = mb_strimwidth((string) ($refund->alasan_refund ?? ''), 0, 90, '...');

            $mutasi->push([
                'tanggal' => $tanggalRefund,
                'tanggal_formatted' => $this->formatTanggalIndonesia($tanggalRefund),
                'waktu_formatted' => $tanggalRefund->format('H:i') . ' WIB',
                'urutan_tipe' => 4,
                'sort_key' => 'OUT-RF-' . str_pad((string) $refund->idRefund, 10, '0', STR_PAD_LEFT),
                'referensi' => 'REF-' . $refund->idRefund,
                'no_pesanan' => $noPesanan,
                'jenis' => 'keluar',
                'kategori' => 'refund',
                'label_kategori' => 'Refund ke Pembeli',
                'keterangan' => 'Pengembalian dana (Refund) pesanan ' . $noPesanan,
                'rincian' => $alasanSingkat ?: 'Pengembalian dana ke rekening pembeli',
                'pihak_nama' => $namaPembeli,
                'pihak_username' => $pembeli?->username ?? '-',
                'pihak_role' => 'Pembeli',
                'nama_bank' => $refund->nama_bank ?: ($pembeli?->rekening?->NamaBank ?: '-'),
                'nomor_rekening' => $refund->nomor_rekening ?: ($pembeli?->rekening?->NoRekening ?: '-'),
                'atas_nama' => $refund->nama_pemilik_rekening ?: ($pembeli?->rekening?->AtasNama ?: $namaPembeli),
                'kanal' => 'Transfer Refund',
                'kredit' => 0.0,
                'debit' => (float) $refund->nominal_refund,
                'biaya_layanan' => 0.0,
                'status' => 'Refund Berhasil',
            ]);
        }

        return [$mutasi, $antrean, $tahunTersedia];
    }

    private function adalahPembayaranMasuk(Pembayaran $pembayaran): bool
    {
        $statusBayar = strtolower(trim((string) ($pembayaran->StatusPembayaran ?? '')));
        $statusMidtrans = strtolower(trim((string) ($pembayaran->transaction_status ?? '')));

        if (in_array($statusBayar, ['ditolak', 'dibatalkan'], true)) {
            return false;
        }

        if (in_array($statusMidtrans, ['cancel', 'expire', 'deny'], true)) {
            return false;
        }

        $terbayar = in_array($statusBayar, ['lunas', 'sudah dibayar', 'dana diterima', 'dana dicairkan'], true)
            || in_array($statusMidtrans, ['settlement', 'capture'], true);

        return $terbayar && (float) $pembayaran->TotalBayar > 0;
    }

    private function ambilNamaPengguna(?User $user, string $fallback): string
    {
        if (!$user) {
            return $fallback;
        }

        if ($user->role === 'kurir' && !empty($user->kurir?->NamaLengkap)) {
            return (string) $user->kurir->NamaLengkap;
        }

        if (!empty($user->profile?->NamaLengkap)) {
            return (string) $user->profile->NamaLengkap;
        }

        return $user->username ?: $fallback;
    }

    private function formatKanalPembayaran(Pembayaran $pembayaran): string
    {
        $paymentType = strtolower(trim((string) ($pembayaran->payment_type ?? '')));
        $map = [
            'bank_transfer' => 'Midtrans (Virtual Account)',
            'echannel' => 'Midtrans (Mandiri Bill)',
            'permata' => 'Midtrans (Permata VA)',
            'qris' => 'Midtrans (QRIS)',
            'gopay' => 'Midtrans (GoPay)',
            'shopeepay' => 'Midtrans (ShopeePay)',
            'credit_card' => 'Midtrans (Kartu Kredit)',
            'cstore' => 'Midtrans (Minimarket)',
        ];

        if ($paymentType !== '' && isset($map[$paymentType])) {
            return $map[$paymentType];
        }

        if ($paymentType !== '') {
            return 'Midtrans (' . ucwords(str_replace('_', ' ', $paymentType)) . ')';
        }

        if (!empty($pembayaran->BuktiTransfer)) {
            return 'Transfer Bank Manual';
        }

        return 'Midtrans / Rekening Bersama';
    }

    private function parseTanggal(mixed $value): Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy();
        }

        if (!empty($value)) {
            return Carbon::parse($value);
        }

        return now();
    }

    private function formatTanggalIndonesia(Carbon $tanggal): string
    {
        $bulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $tanggal->format('d') . ' ' . ($bulanSingkat[(int) $tanggal->month] ?? $tanggal->format('M')) . ' ' . $tanggal->format('Y');
    }
}
