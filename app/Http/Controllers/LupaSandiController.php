<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class LupaSandiController extends Controller
{
    /**
     * Menampilkan halaman form lupa kata sandi (input email).
     */
    public function showLupaSandi()
    {
        return view('pembeli.lupa-sandi');
    }

    /**
     * Mengirim tautan atur ulang kata sandi ke email terdaftar (berlaku 30 menit).
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email'    => 'Format alamat email tidak valid.',
        ]);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email reset kata sandi: ' . $e->getMessage());

            return back()
                ->withInput()
                ->withErrors(['email' => 'Gagal mengirim email pemulihan. Pastikan layanan pengiriman email sudah aktif dan coba lagi.']);
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'success',
                'Tautan atur ulang kata sandi telah dikirim ke email Anda. Silakan cek kotak masuk (atau folder Spam) dalam 30 menit.'
            );
        }

        $pesanError = match ($status) {
            Password::INVALID_USER    => 'Alamat email tidak terdaftar pada sistem Tani Harvest.',
            Password::RESET_THROTTLED => 'Permintaan baru saja dikirim. Harap tunggu sekitar 1 menit sebelum meminta tautan baru.',
            default                   => 'Gagal mengirim tautan atur ulang kata sandi. Silakan coba lagi.',
        };

        return back()
            ->withInput()
            ->withErrors(['email' => $pesanError]);
    }

    /**
     * Menampilkan halaman form buat kata sandi baru dari tautan email.
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('pembeli.reset-sandi', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Memvalidasi token (maks. 30 menit) dan menyimpan kata sandi baru.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'token.required'     => 'Token pemulihan tidak valid.',
            'email.required'     => 'Alamat email wajib diisi.',
            'email.email'        => 'Format alamat email tidak valid.',
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi baru minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('success', 'Kata sandi berhasil diperbarui! Silakan masuk menggunakan kata sandi baru Anda.');
        }

        $pesanError = match ($status) {
            Password::INVALID_TOKEN => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa (melebihi 30 menit). Silakan minta tautan baru.',
            Password::INVALID_USER  => 'Alamat email tidak terdaftar pada sistem Tani Harvest.',
            default                 => 'Gagal memperbarui kata sandi. Silakan minta tautan pemulihan baru.',
        };

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $pesanError]);
    }
}
