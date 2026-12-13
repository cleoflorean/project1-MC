<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Kurir;
use App\Models\Profile;
use App\Models\Province;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
        public function showKurir()
    {
        $provinces = Province::orderBy('name')->get();
        return view('kurir.register', compact('provinces'));
    }

    public function showRegister()
    {
        $provinces = Province::orderBy('name')->get();
        return view('pembeli.register', compact('provinces'));
    }

    public function store(Request $request)
    {
        $isKurir = $request->input('role') === 'kurir';

        $rules = [
            'username'    => 'required|string|max:255|unique:users,username',
            'email'       => 'required|email|max:255|unique:users,email',
            'password'    => 'required|string|min:8|confirmed',
            'role'        => 'required|in:petani,pembeli,kurir',
            'NamaLengkap' => 'required|string|max:255',
            'NoWhatsApp'  => 'required|string|max:20',
            'Alamat'      => 'required|string',
            'province_id' => ['required', 'exists:provinces,id'],
            'regency_id'  => ['required', Rule::exists('regencies', 'id')->where('province_id', $request->province_id)],
            'district_id' => ['required', Rule::exists('districts', 'id')->where('regency_id', $request->regency_id)],
            'village_id'  => ['required', Rule::exists('villages', 'id')->where('district_id', $request->district_id)],
        ];

        if ($isKurir) {
            $rules = array_merge($rules, [
                'foto_sim'        => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'foto_ktp'        => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'foto_skck'       => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'NIK'             => 'required|string|max:20',
                'jenis_kelamin'   => 'required|in:L,P',
                'tanggal_lahir'   => 'required|date',
                'jenis_kendaraan' => 'required|string|max:50',
            ]);
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($request, $validated, $isKurir) {
            // 1. Simpan data autentikasi ke tabel users
            $user = User::create([
                'username' => $validated['username'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => $validated['role'],
            ]);

            // 2. Simpan biodata ke tabel sesuai role
            $biodata = [
                'user_id'     => $user->id,
                'NamaLengkap' => $validated['NamaLengkap'],
                'NoWhatsApp'  => $validated['NoWhatsApp'],
                'province_id' => $validated['province_id'],
                'regency_id'  => $validated['regency_id'],
                'district_id' => $validated['district_id'],
                'village_id'  => $validated['village_id'],
                'Alamat'      => $validated['Alamat'],
            ];

            if ($isKurir) {
                $kurirData = array_merge($biodata, [
                    'foto_sim'        => $request->file('foto_sim')->store('kurir_docs', 'public'),
                    'foto_ktp'        => $request->file('foto_ktp')->store('kurir_docs', 'public'),
                    'foto_skck'       => $request->file('foto_skck')->store('kurir_docs', 'public'),
                    'NIK'             => $validated['NIK'],
                    'jenis_kelamin'   => $validated['jenis_kelamin'],
                    'tanggal_lahir'   => $validated['tanggal_lahir'],
                    'jenis_kendaraan' => $validated['jenis_kendaraan'],
                ]);

                Kurir::create($kurirData);
            } else {
                Profile::create($biodata);
            }
        });

        return redirect()->route('login')->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    public function getRegencies($province_id)
    {
        return response()->json(
            Regency::where('province_id', $province_id)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }

    public function getDistricts($regency_id)
    {
        return response()->json(
            District::where('regency_id', $regency_id)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }

    public function getVillages($district_id)
    {
        return response()->json(
            Village::where('district_id', $district_id)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }
}