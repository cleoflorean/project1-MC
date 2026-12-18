@extends('layouts.app22')

@section('title', 'Dashboard Pembeli')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="th-container th-page">

    <!-- HEADER WELCOME -->
    <header class="th-page-header">
        <div>
            <h1 class="th-heading th-page-title">Selamat Datang Kembali</h1>
            <p class="th-page-sub">Kelola permintaan pengadaan dan pantau penawaran secara real-time.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(!empty($provinceName))
                <span class="th-chip th-chip-green py-2 px-3">
                    <i class="fas fa-map-marker-alt"></i>{{ $provinceName }}
                </span>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(empty($provinceId))
        <div class="alert alert-warning th-alert d-flex flex-wrap align-items-center justify-content-between gap-3" role="alert">
            <div>
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Provinsi belum diatur!</strong> Lengkapi provinsi pada alamat profil Anda agar dapat membuat permintaan dan bertransaksi dengan petani di provinsi yang sama.
            </div>
            <a href="{{ route('profil.edit') }}" class="th-btn th-btn-sm btn-warning fw-semibold">
                Lengkapi Profil
            </a>
        </div>
    @endif

    <!-- PENAWARAN TERBARU MASUK -->
    <section class="mt-2">
        <div class="th-section-head">
            <h2 class="th-heading th-section-title">Penawaran Terbaru Masuk</h2>
            <a href="{{ route('permintaan.index') }}" class="th-section-link">
                Lihat semua penawaran <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        @if(count($penawarans ?? []) > 0)
            <div class="th-offer-grid">
                @foreach($penawarans ?? [] as $tawar)
                    @php
                        if ($tawar->Status === 'Pending') {
                            $statusChip = 'th-chip-amber';
                        } elseif ($tawar->Status === 'Setuju') {
                            $statusChip = 'th-chip-green';
                        } else {
                            $statusChip = 'th-chip-danger';
                        }
                    @endphp
                    <div class="th-offer-card">
                        <div class="th-offer-media">
                            @if($tawar->Gambar && file_exists(public_path($tawar->Gambar)))
                                <img src="{{ asset($tawar->Gambar) }}" alt="{{ $tawar->permintaan->komoditas->namatanaman ?? 'Komoditas' }}">
                            @else
                                <div class="th-no-photo">
                                    <i class="far fa-image"></i>
                                    <span>Tidak ada foto</span>
                                </div>
                            @endif

                            <span class="th-chip th-offer-status {{ $statusChip }}">
                                {{ $tawar->Status }}
                            </span>
                        </div>

                        <div class="th-offer-body">
                            <h3 class="th-heading th-offer-title">
                                {{ $tawar->permintaan->komoditas->namatanaman ?? 'Permintaan #' }}
                            </h3>
                            <p class="th-offer-seller">
                                <i class="fas fa-store"></i>
                                <span>{{ $tawar->petani?->profile?->NamaLengkap ?? $tawar->petani?->username ?? 'Petani Tidak Diketahui' }}</span>
                            </p>
                            <span class="th-chip th-chip-neutral th-offer-cat">
                                {{ $tawar->permintaan->komoditas->komoditas ?? '-' }}
                            </span>

                            <div class="th-offer-foot">
                                <div class="th-num th-offer-price">
                                    Rp {{ number_format($tawar->HargaTawar, 0, ',', '.') }}<span class="th-offer-unit">/kg</span>
                                </div>
                                <span class="th-chip th-chip-green align-self-start">
                                    Stok: {{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="th-empty">
                <i class="fas fa-box-open text-muted mb-3" style="font-size: 2.5rem;"></i>
                <p class="text-secondary mb-0">Belum ada penawaran masuk untuk permintaan Anda.</p>
            </div>
        @endif
    </section>
</div>

<!-- MODAL FORM BUAT PERMINTAAN -->
<div class="modal-overlay" id="formModalRequestDashboard" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(20, 32, 26, 0.55); backdrop-filter: blur(4px); z-index: 1050; justify-content: center; align-items: center; padding: 1rem;">
    <div class="th-modal-panel text-start">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="th-heading m-0" style="font-size: 1.35rem;">Buat Permintaan Pengadaan</h4>
                <p class="mb-0 mt-1" style="font-size: 0.85rem; color: var(--th-muted);">Siarkan spesifikasi Anda ke ekosistem petani.</p>
            </div>
            <button type="button" class="th-dialog-close border-0" onclick="closeDashboardModal('formModalRequestDashboard')" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form action="{{ route('permintaan.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold small mb-1">Nama Tanaman</label>
                <select name="komoditas_id" id="select_nama_tanaman_dashboard" class="form-select py-2" style="width: 100%;" required>
                    <option value="">-- Ketik Nama Tanaman --</option>
                    @foreach($komoditas_list as $kom)
                        <option value="{{ $kom->id }}" data-komoditas="{{ $kom->komoditas }}">{{ $kom->namatanaman }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small mb-1">Komoditas</label>
                <input type="text" name="komoditas" id="input_komoditas_dashboard" class="form-control py-2 rounded-3" style="background-color: #f6f7f4;" placeholder="Pilih tanaman terlebih dahulu" readonly required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold small mb-1">Volume (kg)</label>
                    <input type="number" name="volume" class="form-control py-2 rounded-3" placeholder="Contoh: 2500" required>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold small mb-1">Harga Maks (Rp/kg)</label>
                    <input type="number" name="batas_harga" class="form-control py-2 rounded-3" placeholder="Contoh: 30000" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold small mb-1">Batas Akhir Penerimaan</label>
                <input type="date" name="batas_akhir" class="form-control py-2 rounded-3" required>
            </div>

            <button type="submit" class="th-btn th-btn-primary w-100 py-2">
                <i class="fas fa-paper-plane"></i> Kirim Permintaan
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#select_nama_tanaman_dashboard').select2({
            placeholder: "-- Ketik Nama Tanaman --",
            allowClear: true,
            dropdownParent: $('#formModalRequestDashboard'),
            language: {
                noResults: function() {
                    return "Tidak ada tanaman ditemukan";
                }
            }
        });

        $('#select_nama_tanaman_dashboard').on('change', function() {
            var nilaiKomoditas = $(this).find(':selected').attr('data-komoditas');
            $('#input_komoditas_dashboard').val(nilaiKomoditas || '');
        });
    });

    function openDashboardModal(id) {
        document.getElementById(id).style.display = 'flex';
    }

    function closeDashboardModal(id) {
        document.getElementById(id).style.display = 'none';
    }
</script>
@endpush
