<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
class RouteService
{
    /**
     * Mengubah alamat teks menjadi koordinat.
     */
    public function cariKoordinat(string $alamat): array
    {
        $response = Http::get(
            config('services.heigit.geocode_url') . '/search',
            [
                'api_key' => config('services.heigit.api_key'),
                'text' => $alamat,
                'boundary.country' => 'ID',
                'size' => 1,
            ]
        );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Geocoding API gagal: ' . $response->body()
            );
        }

        $data = $response->json();

        if (empty($data['features'])) {
            throw new RuntimeException(
                'Alamat tidak ditemukan: ' . $alamat
            );
        }

        $fitur = $data['features'][0];
        $koordinat = $fitur['geometry']['coordinates'];

        return [
            'longitude' => (float) $koordinat[0],
            'latitude' => (float) $koordinat[1],
            'alamat' => $fitur['properties']['label'] ?? $alamat,
        ];
    }


    /**
     * Menghitung jarak perjalanan.
     */
    public function hitungJarak(
        float $longitudePetani,
        float $latitudePetani,
        float $longitudePembeli,
        float $latitudePembeli
    ): array {
        $response = Http::withHeaders([
            'Authorization' => config('services.heigit.api_key'),
            'Content-Type' => 'application/json',
        ])->post(
            'https://api.heigit.org/openrouteservice/v2/directions/driving-car',
            [
                'coordinates' => [
                    [$longitudePetani, $latitudePetani],
                    [$longitudePembeli, $latitudePembeli],
                ],
            ]
        );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Gagal menghitung rute: ' . $response->body()
            );
        }

        $data = $response->json();

        $jarak = $data['routes'][0]['summary']['distance'];

        return [
            'jarak_meter' => $jarak,
            'jarak_km' => $jarak / 1000,
            'durasi_detik' => $data['routes'][0]['summary']['duration'],
        ];
    }
}
