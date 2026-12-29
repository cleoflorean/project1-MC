<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Pembayaran;
use App\Models\Pencairan;
use App\Models\User;
use App\Models\Profile; 
use App\Models\Rekening;
use App\Models\Pengiriman; // <-- WAJIB DITAMBAHKAN AGAR BISA AKSES STATUS PESANAN
use App\Models\Komoditas;

class AdminController extends Controller
{
    /**
     * Sinkronisasi otomatis: pesanan yang sudah selesai diterima pembeli tanpa komplain aktif
     * otomatis berstatus 'Dana Dicairkan' (terbagi ke Petani & Kurir).
     */
    private function sinkronkanPencairanOtomatis(): void
    {
        Pembayaran::where(function ($query) {
                $query->whereIn('StatusPembayaran', ['Lunas', 'Sudah Dibayar', 'Dana Diterima'])
                    ->orWhereIn('transaction_status', ['settlement', 'capture']);
            })
            ->where(function ($query) {
                $query->whereNull('StatusPembayaran')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(StatusPembayaran))'), [
                        'dana dicairkan',
                        'ditolak',
                        'dibatalkan',
                    ]);
            })
            ->whereHas('pengiriman', function ($query) {
                $query->whereIn(DB::raw('LOWER(TRIM(StatusPesanan))'), [
                    'pesanan selesai',
                    'selesai',
                    'pesanan diterima',
                    'barang diterima',
                    'diterima',
                ]);
            })
            ->whereDoesntHave('komplains', function ($query) {
                $query->whereIn('status', ['Menunggu', 'Diproses']);
            })
            ->whereDoesntHave('refunds', function ($query) {
                $query->whereIn('status_refund', ['Disetujui', 'Diproses', 'Berhasil']);
            })
            ->whereHas('pencairans', function ($query) {
                $query->where('jenis_penerima', 'Petani')->where('status_pencairan', 'Berhasil');
            })
            ->whereHas('pencairans', function ($query) {
                $query->where('jenis_penerima', 'Kurir')->where('status_pencairan', 'Berhasil');
            })
            ->update(['StatusPembayaran' => 'Dana Dicairkan']);
    }

    /**
     * 1. Menampilkan Halaman Dashboard Admin
     */
    public function index()
    {
        $this->sinkronkanPencairanOtomatis();

        // 1. Ambil 5 data Transaksi teratas yang status pesanannya belum selesai
        $semuaTransaksi = Pembayaran::with([
                'penawaran.permintaan.user.rekening',
                'penawaran.permintaan.komoditas',
                'penawaran.petani.rekening',
                'pengiriman.kurir.rekening',
            ])
            ->where(function ($query) {
                $query->whereNull('StatusPembayaran')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(StatusPembayaran))'), [
                        'dana dicairkan',
                        'ditolak',
                        'dibatalkan',
                    ]);
            })
            ->where(function ($query) {
                $query->whereNull('transaction_status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(transaction_status))'), [
                        'cancel',
                        'expire',
                        'deny',
                    ]);
            })
            ->whereDoesntHave('pengiriman', function ($query) {
                $query->whereIn(DB::raw('LOWER(TRIM(StatusPesanan))'), [
                    'pesanan selesai',
                    'selesai',
                    'pesanan diterima',
                    'barang diterima',
                    'diterima',
                    'dibatalkan',
                    'ditolak',
                ]);
            })
            ->latest('idPembayaran')
            ->take(5)
            ->get();
                                    
        // 2. Ambil semua data Akun
        $semuaAkun = User::latest()
                        ->take(5)
                        ->get();

        // 3. Hitung Statistik Utama
        // Query dasar untuk seluruh pembayaran sukses yang telah masuk ke rekening Midtrans / Admin (tidak ditolak/dibatalkan)
        $pembayaranMasukQuery = function () {
            return Pembayaran::where(function ($query) {
                    $query->whereIn('StatusPembayaran', ['Lunas', 'Sudah Dibayar', 'Dana Dicairkan'])
                        ->orWhereIn('transaction_status', ['settlement', 'capture']);
                })
                ->where(function ($query) {
                    $query->whereNull('StatusPembayaran')
                        ->orWhereNotIn(DB::raw('LOWER(TRIM(StatusPembayaran))'), [
                            'ditolak',
                            'dibatalkan',
                        ]);
                })
                ->where(function ($query) {
                    $query->whereNull('transaction_status')
                        ->orWhereNotIn(DB::raw('LOWER(TRIM(transaction_status))'), [
                            'cancel',
                            'expire',
                            'deny',
                        ]);
                });
        };

        // Dana Ditampung (Escrow aktif milik Petani & Kurir yang masih ditahan selama pesanan belum selesai)
        $totalDanaAdmin = (float) $pembayaranMasukQuery()
            ->where(function ($query) {
                $query->whereNull('StatusPembayaran')
                    ->orWhere(DB::raw('LOWER(TRIM(StatusPembayaran))'), '!=', 'dana dicairkan');
            })
            ->selectRaw('COALESCE(SUM(GREATEST(TotalBayar - COALESCE(BiayaLayanan, 0), 0)), 0) as total')
            ->value('total');

        // Dana Telah Dicairkan (Total hak Petani + Kurir dari pesanan yang sudah selesai & cair)
        $totalDanaDicairkan = (float) $pembayaranMasukQuery()
            ->where(DB::raw('LOWER(TRIM(StatusPembayaran))'), 'dana dicairkan')
            ->selectRaw('COALESCE(SUM(GREATEST(TotalBayar - COALESCE(BiayaLayanan, 0), 0)), 0) as total')
            ->value('total');

        $menungguVerifikasi = Pembayaran::where('StatusPembayaran', 'Menunggu Verifikasi Admin')->count();

        // Total Masuk Midtrans = Seluruh uang pembayaran berhasil yang masuk ke rekening Midtrans
        $totalTransaksiSukses = (float) $pembayaranMasukQuery()->sum('TotalBayar');

        // Komisi Admin = BiayaLayanan (2% dari TotalHargaBarang) dari pembayaran yang berhasil masuk
        $totalKomisiAdmin = (float) $pembayaranMasukQuery()->sum('BiayaLayanan');

        // 4. Kirim semua data ke view
        return view('admin.index', compact(
            'semuaTransaksi', 
            'semuaAkun',
            'totalDanaAdmin',
            'totalDanaDicairkan',
            'menungguVerifikasi', 
            'totalTransaksiSukses',
            'totalKomisiAdmin'
        ));
    }

    /**
     * FITUR BARU: Menampilkan Halaman Profil & Rekening Admin
     */
    public function profil()
    {
        $user = Auth::user();
        
        $profile = Profile::firstOrNew(['user_id' => $user->id]);
        $rekening = Rekening::firstOrNew(['user_id' => $user->id]);
        
        return view('admin.profil', compact('user', 'profile', 'rekening'));
    }

    public function updateProfil(Request $request)
    {
        $request->validate([
            'NamaLengkap' => 'required|string|max:100',
            'NamaBank'    => 'required|string|max:50',
            'NoRekening'  => 'required|numeric',
            'NamaPemilik' => 'required|string|max:100',
            'password'    => 'required|current_password', 
        ], [
            'password.required' => 'Password harus diisi untuk mengonfirmasi keamanan.',
            'password.current_password' => 'Password yang Anda masukkan salah!',
        ]);

        $user = Auth::user();

        Profile::updateOrCreate(
            ['user_id' => $user->id],
            ['NamaLengkap' => $request->NamaLengkap]
        );

        Rekening::updateOrCreate(
            ['user_id' => $user->id],
            [
                'NamaBank'   => $request->NamaBank,
                'NoRekening' => $request->NoRekening,
                'AtasNama'   => $request->NamaPemilik, 
            ]
        );

        return redirect()->route('admin.profil')->with('success', 'Data Profil & Rekening Bersama berhasil diperbarui!');
    }

    /**
     * 2. Menampilkan Halaman Konfirmasi Pembayaran
     */
    public function konfirmasi()
    {
        $this->sinkronkanPencairanOtomatis();

        $semuaTransaksi = Pembayaran::with([
            'penawaran.permintaan.user.rekening',
            'penawaran.permintaan.komoditas',
            'penawaran.petani.profile',
            'penawaran.petani.rekening',
            'pengiriman.tracking',
            'pengiriman.kurir.kurir',
            'pengiriman.kurir.rekening',
            'pencairans.penerima.rekening',
            'komplains',
        ])
        ->latest('idPembayaran')
        ->get();
                                    
        return view('admin.konfirmasi', compact('semuaTransaksi'));
    }

    /**
     * 3. Menampilkan Halaman Data Pengguna
     */
    public function pengguna()
    {
        $semuaAkun = User::latest()->get();
        return view('admin.pengguna', compact('semuaAkun'));
    }

    /**
     * 4. Menampilkan Detail Spesifik 1 Pengguna
     */
    public function detailPengguna($id)
    {
        $user = User::findOrFail($id);
        return view('admin.detail_pengguna', compact('user'));
    }

    /**
     * 5. AKSI VERIFIKASI PEMBAYARAN OLEH ADMIN
     */
    public function verifikasiPembayaran($id)
    {
        // Pastikan hanya Admin yang dapat memverifikasi pembayaran
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses untuk memverifikasi pembayaran.');
        }
    
        $pembayaran = Pembayaran::findOrFail($id);

        if (in_array($pembayaran->StatusPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Diterima', 'Dana Dicairkan'], true)) {
            return back()->with('success', 'Pembayaran ini sudah terverifikasi.');
        }
        
        // 1. Update status uang (di tabel pembayarans)
        $pembayaran->update([
            'StatusPembayaran' => 'Lunas',
            'WaktuBayar' => now(),
        ]);

        // 2. Buat/Update status barang (di tabel pengirimans)
        try {
            Pengiriman::updateOrCreate(
                ['idTawar' => $pembayaran->idTawar],
                ['StatusPesanan' => 'Diproses']
            );
        } catch (\Exception $e) {
            \Log::error('Gagal update pengiriman saat verifikasi: ' . $e->getMessage());
        }

        app(\App\Services\NotifikasiService::class)->pembayaranDiselesaikan($pembayaran);

        return back()->with('success', 'Bukti pembayaran SAH! Petani sekarang akan menyiapkan dan mengirim komoditas.');
    }

    /**
     * 7. AKSI CAIRKAN DANA KE PETANI & KURIR (KONFIRMASI TRANSFER MANUAL OLEH ADMIN)
     */
    public function cairkanKePetani($id)
    {
        if (Auth::user()?->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses untuk mencairkan dana.');
        }

        try {
            DB::transaction(function () use ($id) {
                $pembayaran = Pembayaran::with([
                    'penawaran.petani.rekening',
                    'pengiriman.kurir.rekening',
                    'pencairans',
                    'refunds',
                ])->whereKey($id)->lockForUpdate()->firstOrFail();

                if ($pembayaran->refunds()->whereIn('status_refund', ['Disetujui', 'Diproses', 'Berhasil'])->exists()) {
                    throw new \RuntimeException('Pencairan ditahan karena refund transaksi ini telah disetujui atau diproses.');
                }

                $statusBayar = strtolower(trim((string) ($pembayaran->StatusPembayaran ?? '')));
                $statusMidtrans = strtolower(trim((string) ($pembayaran->transaction_status ?? '')));
                $sudahDibayar = in_array($statusBayar, ['lunas', 'sudah dibayar', 'dana diterima', 'dana dicairkan'], true)
                    || in_array($statusMidtrans, ['settlement', 'capture'], true);

                if (!$sudahDibayar) {
                    throw new \RuntimeException('Pembayaran pesanan ini belum lunas sehingga belum dapat dicairkan.');
                }

                $petani = $pembayaran->penawaran?->petani;
                $kurir = $pembayaran->pengiriman?->kurir;

                $daftarTarget = [];
                if ($pembayaran->hak_petani > 0) {
                    if (!$petani) {
                        throw new \RuntimeException('Data petani pada pesanan ini tidak ditemukan.');
                    }
                    $daftarTarget[] = [
                        'jenis' => 'Petani',
                        'user' => $petani,
                        'nominal' => $pembayaran->hak_petani,
                    ];
                }

                if ($pembayaran->hak_kurir > 0 && $kurir) {
                    $daftarTarget[] = [
                        'jenis' => 'Kurir',
                        'user' => $kurir,
                        'nominal' => $pembayaran->hak_kurir,
                    ];
                }

                if (empty($daftarTarget)) {
                    throw new \RuntimeException('Tidak ada nominal pencairan yang valid untuk pesanan ini.');
                }

                foreach ($daftarTarget as $target) {
                    $pencairan = Pencairan::where('idPembayaran', $pembayaran->idPembayaran)
                        ->where('jenis_penerima', $target['jenis'])
                        ->lockForUpdate()
                        ->first();

                    if ($pencairan && strtolower(trim((string) $pencairan->status_pencairan)) === 'berhasil') {
                        continue;
                    }

                    $rekening = $target['user']->rekening;
                    $namaBank = $pencairan?->nama_bank ?: $rekening?->NamaBank;
                    $noRekening = $pencairan?->nomor_rekening ?: $rekening?->NoRekening;
                    $atasNama = $pencairan?->nama_pemilik_rekening ?: $rekening?->AtasNama;

                    if (!$namaBank || !$noRekening || !$atasNama) {
                        throw new \RuntimeException(
                            'Data rekening ' . $target['jenis'] . ' belum lengkap. Minta ' . strtolower($target['jenis']) . ' melengkapi rekening terlebih dahulu.'
                        );
                    }

                    if ($pencairan) {
                        $pencairan->update([
                            'nominal' => $pencairan->nominal > 0 ? $pencairan->nominal : $target['nominal'],
                            'nama_bank' => $namaBank,
                            'nomor_rekening' => $noRekening,
                            'nama_pemilik_rekening' => $atasNama,
                            'status_pencairan' => 'Berhasil',
                            'waktu_berhasil' => $pencairan->waktu_berhasil ?? now(),
                        ]);
                    } else {
                        Pencairan::create([
                            'idPembayaran' => $pembayaran->idPembayaran,
                            'user_id' => $target['user']->id,
                            'jenis_penerima' => $target['jenis'],
                            'nominal' => $target['nominal'],
                            'nama_bank' => $namaBank,
                            'nomor_rekening' => $noRekening,
                            'nama_pemilik_rekening' => $atasNama,
                            'status_pencairan' => 'Berhasil',
                            'waktu_diajukan' => now(),
                            'waktu_berhasil' => now(),
                        ]);
                    }
                }

                $pembayaran->update([
                    'StatusPembayaran' => 'Dana Dicairkan',
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pencairan dana ke Petani dan Kurir berhasil dikonfirmasi dan telah tercatat pada Laporan Keuangan (Mutasi Rekening).');
    }

    /**
     * 7.5. KONFIRMASI TRANSFER MANUAL PER PENERIMA (PETANI ATAU KURIR)
     */
    public function konfirmasiPencairan($id)
    {
        if (Auth::user()?->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses untuk mengonfirmasi pencairan.');
        }

        $infoPesan = '';

        try {
            DB::transaction(function () use ($id, &$infoPesan) {
                $pencairan = Pencairan::with([
                    'pembayaran.refunds',
                    'pembayaran.pengiriman',
                    'penerima.rekening',
                    'penerima.profile',
                    'penerima.kurir',
                ])->whereKey($id)->lockForUpdate()->firstOrFail();

                if (strtolower(trim((string) $pencairan->status_pencairan)) === 'berhasil') {
                    $infoPesan = 'Pencairan untuk ' . $pencairan->jenis_penerima . ' ini sudah pernah dikonfirmasi berhasil.';
                    return;
                }

                $pembayaran = $pencairan->pembayaran;

                if ($pembayaran && $pembayaran->refunds()->whereIn('status_refund', ['Disetujui', 'Diproses', 'Berhasil'])->exists()) {
                    throw new \RuntimeException('Pencairan ditahan karena refund transaksi ini telah disetujui atau diproses.');
                }

                $rekening = $pencairan->penerima?->rekening;
                $namaBank = $pencairan->nama_bank ?: $rekening?->NamaBank;
                $noRekening = $pencairan->nomor_rekening ?: $rekening?->NoRekening;
                $atasNama = $pencairan->nama_pemilik_rekening ?: $rekening?->AtasNama;

                if (!$namaBank || !$noRekening || !$atasNama) {
                    throw new \RuntimeException(
                        'Data rekening ' . $pencairan->jenis_penerima . ' belum lengkap. Transfer belum dapat dikonfirmasi.'
                    );
                }

                $pencairan->update([
                    'nama_bank' => $namaBank,
                    'nomor_rekening' => $noRekening,
                    'nama_pemilik_rekening' => $atasNama,
                    'status_pencairan' => 'Berhasil',
                    'waktu_berhasil' => now(),
                ]);

                // Perbarui StatusPembayaran menjadi 'Dana Dicairkan' jika seluruh penerima pada pesanan ini sudah cair
                if ($pembayaran) {
                    $semuaPencairan = Pencairan::where('idPembayaran', $pembayaran->idPembayaran)->get();
                    $belumBerhasil = $semuaPencairan->contains(
                        fn ($item) => strtolower(trim((string) $item->status_pencairan)) !== 'berhasil'
                    );

                    $butuhKurir = $pembayaran->hak_kurir > 0 && $pembayaran->pengiriman?->id_kurir !== null;
                    $adaPetaniBerhasil = $semuaPencairan->contains(
                        fn ($item) => strtolower(trim((string) $item->jenis_penerima)) === 'petani'
                            && strtolower(trim((string) $item->status_pencairan)) === 'berhasil'
                    );
                    $adaKurirBerhasil = !$butuhKurir || $semuaPencairan->contains(
                        fn ($item) => strtolower(trim((string) $item->jenis_penerima)) === 'kurir'
                            && strtolower(trim((string) $item->status_pencairan)) === 'berhasil'
                    );

                    if (!$belumBerhasil && $adaPetaniBerhasil && $adaKurirBerhasil) {
                        $pembayaran->update([
                            'StatusPembayaran' => 'Dana Dicairkan',
                        ]);
                    }
                }

                $nominalFmt = 'Rp ' . number_format((float) $pencairan->nominal, 0, ',', '.');
                $infoPesan = 'Transfer pencairan ke ' . $pencairan->jenis_penerima . ' (' . $atasNama . ' - ' . $namaBank . ' ' . $noRekening . ') sebesar ' . $nominalFmt . ' berhasil dikonfirmasi dan tercatat di Laporan Mutasi.';
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $infoPesan);
    }

    /**
     * 8. AKSI TOLAK PEMBAYARAN OLEH ADMIN
     */
    public function tolakPembayaran($id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        
        $pembayaran->update([
            'StatusPembayaran' => 'Ditolak'
        ]);

        try {
            Pengiriman::updateOrCreate(
                ['idTawar' => $pembayaran->idTawar],
                ['StatusPesanan' => 'Dibatalkan']
            );
        } catch (\Exception $e) {
            \Log::error('Gagal update pengiriman saat penolakan: ' . $e->getMessage());
        }

        return back()->with('error', 'Bukti pembayaran ditolak! Transaksi dibatalkan.');
    }

    /**
     * 9. HALAMAN & CRUD KELOLA TANAMAN DAN KOMODITAS
     */
    public function komoditas()
    {
        $daftarKomoditas = Komoditas::withCount('permintaans')
            ->latest('id')
            ->get();

        $kategoriDefault = collect(['Tanaman Pangan', 'Hortikultura', 'Perkebunan']);
        $kategoriTersedia = $kategoriDefault
            ->merge($daftarKomoditas->pluck('komoditas'))
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->values();

        return view('admin.komoditas', compact('daftarKomoditas', 'kategoriTersedia'));
    }

    public function storeKomoditas(Request $request)
    {
        $request->validate([
            'namatanaman' => 'required|string|max:100',
            'komoditas'   => 'required|string|max:50',
        ], [
            'namatanaman.required' => 'Nama tanaman wajib diisi.',
            'namatanaman.max'      => 'Nama tanaman maksimal 100 karakter.',
            'komoditas.required'   => 'Nama/kategori komoditas wajib diisi.',
            'komoditas.max'        => 'Nama/kategori komoditas maksimal 50 karakter.',
        ]);

        $namaTanaman = trim($request->namatanaman);
        $kategoriKomoditas = trim($request->komoditas);

        $sudahAda = Komoditas::whereRaw('LOWER(namatanaman) = ?', [strtolower($namaTanaman)])->exists();
        if ($sudahAda) {
            return back()
                ->withInput()
                ->with('error', 'Nama tanaman "' . $namaTanaman . '" sudah terdaftar di sistem.');
        }

        Komoditas::create([
            'namatanaman' => $namaTanaman,
            'komoditas'   => $kategoriKomoditas,
        ]);

        return redirect()
            ->route('admin.komoditas')
            ->with('success', 'Tanaman "' . $namaTanaman . '" pada komoditas "' . $kategoriKomoditas . '" berhasil ditambahkan!');
    }

    public function updateKomoditas(Request $request, $id)
    {
        $item = Komoditas::findOrFail($id);

        $request->validate([
            'namatanaman' => 'required|string|max:100',
            'komoditas'   => 'required|string|max:50',
        ], [
            'namatanaman.required' => 'Nama tanaman wajib diisi.',
            'namatanaman.max'      => 'Nama tanaman maksimal 100 karakter.',
            'komoditas.required'   => 'Nama/kategori komoditas wajib diisi.',
            'komoditas.max'        => 'Nama/kategori komoditas maksimal 50 karakter.',
        ]);

        $namaTanaman = trim($request->namatanaman);
        $kategoriKomoditas = trim($request->komoditas);

        $sudahAda = Komoditas::whereRaw('LOWER(namatanaman) = ?', [strtolower($namaTanaman)])
            ->where('id', '!=', $item->id)
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput()
                ->with('error', 'Nama tanaman "' . $namaTanaman . '" sudah terdaftar di sistem.');
        }

        $item->update([
            'namatanaman' => $namaTanaman,
            'komoditas'   => $kategoriKomoditas,
        ]);

        return redirect()
            ->route('admin.komoditas')
            ->with('success', 'Data tanaman "' . $namaTanaman . '" berhasil diperbarui!');
    }

    public function destroyKomoditas($id)
    {
        $item = Komoditas::withCount('permintaans')->findOrFail($id);

        if ($item->permintaans_count > 0) {
            return back()->with(
                'error',
                'Tanaman "' . $item->namatanaman . '" tidak dapat dihapus karena sedang digunakan pada ' . $item->permintaans_count . ' permintaan.'
            );
        }

        $namaTanaman = $item->namatanaman;
        $item->delete();

        return redirect()
            ->route('admin.komoditas')
            ->with('success', 'Tanaman "' . $namaTanaman . '" berhasil dihapus dari daftar komoditas.');
    }
}
