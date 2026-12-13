@extends('layouts.admin')

@section('title', 'Kelola Komoditas - Tani Harvest')
@section('header_title', 'Kelola Tanaman & Komoditas')

@section('content')
<div class="container-fluid p-0">

    {{-- NOTIFIKASI BERHASIL / GAGAL --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-3 d-flex align-items-center" role="alert" style="border-radius: 10px;">
            <i class="fas fa-check-circle me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-3 d-flex align-items-center" role="alert" style="border-radius: 10px;">
            <i class="fas fa-exclamation-circle me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-3" role="alert" style="border-radius: 10px;">
            <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Periksa kembali isian Anda:</div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $totalTanaman = $daftarKomoditas->count();
        $kategoriTerdaftar = $daftarKomoditas->pluck('komoditas')->map(fn($k) => trim((string) $k))->filter()->unique();
        $totalKategori = $kategoriTerdaftar->count();
    @endphp

    {{-- RINGKASAN SINGKAT --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body d-flex align-items-center gap-3 p-3 px-4">
                    <div class="d-flex align-items-center justify-content-center rounded-3" style="width: 48px; height: 48px; background: #ecfdf5; color: #15803d; font-size: 1.3rem;">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Total Nama Tanaman</div>
                        <div class="fw-bold text-dark" style="font-size: 1.4rem;">{{ $totalTanaman }} <span class="fw-medium text-muted" style="font-size: 0.85rem;">Tanaman</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body d-flex align-items-center gap-3 p-3 px-4">
                    <div class="d-flex align-items-center justify-content-center rounded-3" style="width: 48px; height: 48px; background: #eff6ff; color: #1d4ed8; font-size: 1.3rem;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Total Jenis Komoditas</div>
                        <div class="fw-bold text-dark" style="font-size: 1.4rem;">{{ $totalKategori }} <span class="fw-medium text-muted" style="font-size: 0.85rem;">Kategori</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- KOLOM KIRI: FORM TAMBAH TANAMAN & KOMODITAS BARU --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="m-0 fw-bold text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-plus-circle text-success"></i> Tambah Tanaman &amp; Komoditas
                    </h6>
                    <small class="text-muted d-block mt-1" style="font-size: 0.8rem;">
                        Tambahkan tanaman baru ke kategori yang sudah ada atau buat kategori komoditas baru.
                    </small>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('admin.komoditas.store') }}" method="POST">
                        @csrf

                        {{-- Input Nama Tanaman --}}
                        <div class="mb-3">
                            <label for="inputNamaTanaman" class="form-label fw-semibold text-dark small mb-1">
                                Nama Tanaman <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted" style="border-color: #cbd5e1;">
                                    <i class="fas fa-leaf"></i>
                                </span>
                                <input
                                    type="text"
                                    id="inputNamaTanaman"
                                    name="namatanaman"
                                    value="{{ old('namatanaman') }}"
                                    maxlength="100"
                                    required
                                    class="form-control @error('namatanaman') is-invalid @enderror"
                                    placeholder="Contoh: Alpukat, Jahe Merah"
                                    style="border-color: #cbd5e1;"
                                >
                            </div>
                            @error('namatanaman')
                                <small class="text-danger d-block mt-1">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- Input Kategori / Komoditas --}}
                        <div class="mb-3">
                            <label for="inputKomoditas" class="form-label fw-semibold text-dark small mb-1">
                                Komoditas <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted" style="border-color: #cbd5e1;">
                                    <i class="fas fa-tags"></i>
                                </span>
                                <input
                                    type="text"
                                    id="inputKomoditas"
                                    name="komoditas"
                                    list="datalistKomoditas"
                                    value="{{ old('komoditas') }}"
                                    maxlength="50"
                                    required
                                    class="form-control @error('komoditas') is-invalid @enderror"
                                    placeholder="Ketik komoditas baru atau pilih di bawah"
                                    style="border-color: #cbd5e1;"
                                >
                            </div>
                            <datalist id="datalistKomoditas">
                                @foreach($kategoriTersedia as $kat)
                                    <option value="{{ $kat }}"></option>
                                @endforeach
                            </datalist>
                            @error('komoditas')
                                <small class="text-danger d-block mt-1">{{ $message }}</small>
                            @enderror

                            {{-- Chip Pilih Cepat Komoditas --}}
                            @if($kategoriTersedia->isNotEmpty())
                                <div class="mt-2">
                                    <small class="text-muted d-block mb-1" style="font-size: 0.75rem;">
                                        Pilih cepat komoditas yang ada (atau ketik baru di atas):
                                    </small>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($kategoriTersedia as $kat)
                                            <button
                                                type="button"
                                                data-kategori="{{ $kat }}"
                                                onclick="pilihKomoditasCepat('inputKomoditas', this.dataset.kategori)"
                                                class="btn btn-sm py-1 px-2 rounded-pill chip-komoditas"
                                                style="font-size: 0.73rem; font-weight: 600; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;"
                                            >
                                                {{ $kat }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="btn w-100 text-white fw-bold py-2 mt-2 d-flex align-items-center justify-content-center gap-2"
                            style="background-color: #2e7d32; border-radius: 8px;"
                        >
                            <i class="fas fa-save"></i> Simpan Tanaman &amp; Komoditas
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: TABEL DAFTAR KOMODITAS --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="m-0 fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="fas fa-list-ul text-success"></i> Daftar Tanaman &amp; Komoditas
                        </h6>
                        <small class="text-muted" style="font-size: 0.78rem;">
                            Menampilkan <strong id="jumlahTampil">{{ $totalTanaman }}</strong> dari {{ $totalTanaman }} data
                        </small>
                    </div>

                    {{-- Pencarian & Filter Kategori --}}
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="position-relative">
                            <i class="fas fa-search text-muted position-absolute" style="left: 11px; top: 50%; transform: translateY(-50%); font-size: 0.82rem;"></i>
                            <input
                                type="text"
                                id="cariKomoditas"
                                onkeyup="filterTabelKomoditas()"
                                class="form-control form-control-sm ps-4"
                                placeholder="Cari tanaman / komoditas..."
                                style="width: 210px; border-radius: 8px; padding-left: 30px !important;"
                            >
                        </div>

                        <select
                            id="filterKategori"
                            onchange="filterTabelKomoditas()"
                            class="form-select form-select-sm"
                            style="width: auto; min-width: 165px; border-radius: 8px;"
                        >
                            <option value="all">Semua Komoditas</option>
                            @foreach($kategoriTerdaftar as $kat)
                                <option value="{{ strtolower($kat) }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tabelKomoditas">
                            <thead class="table-light text-muted" style="font-size: 0.8rem;">
                                <tr>
                                    <th class="ps-4" style="width: 60px;">No</th>
                                    <th>Nama Tanaman</th>
                                    <th>Komoditas</th>
                                    <th class="text-center">Digunakan</th>
                                    <th class="text-center pe-4" style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 0.88rem;">
                                @forelse($daftarKomoditas as $index => $item)
                                    <tr
                                        class="baris-komoditas"
                                        data-kategori="{{ strtolower(trim($item->komoditas)) }}"
                                        data-cari="{{ strtolower($item->namatanaman . ' ' . $item->komoditas) }}"
                                    >
                                        <td class="ps-4 text-muted fw-semibold nomor-baris">{{ $index + 1 }}</td>
                                        <td class="fw-bold text-dark">{{ $item->namatanaman }}</td>
                                        <td>
                                            <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background: #ecfdf5; color: #047857; border: 1px solid #d1fae5; font-size: 0.75rem;">
                                                {{ $item->komoditas }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if($item->permintaans_count > 0)
                                                <span class="badge bg-light text-dark border fw-semibold">
                                                    {{ $item->permintaans_count }} Permintaan
                                                </span>
                                            @else
                                                <span class="text-muted small">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-4">
                                            <div class="d-inline-flex gap-1 align-items-center">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary px-2 py-1"
                                                    title="Edit"
                                                    data-url="{{ route('admin.komoditas.update', $item->id) }}"
                                                    data-nama="{{ $item->namatanaman }}"
                                                    data-komoditas="{{ $item->komoditas }}"
                                                    onclick="bukaModalEditKomoditas(this)"
                                                >
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                @if($item->permintaans_count > 0)
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary px-2 py-1"
                                                        disabled
                                                        title="Tidak dapat dihapus karena sudah digunakan pada permintaan"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                @else
                                                    <form
                                                        action="{{ route('admin.komoditas.destroy', $item->id) }}"
                                                        method="POST"
                                                        class="m-0"
                                                        data-nama="{{ $item->namatanaman }}"
                                                        onsubmit="return confirm('Hapus tanaman &quot;' + this.dataset.nama + '&quot; dari daftar komoditas?');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-seedling d-block mb-2 fs-2 opacity-25"></i>
                                            Belum ada data tanaman dan komoditas yang terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div id="pesanKosongFilter" class="text-center py-4 text-muted" style="display: none;">
                        <i class="fas fa-search me-1"></i> Tidak ada tanaman atau komoditas yang cocok dengan pencarian.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL EDIT TANAMAN & KOMODITAS --}}
