<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class RouteService
{
    /**
     * Mengubah alamat teks menjadi koordinat, dengan fallback wilayah dan validasi kabupaten/kota.
     */
    
    public function cariKoordinat(string $alamat, ?string $expectedRegency = null): array
    {
        $normalizedRegency = strtolower(trim($expectedRegency ?? ''));

        $queries = [$alamat];

        if ($expectedRegency !== null && trim($expectedRegency) !== '') {
            $queries[] = $alamat . ', ' . $expectedRegency;
        }

        $fallbackFeature = null;
        $fallbackQuery = $alamat;

        foreach (array_unique($queries) as $query) {
            $response = Http::get(
                config('services.heigit.geocode_url') . '/search',
                [
                    'api_key' => config('services.heigit.api_key'),
                    'text' => $query,
                    'boundary.country' => 'ID',
                    'size' => 5,
                ]
            );

            if (!$response->successful()) {
                throw new RuntimeException(
                    'Geocoding API gagal: ' . $response->body()
                );
            }

            $data = $response->json();

            if (empty($data['features'])) {
                continue;
            }

            foreach ($data['features'] as $fitur) {
                if ($fallbackFeature === null) {
                    $fallbackFeature = $fitur;
                    $fallbackQuery = $query;
                }

                if ($normalizedRegency === '') {
                    return $this->formatKoordinat($fitur, $query);
                }

                $props = $fitur['properties'] ?? [];

                $haystacks = array_filter([
                    $props['county'] ?? '',
                    $props['locality'] ?? '',
                    $props['localadmin'] ?? '',
                    $props['region'] ?? '',
                    $props['label'] ?? '',
                ]);

                foreach ($haystacks as $h) {
                    if (str_contains(
                        strtolower((string) $h),
                        $normalizedRegency
                    )) {
                        return $this->formatKoordinat($fitur, $query);
                    }
                }
            }
        }

        if ($fallbackFeature !== null) {
            return $this->formatKoordinat($fallbackFeature, $fallbackQuery);
        }

        throw new RuntimeException(
            'Alamat tidak ditemukan: ' . $alamat
        );
    }


    private function formatKoordinat(array $fitur, string $fallbackLabel): array
    {
        $koordinat = $fitur['geometry']['coordinates'];

        return [
            'longitude' => (float) $koordinat[0],
            'latitude' => (float) $koordinat[1],
            'alamat' => $fitur['properties']['label'] ?? $fallbackLabel,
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
