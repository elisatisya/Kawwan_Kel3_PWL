<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NewsApiService
{
    /**
     * Kata penanda bahwa artikel membahas hewan / kesehatan hewan.
     *
     * @var array<int, string>
     */
    private const ANIMAL_TERMS = [
        'hewan', 'satwa', 'ternak', 'peliharaan', 'veteriner', 'puskeswan',
        'anjing', 'kucing', 'sapi', 'kambing', 'domba', 'babi', 'kerbau',
        'ayam', 'unggas', 'burung', 'kuda', 'rabies', 'pmk', 'antraks',
        'flu burung', 'lumpy skin', 'zoonosis',
    ];

    public function search(string $keyword = 'kesehatan hewan'): array
    {
        $cleanKeyword = trim($keyword) ?: 'kesehatan hewan';
        $cacheKey = 'newsdata_v2_' . md5(strtolower($cleanKeyword));

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $apiKey = config('services.newsdata.key');
        if (empty($apiKey)) {
            return [
                'success' => false,
                'message' => 'NEWSDATA_API_KEY belum dikonfigurasi pada file .env.',
                'data'    => [],
            ];
        }

        try {
            $http = $this->buildHttpClient();
            $tokens = $this->tokenize($cleanKeyword);

            // Cari di judul dulu supaya hasil benar-benar membahas topiknya.
            $items = $this->fetch($http, $apiKey, [
                'qInTitle' => implode(' AND ', $tokens),
            ]);

            if ($items === null) {
                return $this->gagal('Gagal mengambil data dari API berita.');
            }

            // Judul tidak menemukan apa pun: longgarkan ke pencarian umum.
            if ($items === []) {
                $items = $this->fetch($http, $apiKey, [
                    'q' => implode(' AND ', $tokens),
                ]) ?? [];
            }

            // Saring lagi di sisi server agar benar-benar relevan.
            $items = collect($items)
                ->filter(fn (array $item) => $this->isRelevant($item, $tokens))
                ->unique('link')
                ->values()
                ->all();

            $result = [
                'success' => true,
                'message' => $items === []
                    ? 'Tidak ada artikel yang relevan untuk kata kunci tersebut.'
                    : 'Berhasil mengambil artikel.',
                'data'    => $items,
            ];

            // Cache 15 menit, hanya jika permintaan API berhasil.
            Cache::put($cacheKey, $result, now()->addMinutes(15));

            return $result;
        } catch (\Throwable $e) {
            return $this->gagal('Koneksi ke layanan berita bermasalah. Periksa koneksi internet atau konfigurasi SSL PHP.');
        }
    }

    private function buildHttpClient()
    {
        $http = Http::timeout(10);

        // Jika curl.cainfo di php.ini menunjuk ke file yang tidak ada
        // (mis. folder Laragon dipindah), pakai cacert.pem yang tersedia.
        $caInfo = ini_get('curl.cainfo');
        if (! $caInfo || ! is_file($caInfo)) {
            $candidates = array_filter([
                config('services.newsdata.ca_bundle'),
                dirname(base_path(), 2) . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem',
            ]);
            foreach ($candidates as $path) {
                if (is_file($path)) {
                    return $http->withOptions(['verify' => $path]);
                }
            }
        }

        return $http;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<int, array<string, mixed>>|null  null jika API gagal
     */
    private function fetch($http, string $apiKey, array $query): ?array
    {
        $response = $http->get(config('services.newsdata.url'), $query + [
            'apikey'          => $apiKey,
            'language'        => 'id',
            'removeduplicate' => 1,
        ]);

        if ($response->failed() || $response->json('status') !== 'success') {
            return null;
        }

        return collect($response->json('results', []))
            ->filter(fn ($item) => ! empty($item['title']) && ! empty($item['link']))
            ->map(fn ($item) => [
                'judul'        => trim((string) $item['title']),
                'link'         => html_entity_decode((string) $item['link'], ENT_QUOTES, 'UTF-8'),
                'ringkasan'    => $item['description'] ?? 'Baca selengkapnya pada situs sumber.',
                'gambar'       => ! empty($item['image_url'])
                    ? html_entity_decode((string) $item['image_url'], ENT_QUOTES, 'UTF-8')
                    : null,
                'sumber'       => $item['source_name'] ?? $item['source_id'] ?? parse_url($item['link'], PHP_URL_HOST),
                'published_at' => $item['pubDate'] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * Pecah kata kunci menjadi kata penting (minimal 3 huruf).
     *
     * @return array<int, string>
     */
    private function tokenize(string $keyword): array
    {
        $tokens = collect(preg_split('/\s+/', Str::lower($keyword)))
            ->filter(fn ($kata) => mb_strlen($kata) >= 3)
            ->values()
            ->all();

        return $tokens ?: [Str::lower($keyword)];
    }

    /**
     * Relevan jika memuat semua kata kunci DAN membahas topik hewan.
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $tokens
     */
    private function isRelevant(array $item, array $tokens): bool
    {
        $teks = Str::lower($item['judul'] . ' ' . strip_tags((string) $item['ringkasan']));

        foreach ($tokens as $kata) {
            if (! str_contains($teks, $kata)) {
                return false;
            }
        }

        return Str::contains($teks, self::ANIMAL_TERMS);
    }

    /**
     * @return array{success: bool, message: string, data: array<int, mixed>}
     */
    private function gagal(string $pesan): array
    {
        return [
            'success' => false,
            'message' => $pesan,
            'data'    => [],
        ];
    }
}