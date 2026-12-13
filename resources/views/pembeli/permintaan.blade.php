@extends('layouts.app22')

@section('title', 'Permintaan Saya - Platform Komoditas')

<!-- Pindahkan CSS ke atas agar dimuat lebih dulu sebelum konten -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@section('content')
<main class="container py-4" style="max-width: 1000px;">
    
    <!-- HEADER -->
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div class="text-start">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold text-dark mb-0">Daftar Permintaan Anda</h1>
                @if(!empty($provinceName))
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-map-marker-alt me-1"></i>Provinsi {{ $provinceName }}
                    </span>
                @endif
            </div>
            <p class="text-secondary mb-0" style="font-size: 0.95rem;">Pantau rincian spesifikasi kebutuhan dan evaluasi penawaran dari petani satu provinsi.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <!-- DROPDOWN FILTER -->
            <select id="filterStatus" class="form-select fw-semibold" style="border-radius: 8px; width: auto;" onchange="filterRequests(this.value)">
                <option value="all">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="expired">Kadaluarsa</option>
            </select>

            <button class="btn btn-success d-flex align-items-center gap-2 px-4 py-2 fw-semibold" onclick="openModal('formModalRequest')" style="border-radius: 8px; background-color: #2e7d32; white-space: nowrap;">
                <i class="fas fa-plus"></i> Buat Baru
            </button>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4 text-start" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4 text-start" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(empty($provinceId))
        <div class="alert alert-warning rounded-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 text-start" role="alert">
            <div>
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Provinsi belum diatur!</strong> Lengkapi provinsi pada alamat profil Anda sebelum membuat permintaan pengadaan.
            </div>
            <a href="{{ route('profil.edit') }}" class="btn btn-warning btn-sm fw-semibold rounded-pill px-3">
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
            <div class="card request-card border-0 p-4 mb-3 text-start" data-status="{{ $isExpired ? 'expired' : 'active' }}" style="background: #ffffff; border: 1px solid #e2e8f0 !important; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); transition: all 0.3s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.05)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px -1px rgba(0,0,0,0.02)'; this.style.borderColor='#e2e8f0';">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
                    
                    <!-- SISI KIRI (INFORMASI SPESIFIKASI) -->
                    <div class="flex-grow-1 text-start">
                        <!-- Judul dan Badge Status -->
                        <div class="d-flex align-items-center gap-2 mb-3 text-start">
                            <h4 class="m-0 fw-bold text-dark" style="font-size: 1.25rem; color: #0f172a !important;">{{ $item->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</h4>
                            <span class="px-2 py-1" style="font-size: 0.7rem; font-weight: 600; border-radius: 6px; {{ $isExpired ? 'background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;' : 'background: #ecfdf5; color: #047857; border: 1px solid #d1fae5;' }}">
                                {{ $isExpired ? 'Kadaluarsa' : 'Aktif' }}
                            </span>
                        </div>

                        <!-- Grid Spesifikasi -->
                        <div class="row g-2 text-secondary text-start" style="font-size: 0.9rem;">
                            <div class="col-12 col-md-6">
                                <i class="fas fa-tag text-success me-2" style="width: 18px;"></i>
                                Komoditas: <strong class="text-dark">{{ $item->komoditas->komoditas ?? '-' }}</strong>
                            </div>
                            <div class="col-12 col-md-6">
                                <i class="fas fa-money-bill-wave text-success me-2" style="width: 18px;"></i>
                                Harga Maks: <strong class="text-success">Rp {{ number_format($item->HargaMaksimal, 0, ',', '.') }}/kg</strong>
                            </div>
                            <div class="col-12 col-md-6">
                                <i class="fas fa-weight-hanging text-success me-2" style="width: 18px;"></i>
                                Volume: <strong class="text-dark">{{ number_format($item->JumlahDibutuhkan, 0, ',', '.') }} kg</strong>
                            </div>
                            <div class="col-12 col-md-6">
                                <i class="fas fa-calendar-alt text-success me-2" style="width: 18px;"></i>
                                Batas Akhir: <strong class="{{ $isExpired ? 'text-danger' : 'text-dark' }}">{{ \Carbon\Carbon::parse($item->BatasTanggal)->format('d M Y') }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- SISI KANAN (TOMBOL AKSI) -->
                    <div class="d-flex flex-column gap-2 text-center" style="min-width: 180px;">
                        <a href="{{ route('permintaan.penawaran', $item->idPermintaan) }}" class="fw-bold py-2 d-flex align-items-center justify-content-center gap-2" style="background-color: #00764fff; color: white; border-radius: 8px; font-size: 0.85rem; text-decoration: none; transition: background 0.2s;" onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                            <i class="fas fa-envelope-open-text"></i> Cek Tawaran
                        </a>
                        
                        @if(!$hasApprovedOffer)
                            <form action="{{ route('permintaan.destroy', $item->idPermintaan) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus permintaan ini?');" class="m-0 w-100">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="fw-bold py-2 w-100 d-flex align-items-center justify-content-center gap-2" style="background: white; color: #ef4444; border: 1px solid #fecaca; border-radius: 8px; font-size: 0.85rem; transition: all 0.2s;" onmouseover="this.style.background='#fef2f2'; this.style.borderColor='#ef4444';" onmouseout="this.style.background='white'; this.style.borderColor='#fecaca';">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </div>

                </div>
            </div>
        @empty
            <!-- JIKA DATA KOSONG -->
            <div class="text-center py-5 px-3 bg-white border rounded-3 shadow-sm">
                <i class="fas fa-folder-open text-muted mb-3" style="font-size: 3.5rem;"></i>
                <h4 class="fw-bold text-dark">Belum Ada Permintaan</h4>
                <p class="text-secondary mb-4">Anda belum membuat permintaan komoditas apapun saat ini.</p>
                <button class="btn btn-success px-4 py-2 fw-semibold" onclick="openModal('formModalRequest')" style="border-radius: 8px; background-color: #2e7d32;">
                    Buat Sekarang
                </button>
            </div>
        @endforelse
    </div>
</main>

<!-- MODAL FORM BUAT PERMINTAAN -->
<div class="modal-overlay" id="formModalRequest" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1050; justify-content: center; align-items: center; padding: 1rem;">
    <div class="card border-0 shadow-lg p-4 text-start" style="width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; background: white; border-radius: 16px;">
        
        <!-- Header Modal -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="text-start">
                <h4 class="fw-bold text-dark m-0" style="font-size: 1.25rem;">Buat Permintaan Pengadaan</h4>
                <p class="text-secondary m-0" style="font-size: 0.8rem; margin-top: 3px;">Siarkan spesifikasi Anda ke ekosistem petani.</p>
            </div>
            <button type="button" onclick="closeModal('formModalRequest')" style="background: #f1f5f9; border: none; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 50%; cursor: pointer; color: #64748b;">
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
                <input type="text" name="komoditas" id="input_komoditas" class="form-control py-2" style="border-radius: 8px; background-color: #f8fafc;" placeholder="Pilih tanaman terlebih dahulu" readonly required>
            </div>

            <div class="row g-3 mb-3 text-start">
                <div class="col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">Volume (kg)</label>
                    <input type="number" name="volume" class="form-control py-2" style="border-radius: 8px;" placeholder="Contoh: 2500" required>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold text-dark small mb-1">Harga Maks (Rp/kg)</label>
                    <input type="number" name="batas_harga" class="form-control py-2" style="border-radius: 8px;" placeholder="Contoh: 30000" required>
                </div>
            </div>
            
            <div class="mb-4 text-start">
                <label class="form-label fw-semibold text-dark small mb-1">Batas Akhir Penerimaan</label>
                <input type="date" name="batas_akhir" class="form-control py-2" style="border-radius: 8px;" required>
            </div>
            
            <button type="submit" class="btn btn-success w-100 py-2.5 fw-bold d-flex align-items-center justify-content-center gap-2" style="border-radius: 8px; background-color: #2e7d32; border: none;">
                <i class="fas fa-paper-plane"></i> Kirim Permintaan
            </button>
        </form>
    </div>
</div> <!-- END OF MODAL -->

<!-- Library JS diletakkan di bawah sebelum endsection -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // 1. Inisialisasi Select2
        $('#select_nama_tanaman').select2({
            placeholder: "-- Ketik Nama Tanaman --",
            allowClear: true,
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
@endsection