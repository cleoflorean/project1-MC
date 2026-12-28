<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use App\Models\User;
use App\Notifications\TransaksiNotification;
use Illuminate\Support\Facades\Notification;

class NotifikasiService
{
    /**
     * 1. Penawaran masuk -> Notifikasi untuk Pembeli.
     */
    public function penawaranMasuk(Penawaran $penawaran): void
    {
        $penawaran->loadMissing(['permintaan.user', 'permintaan.komoditas', 'petani']);
        $pembeli = $penawaran->permintaan?->user;
        if (!$pembeli) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $namaPetani = $penawaran->petani?->username ?? 'Petani';
        $harga = number_format((float) $penawaran->HargaTawar, 0, ',', '.');

        $pembeli->notify(new TransaksiNotification(
            eventType: 'penawaran_masuk',
            title: 'Penawaran Masuk Baru',
            message: "{$namaPetani} menawarkan {$penawaran->JumlahTawar} kg {$komoditas} seharga Rp {$harga}/kg.",
            url: route('permintaan.penawaran', $penawaran->idMinta),
            icon: 'fa-hand-holding-usd',
            color: 'info',
            meta: ['idTawar' => $penawaran->idTawar, 'idMinta' => $penawaran->idMinta],
        ));
    }

    /**
     * 2. Permintaan/Penawaran disetujui -> Notifikasi untuk Petani.
     */
    public function permintaanDisetujui(Penawaran $penawaran, ?string $noPesanan = null): void
    {
        $penawaran->loadMissing(['petani', 'permintaan.komoditas']);
        $petani = $penawaran->petani;
        if (!$petani) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $infoPesanan = $noPesanan ? " (No. Pesanan: {$noPesanan})" : '';

        $petani->notify(new TransaksiNotification(
            eventType: 'permintaan_disetujui',
            title: 'Penawaran Disetujui',
            message: "Penawaran Anda untuk {$penawaran->JumlahTawar} kg {$komoditas} telah disetujui pembeli{$infoPesanan}. Menunggu pembayaran pembeli.",
            url: route('tawar.index'),
            icon: 'fa-check-circle',
            color: 'success',
            meta: ['idTawar' => $penawaran->idTawar, 'no_pesanan' => $noPesanan],
        ));
    }

    /**
     * 3. Permintaan/Penawaran ditolak -> Notifikasi untuk Petani.
     */
    public function permintaanDitolak(Penawaran $penawaran): void
    {
        $penawaran->loadMissing(['petani', 'permintaan.komoditas']);
        $petani = $penawaran->petani;
        if (!$petani) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';

        $petani->notify(new TransaksiNotification(
            eventType: 'permintaan_ditolak',
            title: 'Penawaran Ditolak',
            message: "Penawaran Anda untuk {$penawaran->JumlahTawar} kg {$komoditas} ditolak oleh pembeli.",
            url: route('tawar.index'),
            icon: 'fa-times-circle',
            color: 'danger',
            meta: ['idTawar' => $penawaran->idTawar],
        ));
    }

