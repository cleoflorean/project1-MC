@extends('layouts.kurir')
@section('title', 'Profil Kurir - Tani Harvest')

@section('content')
<div class="wrap" style="padding-top: 24px; color: #334155;">

    {{-- Header Section --}}
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="margin: 0; font-size: 1.6rem; font-weight: 700; color: #1e293b; letter-spacing: -0.3px;">
                Profil Kurir - {{ $kurir->NamaLengkap ?? $user->username }}
            </h1>
            <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.9rem;">Kelola informasi identitas, kendaraan, dan rekening Anda.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('kurir.dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #ffffff; color: #475569; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                <i class="fas fa-arrow-left" style="font-size: 0.85rem;"></i> Kembali ke Dashboard
            </a>
            <a href="{{ route('kurir.profil.edit') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #15803d; color: white; padding: 10px 18px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 0.9rem; text-decoration: none; transition: background 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <i class="fas fa-edit" style="font-size: 0.85rem;"></i> Perbarui Profil & Sandi
            </a>
        </div>
    </div>

    {{-- BARIS ATAS: Foto Profil & Informasi Detail --}}
    <div style="display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 30px; width: 100%;">

        {{-- KOLOM KIRI: Foto & Hak Akses --}}
        <div style="flex: 1; min-width: 280px; max-width: 320px; display: flex; flex-direction: column; gap: 25px; box-sizing: border-box;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 25px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="margin-bottom: 15px; display: flex; justify-content: center;">
                    @if(!empty($kurir?->FotoProfil))
                        <img src="{{ asset($kurir->FotoProfil) }}" alt="Foto Profil Kurir" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1; padding: 4px; background: #fff;">
                    @else
                        <div style="width: 150px; height: 150px; border-radius: 50%; background: #15803d; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; font-weight: bold; margin: 0 auto; border: 1px solid #cbd5e1;">
                            {{ strtoupper(substr($kurir->NamaLengkap ?? $user->username ?? 'KR', 0, 2)) }}
                        </div>
                    @endif
                </div>

                <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem; line-height: 1.3; margin-bottom: 8px;">
                    {{ $kurir->NamaLengkap ?? $user->username }}
                </div>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; padding: 6px; border-radius: 4px; font-size: 0.8rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">
                    Hak Akses: Kurir Internal
                </div>

                @if(!empty($kurir?->jenis_kendaraan))
                    <div style="margin-top: 10px; background: #fefce8; border: 1px solid #fde68a; color: #92400e; padding: 6px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-truck"></i> {{ $kurir->jenis_kendaraan }}
                    </div>
                @endif
            </div>
        </div>

        {{-- KOLOM KANAN: Informasi Identitas, Kontak & Lokasi --}}
        <div style="flex: 2; min-width: 320px; display: flex; flex-direction: column; gap: 25px; box-sizing: border-box;">

            {{-- Bagian 1: Informasi Profil --}}
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-id-card" style="color: #15803d;"></i> Informasi Profil
                    </h3>
                </div>

                <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem; text-align: left;">
                    <tbody>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa; width: 32%;">Nama Lengkap</th>
                            <td style="padding: 14px 20px; color: #1e293b; font-weight: 600;">{{ $kurir->NamaLengkap ?? 'Belum diatur' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Username</th>
                            <td style="padding: 14px 20px; color: #334155; font-family: monospace; font-size: 1rem;">{{ $user->username ?? 'Belum diatur' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">NIK</th>
                            <td style="padding: 14px 20px; color: #334155;">{{ $kurir->NIK ?? 'Belum diatur' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Jenis Kelamin</th>
                            <td style="padding: 14px 20px; color: #334155;">
                                @if(($kurir->jenis_kelamin ?? null) === 'L')
                                    Laki-laki
                                @elseif(($kurir->jenis_kelamin ?? null) === 'P')
                                    Perempuan
                                @else
                                    Belum diatur
                                @endif
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Tanggal Lahir</th>
                            <td style="padding: 14px 20px; color: #334155;">
                                {{ !empty($kurir?->tanggal_lahir) ? \Carbon\Carbon::parse($kurir->tanggal_lahir)->format('d M Y') : 'Belum diatur' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Jenis Kendaraan</th>
                            <td style="padding: 14px 20px; color: #334155; font-weight: 500;">{{ $kurir->jenis_kendaraan ?? 'Belum diatur' }}</td>
                        </tr>
                        <tr>
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Bio / Deskripsi</th>
                            <td style="padding: 14px 20px; color: #334155; line-height: 1.5; font-size: 0.9rem;">
                                {{ $kurir->Bio ?: 'Belum ada deskripsi.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Bagian 2: Kontak & Lokasi --}}
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-map-marker-alt" style="color: #15803d;"></i> Kontak & Alamat
                    </h3>
                </div>

                <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem; text-align: left;">
                    <tbody>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="width: 32%; padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Alamat Surel (Email)</th>
                            <td style="padding: 14px 20px; color: #334155;">{{ $user->email ?? 'Email tidak ditemukan' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">No. Telepon / WhatsApp</th>
                            <td style="padding: 14px 20px; color: #334155; font-weight: 500;">{{ $kurir->NoWhatsApp ?? 'Belum diatur' }}</td>
                        </tr>
                        <tr>
                            <th style="padding: 14px 20px; color: #64748b; font-weight: 500; background: #fafafa;">Alamat</th>
                            <td style="padding: 14px 20px; color: #334155; line-height: 1.5; font-size: 0.9rem;">
                                <div style="background: #f8fafc; padding: 10px; border-radius: 4px; border: 1px solid #e2e8f0; box-sizing: border-box;">
                                    {!! nl2br(e($kurir?->alamat_lengkap ?: 'Belum diatur')) !!}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    {{-- DOKUMEN VERIFIKASI KURIR --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-top: 30px; width: 100%;">
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-file-alt" style="color: #15803d;"></i> Dokumen Verifikasi Kurir
            </h3>
        </div>

        <div style="padding: 25px; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
            @foreach(['foto_ktp' => 'Foto KTP', 'foto_sim' => 'Foto SIM', 'foto_skck' => 'Foto SKCK'] as $field => $label)
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; text-align: center;">
                    <div style="font-weight: 700; color: #334155; font-size: 0.9rem; margin-bottom: 12px;">{{ $label }}</div>
                    @if(!empty($kurir?->$field))
                        <a href="{{ asset('storage/' . $kurir->$field) }}" target="_blank" style="display: block;">
                            <img src="{{ asset('storage/' . $kurir->$field) }}" alt="{{ $label }}" style="width: 100%; height: 150px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff;">
                        </a>
                        <div style="margin-top: 8px; font-size: 0.78rem; color: #15803d; font-weight: 600;">
                            <i class="fas fa-external-link-alt"></i> Klik gambar untuk perbesar
                        </div>
                    @else
                        <div style="width: 100%; height: 150px; border-radius: 6px; border: 2px dashed #cbd5e1; background: #f1f5f9; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8;">
                            <i class="fas fa-image" style="font-size: 1.8rem; margin-bottom: 6px;"></i>
                            <span style="font-size: 0.8rem; font-weight: 600;">Belum diunggah</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- KOTAK FORM PENGATURAN REKENING --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-top: 30px; width: 100%;">
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-wallet" style="color: #15803d;"></i> Pengaturan Rekening Pencairan
            </h3>
        </div>

        <div style="padding: 25px;">
            <p style="color: #64748b; font-size: 0.9rem; margin-top: 0; margin-bottom: 25px;">
                <i class="fas fa-info-circle" style="color: #94a3b8; margin-right: 4px;"></i> Informasi ini bersifat rahasia dan digunakan oleh Admin untuk pencairan upah pengiriman kurir.
            </p>

            <form action="{{ route('kurir.profil.rekening') }}" method="POST">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Nama Bank / E-Wallet</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-university"></i></span>
                            <input type="text" name="NamaBank" value="{{ $user->rekening->NamaBank ?? '' }}" required placeholder="Contoh: BCA / DANA" style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Nomor Rekening / E-Wallet</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-hashtag"></i></span>
                            <input type="text" name="NoRekening" value="{{ $user->rekening->NoRekening ?? '' }}" required placeholder="Contoh: 1234567890" style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Atas Nama (Pemilik Rekening)</label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-user-circle"></i></span>
                        <input type="text" name="NamaPemilik" value="{{ $user->rekening->AtasNama ?? '' }}" required placeholder="Sesuai buku tabungan / akun e-wallet" style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                    </div>
                </div>

                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; padding: 20px; border-radius: 8px; margin-bottom: 25px; box-sizing: border-box;">
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 6px; font-size: 0.95rem;">
                        <i class="fas fa-shield-alt" style="color: #64748b; margin-right: 5px;"></i> Konfirmasi Keamanan
                    </label>
                    <p style="font-size: 0.85rem; color: #64748b; margin-top: 0; margin-bottom: 12px;">Untuk menyimpan perubahan rekening, mohon masukkan password akun Anda.</p>
                    <div style="position: relative; max-width: 400px;">
                        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" required placeholder="Masukkan password saat ini..." style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem;">
                    </div>
                </div>

                <button type="submit" style="background: #15803d; color: white; padding: 10px 24px; border: none; border-radius: 6px; font-weight: 600; font-size: 0.95rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s;">
                    <i class="fas fa-save"></i> Simpan Rekening
                </button>
            </form>
        </div>
    </div>

    {{-- KOTAK FORM UBAH KATA SANDI --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-top: 30px; width: 100%;">
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-lock" style="color: #15803d;"></i> Ubah Kata Sandi / Autentikasi Keamanan
            </h3>
        </div>

        <div style="padding: 25px;">
            <p style="color: #64748b; font-size: 0.9rem; margin-top: 0; margin-bottom: 20px;">
                <i class="fas fa-shield-alt" style="color: #94a3b8; margin-right: 4px;"></i> Pastikan kata sandi baru Anda minimal 8 karakter untuk menjaga keamanan akun kurir.
            </p>

            <form action="{{ route('kurir.profil.password') }}" method="POST">
                @csrf
                <div style="max-width: 450px; margin-bottom: 20px;">
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Kata Sandi Saat Ini</label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-lock"></i></span>
                        <input type="password" name="current_password" required placeholder="Masukkan kata sandi saat ini..." style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 25px;">
                    <div>
                        <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Kata Sandi Baru</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-key"></i></span>
                            <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter..." style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                        </div>
                        <span style="display: block; color: #94a3b8; font-size: 0.78rem; margin-top: 6px;">Minimal 8 karakter.</span>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 8px; font-size: 0.9rem;">Konfirmasi Kata Sandi Baru</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"><i class="fas fa-check-double"></i></span>
                            <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru..." style="width: 100%; padding: 10px 10px 10px 40px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; color: #1e293b;">
                        </div>
                    </div>
                </div>

                <button type="submit" style="background: #1e293b; color: white; padding: 10px 24px; border: none; border-radius: 6px; font-weight: 600; font-size: 0.95rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s;">
                    <i class="fas fa-key"></i> Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </div>

    {{-- BARIS PALING BAWAH: Rekam Jejak Pengiriman --}}
    <div style="width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-top: 30px; margin-bottom: 20px; box-sizing: border-box;">
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 15px 20px;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-shipping-fast" style="color: #15803d;"></i> Rekam Jejak Pengiriman
            </h3>
        </div>

        <div style="display: flex; flex-wrap: wrap; padding: 25px; gap: 25px;">
            <div style="flex: 1; min-width: 250px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 18px;">
                <div style="width: 55px; height: 55px; background: #dcfce7; color: #15803d; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 1.5rem; flex-shrink: 0;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #64748b; font-weight: 600; margin-bottom: 4px;">Total Pengiriman Selesai</div>
                    <div style="font-size: 1.6rem; font-weight: 700; color: #1e293b;">
                        {{ $totalSelesai }} <span style="font-size: 0.95rem; font-weight: 500; color: #64748b;">Pengantaran</span>
                    </div>
                </div>
            </div>

            <div style="flex: 1; min-width: 250px; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 18px;">
                <div style="width: 55px; height: 55px; background: #fef9c3; color: #ca8a04; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 1.5rem; flex-shrink: 0;">
                    <i class="fas fa-truck"></i>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #64748b; font-weight: 600; margin-bottom: 4px;">Pengiriman Sedang Berjalan</div>
                    <div style="font-size: 1.6rem; font-weight: 700; color: #1e293b;">
                        {{ $totalAktif }} <span style="font-size: 0.95rem; font-weight: 500; color: #64748b;">Tugas Aktif</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