<div class="modal fade" id="modalEditKomoditas" tabindex="-1" aria-labelledby="modalEditKomoditasLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 14px;">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="modalEditKomoditasLabel">
                    <i class="fas fa-edit text-primary me-1"></i> Edit Tanaman &amp; Komoditas
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditKomoditas" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="editNamaTanaman" class="form-label fw-semibold text-dark small mb-1">
                            Nama Tanaman <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="editNamaTanaman"
                            name="namatanaman"
                            maxlength="100"
                            required
                            class="form-control"
                        >
                    </div>

                    <div class="mb-2">
                        <label for="editKomoditas" class="form-label fw-semibold text-dark small mb-1">
                            Komoditas <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="editKomoditas"
                            name="komoditas"
                            list="datalistKomoditas"
                            maxlength="50"
                            required
                            class="form-control"
                            placeholder="Ketik komoditas baru atau pilih di bawah"
                        >
                        @if($kategoriTersedia->isNotEmpty())
                            <div class="mt-2 d-flex flex-wrap gap-1">
                                @foreach($kategoriTersedia as $kat)
                                    <button
                                        type="button"
                                        data-kategori="{{ $kat }}"
                                        onclick="pilihKomoditasCepat('editKomoditas', this.dataset.kategori)"
                                        class="btn btn-sm py-1 px-2 rounded-pill"
                                        style="font-size: 0.72rem; font-weight: 600; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;"
                                    >
                                        {{ $kat }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white fw-bold px-4" style="background-color: #2e7d32;">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function pilihKomoditasCepat(targetId, nilai) {
        const input = document.getElementById(targetId);
        if (input) {
            input.value = nilai;
            input.focus();
        }
    }

    function bukaModalEditKomoditas(btn) {
        const form = document.getElementById('formEditKomoditas');
        const inputNama = document.getElementById('editNamaTanaman');
        const inputKomoditas = document.getElementById('editKomoditas');

        form.action = btn.dataset.url;
        inputNama.value = btn.dataset.nama || '';
        inputKomoditas.value = btn.dataset.komoditas || '';

        const modalEl = document.getElementById('modalEditKomoditas');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function filterTabelKomoditas() {
        const keyword = (document.getElementById('cariKomoditas').value || '').toLowerCase().trim();
        const kategori = document.getElementById('filterKategori').value;
        const rows = document.querySelectorAll('#tabelKomoditas .baris-komoditas');
        let tampil = 0;

        rows.forEach(function (row) {
            const rowKategori = row.getAttribute('data-kategori') || '';
            const rowCari = row.getAttribute('data-cari') || '';

            const cocokKategori = (kategori === 'all' || rowKategori === kategori);
            const cocokCari = (!keyword || rowCari.indexOf(keyword) !== -1);

            if (cocokKategori && cocokCari) {
                row.style.display = '';
                tampil++;
                const selNomor = row.querySelector('.nomor-baris');
                if (selNomor) {
                    selNomor.textContent = tampil;
                }
            } else {
                row.style.display = 'none';
            }
        });

        const counterEl = document.getElementById('jumlahTampil');
        if (counterEl) {
            counterEl.textContent = tampil;
        }

        const pesanKosong = document.getElementById('pesanKosongFilter');
        if (pesanKosong) {
            pesanKosong.style.display = (rows.length > 0 && tampil === 0) ? 'block' : 'none';
        }
    }
</script>
@endsection