    /**
     * 4. Pembayaran diselesaikan -> Notifikasi untuk Pembeli & Petani.
     */
    public function pembayaranDiselesaikan(Pembayaran $pembayaran): void
    {
        $pembayaran->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas']);
        $penawaran = $pembayaran->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noPesanan = $pembayaran->no_pesanan ?? ('#' . $pembayaran->idPembayaran);

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'pembayaran_selesai',
                title: 'Pembayaran Diselesaikan',
                message: "Pembayaran untuk pesanan {$noPesanan} ({$komoditas}) telah berhasil dikonfirmasi. Pesanan sedang diproses petani.",
                url: route('detail', $pembayaran->idPembayaran),
                icon: 'fa-credit-card',
                color: 'success',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'pembayaran_selesai',
                title: 'Pembayaran Diterima',
                message: "Pembayaran pesanan {$noPesanan} ({$komoditas}) telah diselesaikan pembeli. Silakan siapkan barang untuk dikirim.",
                url: route('petani.pesanan.detail', $pembayaran->idPembayaran),
                icon: 'fa-money-check-alt',
                color: 'success',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }
    }

    /**
     * 4b. Pembayaran kedaluwarsa -> Notifikasi pembatalan otomatis untuk Petani & Pembeli.
     */
    public function pembayaranKedaluwarsa(Pembayaran $pembayaran): void
    {
        $pembayaran->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas']);
        $penawaran = $pembayaran->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noPesanan = $pembayaran->no_pesanan ?? ('#' . $pembayaran->idPembayaran);

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'pembayaran_kedaluwarsa',
                title: 'Pesanan Dibatalkan Otomatis',
                message: "Pesanan {$noPesanan} ({$komoditas}) dibatalkan otomatis karena pembeli tidak menyelesaikan pembayaran sebelum batas waktu.",
                url: route('petani.pesanan.detail', $pembayaran->idPembayaran),
                icon: 'fa-times-circle',
                color: 'danger',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'pembayaran_kedaluwarsa',
                title: 'Tagihan Pembayaran Kedaluwarsa',
                message: "Tagihan pesanan {$noPesanan} ({$komoditas}) dibatalkan otomatis karena melewati batas waktu pembayaran.",
                url: route('detail', $pembayaran->idPembayaran),
                icon: 'fa-hourglass-end',
                color: 'danger',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }
    }

    /**
     * 5. Barang siap antar -> Notifikasi untuk Kurir (di provinsi yang sama) & Pembeli.
     */
    public function barangSiapAntar(Pembayaran $pembayaran, Pengiriman $pengiriman): void
    {
        $pembayaran->loadMissing(['penawaran.petani.profile', 'penawaran.permintaan.user.profile', 'penawaran.permintaan.komoditas']);
        $penawaran = $pembayaran->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noPesanan = $pembayaran->no_pesanan ?? ('#' . $pembayaran->idPembayaran);

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'barang_siap_antar',
                title: 'Barang Siap Antar',
                message: "Barang pesanan {$noPesanan} ({$komoditas}) sudah disiapkan oleh petani dan menunggu penjemputan kurir.",
                url: route('detail', $pembayaran->idPembayaran),
                icon: 'fa-box-open',
                color: 'info',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_pesanan' => $noPesanan],
            ));
        }

        $provinceId = $penawaran->petani?->provinceId() ?? $penawaran->permintaan?->user?->provinceId();
        if ($provinceId) {
            $kurirs = User::where('role', 'kurir')
                ->whereHas('kurir', fn ($q) => $q->where('province_id', (string) $provinceId))
                ->get();

            if ($kurirs->isNotEmpty()) {
                Notification::send($kurirs, new TransaksiNotification(
                    eventType: 'barang_siap_antar',
                    title: 'Paket Siap Antar Baru',
                    message: "Pesanan {$noPesanan} ({$komoditas}, {$penawaran->JumlahTawar} kg) siap dijemput dari petani dan diantar ke pembeli.",
                    url: route('kurir.pengiriman.detail', $pengiriman->idPengiriman),
                    icon: 'fa-truck-loading',
                    color: 'warning',
                    meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_pesanan' => $noPesanan],
                ));
            }
        }
    }

    /**
     * 6. Barang di jemput (Kurir mengambil tugas penjemputan) -> Notifikasi untuk Petani & Pembeli.
     */
    public function barangDijemput(Pengiriman $pengiriman): void
    {
        $pengiriman->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas', 'pembayaran', 'kurir']);
        $penawaran = $pengiriman->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noResi = $pengiriman->no_resi ?? ('#' . $pengiriman->idPengiriman);
        $namaKurir = $pengiriman->kurir?->username ?? 'Kurir';
        $pembayaranId = $pengiriman->pembayaran?->idPembayaran;

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'barang_dijemput',
                title: 'Barang Akan Dijemput Kurir',
                message: "Kurir {$namaKurir} (Resi: {$noResi}) sedang menuju lokasi Anda untuk menjemput {$komoditas}.",
                url: $pembayaranId ? route('petani.pesanan.detail', $pembayaranId) : route('petani.pesanan'),
                icon: 'fa-motorcycle',
                color: 'primary',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'barang_dijemput',
                title: 'Barang Sedang Dijemput Kurir',
                message: "Kurir {$namaKurir} (Resi: {$noResi}) telah mengambil tugas pengiriman dan sedang menuju petani untuk menjemput {$komoditas}.",
                url: $pembayaranId ? route('detail', $pembayaranId) : route('pembeli.riwayat'),
                icon: 'fa-motorcycle',
                color: 'primary',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }
    }

    /**
     * 7. Barang dalam proses pengantaran (Kurir sudah pickup & mulai antar ke pembeli) -> Notifikasi untuk Pembeli & Petani.
     */
    public function barangDalamPengantaran(Pengiriman $pengiriman): void
    {
        $pengiriman->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas', 'pembayaran', 'kurir']);
        $penawaran = $pengiriman->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noResi = $pengiriman->no_resi ?? ('#' . $pengiriman->idPengiriman);
        $pembayaranId = $pengiriman->pembayaran?->idPembayaran;

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'barang_dalam_pengantaran',
                title: 'Barang Dalam Proses Pengantaran',
                message: "Pesanan {$komoditas} Anda (Resi: {$noResi}) telah diambil dari petani dan sedang dalam perjalanan ke alamat Anda.",
                url: $pembayaranId ? route('detail', $pembayaranId) : route('pembeli.riwayat'),
                icon: 'fa-shipping-fast',
                color: 'info',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'barang_dalam_pengantaran',
                title: 'Barang Dalam Proses Pengantaran',
                message: "Pesanan {$komoditas} (Resi: {$noResi}) telah diambil kurir dan sedang dalam perjalanan menuju pembeli.",
                url: $pembayaranId ? route('petani.pesanan.detail', $pembayaranId) : route('petani.pesanan'),
                icon: 'fa-shipping-fast',
                color: 'info',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }
    }

    /**
     * 8a. Kurir menyelesaikan pengantaran ke alamat pembeli -> Notifikasi untuk Pembeli & Petani.
     */
    public function barangSampaiTujuan(Pengiriman $pengiriman): void
    {
        $pengiriman->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas', 'pembayaran']);
        $penawaran = $pengiriman->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noResi = $pengiriman->no_resi ?? ('#' . $pengiriman->idPengiriman);
        $pembayaranId = $pengiriman->pembayaran?->idPembayaran;

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'barang_selesai',
                title: 'Barang Telah Sampai di Tujuan',
                message: "Pesanan {$komoditas} (Resi: {$noResi}) telah diantarkan kurir. Silakan periksa dan konfirmasi pesanan diterima.",
                url: $pembayaranId ? route('detail', $pembayaranId) : route('pembeli.riwayat'),
                icon: 'fa-box-check',
                color: 'success',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'barang_selesai',
                title: 'Barang Telah Sampai di Pembeli',
                message: "Pesanan {$komoditas} (Resi: {$noResi}) telah tiba di alamat pembeli dan menunggu konfirmasi penerimaan.",
                url: $pembayaranId ? route('petani.pesanan.detail', $pembayaranId) : route('petani.pesanan'),
                icon: 'fa-check-double',
                color: 'success',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }
    }

    /**
     * 8b. Pembeli mengonfirmasi barang selesai diterima -> Notifikasi untuk Pembeli, Petani, & Kurir.
     */
    public function barangSelesai(Pembayaran $pembayaran, Pengiriman $pengiriman): void
    {
        $pembayaran->loadMissing(['penawaran.petani', 'penawaran.permintaan.user', 'penawaran.permintaan.komoditas']);
        $pengiriman->loadMissing('kurir');
        $penawaran = $pembayaran->penawaran;
        if (!$penawaran) {
            return;
        }

        $komoditas = $penawaran->permintaan?->komoditas?->namatanaman ?? 'komoditas';
        $noPesanan = $pembayaran->no_pesanan ?? ('#' . $pembayaran->idPembayaran);
        $noResi = $pengiriman->no_resi ?? ('#' . $pengiriman->idPengiriman);

        if ($pembeli = $penawaran->permintaan?->user) {
            $pembeli->notify(new TransaksiNotification(
                eventType: 'barang_selesai',
                title: 'Pesanan Selesai',
                message: "Pesanan {$noPesanan} ({$komoditas}) telah selesai. Terima kasih telah berbelanja di Tani Harvest!",
                url: route('detail', $pembayaran->idPembayaran),
                icon: 'fa-check-circle',
                color: 'success',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }

        if ($petani = $penawaran->petani) {
            $petani->notify(new TransaksiNotification(
                eventType: 'barang_selesai',
                title: 'Pesanan Selesai Diterima Pembeli',
                message: "Pesanan {$noPesanan} ({$komoditas}) telah dikonfirmasi diterima dan selesai oleh pembeli.",
                url: route('petani.pesanan.detail', $pembayaran->idPembayaran),
                icon: 'fa-check-circle',
                color: 'success',
                meta: ['idPembayaran' => $pembayaran->idPembayaran, 'no_pesanan' => $noPesanan],
            ));
        }

        if ($kurir = $pengiriman->kurir) {
            $kurir->notify(new TransaksiNotification(
                eventType: 'barang_selesai',
                title: 'Pengantaran Selesai',
                message: "Pengantaran {$komoditas} (Resi: {$noResi}) telah dikonfirmasi selesai oleh pembeli.",
                url: route('kurir.pengiriman.detail', $pengiriman->idPengiriman),
                icon: 'fa-check-circle',
                color: 'success',
                meta: ['idPengiriman' => $pengiriman->idPengiriman, 'no_resi' => $noResi],
            ));
        }
    }
}
