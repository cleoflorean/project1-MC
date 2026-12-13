@extends('layouts.kurir')
@section('title', 'Edit Profil Kurir - Tani Harvest')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.default.min.css">
<link rel="stylesheet" href="{{ asset('css/region-select.css') }}">
@endpush

@section('content')
<div class="wrap" style="padding-top: 24px; color: #334155;">

    {{-- HEADER SECTION --}}
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="margin: 0; font-size: 1.6rem; font-weight: 700; color: #1e293b; letter-spacing: -0.3px;">Konfigurasi Akun Kurir</h1>
            <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.9rem;">Perbarui identitas, kendaraan, alamat, dan kata sandi Anda.</p>
        </div>
        <div>
            <a href="{{ route('kurir.profil') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #ffffff; color: #475569; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.85rem; transition: all 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                <i class="fas fa-arrow-left" style="font-size: 0.8rem;"></i> Kembali ke Profil
            </a>
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 35px;">

        {{-- FORM 1: UPDATE PROFIL KURIR --}}
        <form action="{{ route('kurir.profil.update') }}" method="POST" enctype="multipart/form-data" style="margin: 0;">
            @csrf
            @method('PUT')

            <input type="hidden" name="hapus_foto" id="hapus_foto_input" value="0">

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-edit" style="color: #64748b;"></i> Pembaruan Identitas, Kendaraan &amp; Dokumen Kurir
                    </h3>
                </div>

                <div style="padding: 30px 25px; display: flex; flex-direction: column; gap: 25px;">

                    {{-- UPLOAD FOTO PROFIL SECTION --}}
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 10px 0 20px 0; border-bottom: 1px dashed #e2e8f0; margin-bottom: 10px;">
                        <div style="margin-bottom: 15px; position: relative;">
                            @if($kurir && $kurir->FotoProfil)
                                <img id="current-photo" src="{{ asset($kurir->FotoProfil) }}" alt="Foto Profil" style="width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 4px solid #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: #fff;">

                                <div id="no-photo-placeholder" style="display: none; width: 130px; height: 130px; border-radius: 50%; background: #f1f5f9; border: 2px dashed #cbd5e1; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
                                    <i class="fas fa-truck" style="font-size: 2.5rem; margin-bottom: 5px;"></i>
                                    <span style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: #94a3b8;">No Image</span>
                                </div>
                            @else
                                <div id="no-photo-placeholder" style="width: 130px; height: 130px; border-radius: 50%; background: #f1f5f9; border: 2px dashed #cbd5e1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
                                    <i class="fas fa-truck" style="font-size: 2.5rem; margin-bottom: 5px;"></i>
                                    <span style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: #94a3b8;">No Image</span>
                                </div>
                            @endif
                        </div>

                        <div style="text-align: center; max-width: 350px;">
                            <div style="display: flex; gap: 10px; justify-content: center; margin-bottom: 8px;">
                                <label style="display: inline-block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; cursor: pointer; background: #f1f5f9; padding: 6px 12px; border-radius: 4px; border: 1px solid #cbd5e1;">
                                    <i class="fas fa-camera" style="margin-right: 5px;"></i> Pilih Foto Baru
                                    <input type="file" name="FotoProfile" id="input-foto" accept="image/*" style="display: none;" onchange="batalHapusFoto(this)">
                                </label>

                                @if($kurir && $kurir->FotoProfil)
                                <button type="button" id="btn-hapus-foto" onclick="triggerHapusFoto()" style="font-size: 0.75rem; font-weight: 700; color: #dc2626; text-transform: uppercase; letter-spacing: 0.5px; cursor: pointer; background: #fef2f2; padding: 6px 12px; border-radius: 4px; border: 1px solid #fca5a5;">
                                    <i class="fas fa-trash-alt" style="margin-right: 5px;"></i> Hapus
                                </button>
                                @endif
                            </div>

                            <span id="nama-file-terpilih" style="font-size: 0.8rem; color: #15803d; margin-top: 5px; display: block; font-weight: 600;"></span>
                            <span style="display: block; color: #94a3b8; font-size: 0.75rem; margin-top: 6px; line-height: 1.4;">Ekstensi: JPG, JPEG, PNG. Maksimal ukuran file: 2 MB.</span>
                        </div>
                    </div>

                    {{-- READ ONLY FIELDS --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Username Sistem (Permanen)</label>
                            <input type="text" value="{{ $user->username }}" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f1f5f9; color: #64748b; font-family: monospace; font-size: 0.95rem; box-sizing: border-box; cursor: not-allowed;" disabled>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Alamat Email Terdaftar (Permanen)</label>
                            <input type="email" value="{{ $user->email }}" style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f1f5f9; color: #64748b; font-size: 0.95rem; box-sizing: border-box; cursor: not-allowed;" disabled>
                        </div>
                    </div>

                    {{-- EDITABLE IDENTITAS & KENDARAAN --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Nama Lengkap <span style="color: #dc2626;">*</span></label>
                            <input type="text" name="NamaLengkap" maxlength="60" value="{{ old('NamaLengkap', $kurir->NamaLengkap ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Nomor Telepon / No WhatsApp <span style="color: #dc2626;">*</span></label>
                            <input type="text" name="NoWhatsApp" maxlength="17" value="{{ old('NoWhatsApp', $kurir->NoWhatsApp ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">NIK (Nomor Induk Kependudukan)</label>
                            <input type="text" name="NIK" maxlength="20" inputmode="numeric" value="{{ old('NIK', $kurir->NIK ?? '') }}" placeholder="Nomor pada KTP" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Jenis Kelamin</label>
                            <select name="jenis_kelamin" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" {{ old('jenis_kelamin', $kurir->jenis_kelamin ?? '') === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin', $kurir->jenis_kelamin ?? '') === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" max="{{ date('Y-m-d') }}" value="{{ old('tanggal_lahir', $kurir->tanggal_lahir ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Jenis Kendaraan</label>
                            <input type="text" name="jenis_kendaraan" maxlength="50" list="daftar-kendaraan" value="{{ old('jenis_kendaraan', $kurir->jenis_kendaraan ?? '') }}" placeholder="Sepeda motor, Mobil pikap, dll." style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;">
                            <datalist id="daftar-kendaraan">
                                <option value="Sepeda motor"></option>
                                <option value="Mobil pikap"></option>
                                <option value="Mobil boks"></option>
                            </datalist>
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Bio / Deskripsi</label>
                        <textarea name="Bio" rows="3" placeholder="Ceritakan singkat pengalaman atau area pengantaran Anda..." style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; resize: vertical; background: #ffffff;">{{ old('Bio', $kurir->Bio ?? '') }}</textarea>
                    </div>

                    {{-- WILAYAH 4 TINGKAT --}}
                    <div class="region-grid-2">
                        <div>
                            <label for="province_id" style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Provinsi <span style="color: #dc2626;">*</span></label>
                            <select id="province_id" name="province_id" data-old="{{ old('province_id', $kurir->province_id ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province->id }}" {{ old('province_id', $kurir->province_id ?? '') == $province->id ? 'selected' : '' }}>
                                        {{ $province->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="regency_id" style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Kabupaten / Kota <span style="color: #dc2626;">*</span></label>
                            <select id="regency_id" name="regency_id" data-url="{{ route('wilayah.regencies', ['province_id' => '__ID__']) }}" data-old="{{ old('regency_id', $kurir->regency_id ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required disabled>
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                            </select>
                        </div>
                        <div>
                            <label for="district_id" style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Kecamatan <span style="color: #dc2626;">*</span></label>
                            <select id="district_id" name="district_id" data-url="{{ route('wilayah.districts', ['regency_id' => '__ID__']) }}" data-old="{{ old('district_id', $kurir->district_id ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required disabled>
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                        </div>
                        <div>
                            <label for="village_id" style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Kelurahan / Desa <span style="color: #dc2626;">*</span></label>
                            <select id="village_id" name="village_id" data-url="{{ route('wilayah.villages', ['district_id' => '__ID__']) }}" data-old="{{ old('village_id', $kurir->village_id ?? '') }}" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required disabled>
                                <option value="">-- Pilih Kelurahan/Desa --</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Alamat Lengkap (Jalan / RT / RW / Patokan) <span style="color: #dc2626;">*</span></label>
                        <textarea name="Alamat" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; height: 95px; box-sizing: border-box; resize: vertical; background: #ffffff;" required>{{ old('Alamat', $kurir->Alamat ?? '') }}</textarea>
                    </div>

                    {{-- PEMBARUAN DOKUMEN VERIFIKASI (OPSIONAL) --}}
                    <div style="border-top: 1px dashed #e2e8f0; padding-top: 20px;">
                        <div style="font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                            <i class="fas fa-file-upload" style="color: #15803d; margin-right: 6px;"></i> Perbarui Dokumen Verifikasi (Opsional)
                        </div>
                        <p style="font-size: 0.8rem; color: #64748b; margin-top: 0; margin-bottom: 16px;">Biarkan kosong jika tidak ingin mengganti dokumen yang sudah ada. Format JPG, JPEG, atau PNG (maks. 2 MB).</p>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                            @foreach(['foto_ktp' => 'Foto KTP', 'foto_sim' => 'Foto SIM', 'foto_skck' => 'Foto SKCK'] as $docField => $docLabel)
                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px;">
                                    <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">{{ $docLabel }}</label>
                                    @if(!empty($kurir?->$docField))
                                        <div style="margin-bottom: 8px; font-size: 0.78rem; color: #15803d; font-weight: 600;">
                                            <i class="fas fa-check-circle"></i> Sudah terunggah
                                            (<a href="{{ asset('storage/' . $kurir->$docField) }}" target="_blank" style="text-decoration: underline; color: #15803d;">Lihat</a>)
                                        </div>
                                    @else
                                        <div style="margin-bottom: 8px; font-size: 0.78rem; color: #94a3b8;">Belum ada file</div>
                                    @endif
                                    <input type="file" name="{{ $docField }}" accept="image/jpeg,image/png,image/jpg" style="width: 100%; font-size: 0.82rem; color: #334155;">
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>

                <div style="background: #fafafa; border-top: 1px solid #e2e8f0; padding: 15px 25px; text-align: right;">
                    <button type="submit" style="background: #15803d; color: white; border: none; padding: 11px 24px; border-radius: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: background 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <i class="fas fa-check" style="margin-right: 6px; font-size: 0.85rem;"></i> Simpan Perubahan Profil
                    </button>
                </div>
            </div>
        </form>

        {{-- FORM 2: UPDATE PASSWORD --}}
        <form action="{{ route('kurir.profil.password') }}" method="POST" style="margin: 0;">
            @csrf

            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-lock" style="color: #64748b;"></i> Autentikasi Keamanan &amp; Sandi Sistem
                    </h3>
                </div>

                <div style="padding: 25px; display: flex; flex-direction: column; gap: 20px;">
                    <div style="max-width: 500px;">
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Kata Sandi Saat Ini <span style="color: #dc2626;">*</span></label>
                        <input type="password" name="current_password" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Kata Sandi Baru Sistem <span style="color: #dc2626;">*</span></label>
                            <input type="password" name="password" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                            <span style="display: block; color: #94a3b8; font-size: 0.75rem; margin-top: 4px;">Kombinasi minimal harus bermuatan 8 karakter.</span>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Konfirmasi Kata Sandi Baru <span style="color: #dc2626;">*</span></label>
                            <input type="password" name="password_confirmation" style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; color: #1e293b; box-sizing: border-box; background: #ffffff;" required>
                        </div>
                    </div>
                </div>

                <div style="background: #fafafa; border-top: 1px solid #e2e8f0; padding: 15px 25px; text-align: right;">
                    <button type="submit" style="background: #1e293b; color: white; border: none; padding: 11px 24px; border-radius: 6px; font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: background 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <i class="fas fa-key" style="margin-right: 6px; font-size: 0.85rem;"></i> Perbarui Kata Sandi Akun
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function triggerHapusFoto() {
        document.getElementById('hapus_foto_input').value = '1';

        if (document.getElementById('current-photo')) document.getElementById('current-photo').style.display = 'none';
        if (document.getElementById('btn-hapus-foto')) document.getElementById('btn-hapus-foto').style.display = 'none';

        if (document.getElementById('no-photo-placeholder')) {
            document.getElementById('no-photo-placeholder').style.display = 'flex';
        }

        document.getElementById('input-foto').value = '';
        document.getElementById('nama-file-terpilih').textContent = 'Foto akan dihapus saat disimpan.';
        document.getElementById('nama-file-terpilih').style.color = '#dc2626';
    }

    function batalHapusFoto(input) {
        if (input.files && input.files[0]) {
            document.getElementById('hapus_foto_input').value = '0';

            if (document.getElementById('current-photo')) document.getElementById('current-photo').style.display = 'none';
            if (document.getElementById('no-photo-placeholder')) document.getElementById('no-photo-placeholder').style.display = 'none';

            document.getElementById('nama-file-terpilih').textContent = 'File terpilih: ' + input.files[0].name;
            document.getElementById('nama-file-terpilih').style.color = '#15803d';
        }
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="{{ asset('js/region-select.js') }}"></script>
@endpush
