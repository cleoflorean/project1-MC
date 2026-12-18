<?php
namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RefundController extends Controller
{
    private function assertBuyer(Request $request): void
    {
        abort_unless($request->user()?->role === 'pembeli', 403);
    }

    private function assertAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    /**
     * Memeriksa kelayakan pengajuan refund.
     */
    private function eligibility(Pembayaran $pembayaran, int $userId): bool
    {
        $statusBayar = strtolower(trim((string) $pembayaran->StatusPembayaran));
        $statusMidtrans = strtolower(trim((string) $pembayaran->transaction_status));
        $statusKirim = strtolower(trim((string) ($pembayaran->pengiriman?->StatusPesanan ?? '')));

        $paid = in_array($statusBayar, [
            'sudah dibayar',
            'lunas',
            'dana diterima',
            'dana dicairkan',
        ], true) || in_array($statusMidtrans, [
            'settlement',
            'capture',
        ], true);

        $owner = (int) ($pembayaran->penawaran?->permintaan?->user_id) === $userId;

        $belumAdaRefund = !$pembayaran->refunds()
            ->whereIn('status_refund', ['Menunggu', 'Disetujui', 'Diproses', 'Berhasil'])
            ->exists();

        return $owner
            && $paid
            && $statusKirim === 'diproses'
            && (float) $pembayaran->TotalBayar > 0
            && $pembayaran->WaktuBayar !== null
            // Ganti jadi 4 hari
            && $pembayaran->WaktuBayar->lte(now()->subMinutes(5))
            && $belumAdaRefund;
    }

    /**
     * Form pengajuan refund pembeli.
     */
    public function create(Request $request, int $id)
    {
        $this->assertBuyer($request);

        $pembayaran = Pembayaran::with([
            'penawaran.permintaan',
            'pengiriman',
            'refunds',
        ])->findOrFail($id);

        abort_unless(
            $this->eligibility($pembayaran, (int) $request->user()->id),
            403,
            'Refund hanya tersedia jika status pesanan masih Diproses setelah satu hari penuh sejak pembayaran.'
        );

        return view('pembeli.refund-form', compact('pembayaran'));
    }

    /**
     * Simpan pengajuan refund pembeli.
     */
    public function store(Request $request, int $id)
    {
        $this->assertBuyer($request);

        $validated = $request->validate([
            'keterangan' => ['required', 'string', 'max:1000'],
            'bukti_pengaduan' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('bukti_pengaduan')
            ->store('bukti_pengaduan', 'public');

        try {
            DB::transaction(function () use ($request, $id, $validated, $path) {
                $pembayaran = Pembayaran::with([
                    'penawaran.permintaan',
                    'pengiriman',
                ])
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$this->eligibility($pembayaran, (int) $request->user()->id)) {
                    abort(422, 'Transaksi tidak memenuhi syarat refund atau sudah memiliki pengajuan aktif.');
                }

                $rekening = $request->user()->rekening;

                abort_if(
                    !$rekening || !$rekening->NamaBank || !$rekening->NoRekening || !$rekening->AtasNama,
                    422,
                    'Lengkapi rekening Pembeli sebelum mengajukan refund.'
                );

                Refund::create([
                    'idPembayaran' => $pembayaran->idPembayaran,
                    'user_id' => $request->user()->id,
                    'nominal_refund' => $pembayaran->TotalBayar,
                    'alasan_refund' => $validated['keterangan'],
                    'status_refund' => 'Menunggu',
                    'nama_bank' => $rekening->NamaBank,
                    'nomor_rekening' => $rekening->NoRekening,
                    'nama_pemilik_rekening' => $rekening->AtasNama,
                    'catatan_admin' => null,
                    'bukti_pengaduan' => $path,
                    'bukti_refund' => null,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()
            ->route('detail', $id)
            ->with('success', 'Pengajuan refund berhasil dikirim dan sedang menunggu pemeriksaan Admin.');
    }

    /**
     * Daftar refund Admin.
     */
    public function index(Request $request)
    {
        $this->assertAdmin($request);

        $refunds = Refund::with(['user', 'pembayaran'])
            ->latest('idRefund')
            ->paginate(20);

        return view('admin.refunds.index', compact('refunds'));
    }

    /**
     * Detail refund Admin.
     */
    public function show(Request $request, int $id)
    {
        $this->assertAdmin($request);

        $refund = Refund::with([
            'user.rekening',
            'pembayaran.penawaran.permintaan',
            'pembayaran.pengiriman',
        ])->findOrFail($id);

        return view('admin.refunds.show', compact('refund'));
    }

    /**
     * Admin menyetujui atau menolak refund.
     */
    public function decide(Request $request, int $id)
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan_admin' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($id, $data) {
            $refund = Refund::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $refund->status_refund === 'Menunggu',
                422,
                'Pengajuan ini sudah diputuskan.'
            );

            if ($data['keputusan'] === 'setujui') {
                $refund->update([
                    'status_refund' => 'Disetujui',
                    'catatan_admin' => $data['catatan_admin'],
                    'waktu_disetujui' => now(),
                ]);
            } else {
                $refund->update([
                    'status_refund' => 'Ditolak',
                    'catatan_admin' => $data['catatan_admin'],
                ]);
            }
        });

        return back()->with('success', 'Keputusan refund berhasil dicatat.');
    }

    /**
     * Admin mengonfirmasi transfer manual.
     */
    public function complete(Request $request, int $id)
    {
        $this->assertAdmin($request);

        $data = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:2000'],
            'bukti_refund' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'konfirmasi_transfer' => ['required', 'accepted'],
        ]);

        $path = $request->file('bukti_refund')
            ->store('bukti_refund', 'public');

        try {
            DB::transaction(function () use ($id, $data, $path) {
                $refund = Refund::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $refund->status_refund === 'Disetujui',
                    422,
                    'Refund harus disetujui sebelum transfer dikonfirmasi.'
                );

                $refund->update([
                    'status_refund' => 'Berhasil',
                    'catatan_admin' => $data['catatan_admin'],
                    'bukti_refund' => $path,
                    'waktu_refund' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Refund berhasil dikonfirmasi dan bukti transfer tersimpan.');
    }
}
