@extends('layouts.app22')

@section('title', 'Permintaan Saya - Platform Komoditas')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<main class="th-container th-page">

    <!-- HEADER -->
    <header class="th-page-header">
        <div class="text-start">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="th-heading th-page-title">Daftar Permintaan Anda</h1>
                @if(!empty($provinceName))
                    <span class="th-chip th-chip-green">
                        <i class="fas fa-map-marker-alt"></i> Provinsi {{ $provinceName }}
                    </span>
                @endif
            </div>
            <p class="th-page-sub">Pantau rincian spesifikasi kebutuhan dan evaluasi penawaran dari petani satu provinsi.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- DROPDOWN FILTER -->
            <select id="filterStatus" class="form-select th-select-pill" style="width: auto;" onchange="filterRequests(this.value)">
                <option value="all">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="expired">Kadaluarsa</option>
            </select>

            <button type="button" class="th-btn th-btn-primary" onclick="openModal('formModalRequest')">
                <i class="fas fa-plus"></i> Buat Baru
            </button>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show th-alert text-start" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show th-alert text-start" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(empty($provinceId))
        <div class="alert alert-warning th-alert d-flex flex-wrap align-items-center justify-content-between gap-3 text-start" role="alert">
            <div>
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Provinsi belum diatur!</strong> Lengkapi provinsi pada alamat profil Anda sebelum membuat permintaan pengadaan.
            </div>
            <a href="{{ route('profil.edit') }}" class="th-btn th-btn-sm btn-warning fw-semibold">
                Lengkapi Profil
            </a>
        </div>
    @endif

    <!-- DAFTAR KARTU PERMINTAAN -->
    <div class="request-list">
        @forelse($permintaans ?? [] as $item)
            @php
                $hasApprovedOffer = $item->penawarans->where('Status', 'Setuju')->count() > 0;
                $isExpired = \Carbon\Carbon::parse($item->BatasTanggal)->endOfDay()->isPast();
            @endphp

            <!-- KARTU UTAMA -->
            <div class="request-card th-req-card text-start" data-status="{{ $isExpired ? 'expired' : 'active' }}">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">

                    <!-- SISI KIRI (INFORMASI SPESIFIKASI) -->
                    <div class="flex-grow-1 text-start">
                        <!-- Judul dan Badge Status -->
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <h4 class="th-heading m-0" style="font-size: 1.35rem;">{{ $item->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</h4>
                            <span class="th-chip {{ $isExpired ? 'th-chip-amber' : 'th-chip-green' }}">
                                {{ $isExpired ? 'Kadaluarsa' : 'Aktif' }}
                            </span>
                        </div>

                        <!-- Grid Spesifikasi -->
                        <div class="th-req-specs">
                            <div class="th-req-spec">
                                <i class="fas fa-tag"></i>
                                <span>Komoditas: <strong class="text-dark">{{ $item->komoditas->komoditas ?? '-' }}</strong></span>
                            </div>
                            <div class="th-req-spec">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Harga maks: <strong style="color: var(--th-green);">Rp {{ number_format($item->HargaMaksimal, 0, ',', '.') }}/kg</strong></span>
                            </div>
                            <div class="th-req-spec">
                                <i class="fas fa-weight-hanging"></i>
                                <span>Volume: <strong class="text-dark">{{ number_format($item->JumlahDibutuhkan, 0, ',', '.') }} kg</strong></span>
                            </div>
                            <div class="th-req-spec">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Batas akhir: <strong class="{{ $isExpired ? 'text-danger' : 'text-dark' }}">{{ \Carbon\Carbon::parse($item->BatasTanggal)->format('d M Y') }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- SISI KANAN (TOMBOL AKSI) -->
                    <div class="th-req-actions">
                        <span class="th-req-count">{{ $item->penawarans->count() }} penawaran masuk</span>

                        <a href="{{ route('permintaan.penawaran', $item->idPermintaan) }}" class="th-btn th-btn-primary w-100">
                            <i class="fas fa-envelope-open-text"></i> Cek Tawaran
                        </a>

                        @if(!$hasApprovedOffer)
                            <form action="{{ route('permintaan.destroy', $item->idPermintaan) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus permintaan ini?');" class="m-0 w-100">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="th-btn th-btn-sm th-btn-outline-danger w-100">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </div>

                </div>
            </div>
        @empty
            <!-- JIKA DATA KOSONG -->
            <div class="th-empty">
                <i class="fas fa-folder-open text-muted mb-3" style="font-size: 3rem;"></i>
                <h4 class="th-heading mb-2">Belum Ada Permintaan</h4>
                <p class="text-secondary mb-4">Anda belum membuat permintaan komoditas apapun saat ini.</p>
                <button type="button" class="th-btn th-btn-primary" onclick="openModal('formModalRequest')">
                    <i class="fas fa-plus"></i> Buat Sekarang
                </button>
            </div>
        @endforelse
    </div>
</main>

<!-- MODAL FORM BUAT PERMINTAAN -->
<div class="modal-overlay" id="formModalRequest" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(20, 32, 26, 0.55); backdrop-filter: blur(4px); z-index: 1050; justify-content: center; align-items: center; padding: 1rem;">
    <div class="th-modal-panel text-start">

        <!-- Header Modal -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="text-start">
                <h4 class="th-heading m-0" style="font-size: 1.35rem;">Buat Permintaan Pengadaan</h4>
                <p class="m-0 mt-1" style="font-size: 0.85rem; color: var(--th-muted);">Siarkan spesifikasi Anda ke ekosistem petani.</p>
            </div>
            <button type="button" class="th-dialog-close border-0" onclick="closeModal('formModalRequest')" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Body Form Modal -->
        <form action="{{ route('permintaan.store') }}" method="POST">
            @csrf

            <div class="mb-3 text-start">
                <label class="form-label fw-semibold text-dark small mb-1">Nama Tanaman</label>
                <select name="komoditas_id" id="select_nama_tanaman" class="form-select py-2" style="width: 100%;" required>
                    <option value="">-- Ketik Nama Tanaman --</option>
                    @foreach($komoditas_list as $kom)
                        <!-- PERBAIKAN: Gunakan data-komoditas agar tidak bingung -->
                        <option value="{{ $kom->id }}" data-komoditas="{{ $kom->komoditas }}">{{ $kom->namatanaman }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3 text-start">
                <label class="form-label fw-semibold text-dark small mb-1">Komoditas</label>
                <input type="text" name="komoditas" id="input_komoditas" class="form-control py-2 rounded-3" style="background-color: #f6f7f4;" placeholder="Pilih tanaman terlebih dahulu" readonly required>
            </div>

            <div class="row g-3 mb-3 text-start">
                <div class="col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">Volume (kg)</label>
                    <input type="number" name="volume" class="form-control py-2 rounded-3" placeholder="Contoh: 2500" required>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">Harga Maks (Rp/kg)</label>
                    <input type="number" name="batas_harga" class="form-control py-2 rounded-3" placeholder="Contoh: 30000" required>
                </div>
            </div>

            <div class="mb-4 text-start">
                <label class="form-label fw-semibold text-dark small mb-1">Batas Akhir Penerimaan</label>
                <input type="date" name="batas_akhir" class="form-control py-2 rounded-3" required>
            </div>

            <button type="submit" class="th-btn th-btn-primary w-100 py-2">
                <i class="fas fa-paper-plane"></i> Kirim Permintaan
            </button>
        </form>
    </div>
</div> <!-- END OF MODAL -->
@endsection

@push('scripts')
<!-- Library JS diletakkan di bawah sebelum endsection -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // 1. Inisialisasi Select2
        $('#select_nama_tanaman').select2({
            placeholder: "-- Ketik Nama Tanaman --",
            allowClear: true,
            dropdownParent: $('#formModalRequest'),
            language: {
                noResults: function() {
                    return "Tidak ada tanaman ditemukan";
                }
            }
        });

        // 2. Fitur Otomatis Isi Komoditas (SUDAH DIPERBAIKI)
        $('#select_nama_tanaman').on('change', function() {
            // Ambil nilai dari atribut data-komoditas milik <option> yang dipilih
            var nilaiKomoditas = $(this).find(':selected').attr('data-komoditas');

            // Cek jika nilainya ada, masukkan ke input
            if (nilaiKomoditas) {
                $('#input_komoditas').val(nilaiKomoditas);
            } else {
                $('#input_komoditas').val('');
            }
        });
    });

    // Script Modal
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }

    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    // Script Filter
    function filterRequests(status) {
        const cards = document.querySelectorAll('.request-card');

        cards.forEach(card => {
            if (status === 'all') {
                card.style.display = 'block';
            } else {
                if (card.getAttribute('data-status') === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            }
        });
    }
</script>
@endpush
