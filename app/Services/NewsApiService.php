<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NewsApiService
{
    public function search(string $keyword = 'kesehatan hewan'): array
    {
        $apiKey = trim((string) config('services.serper.key'));
        if ($apiKey === '') {
            return [
                'success' => false,
                'message' => 'SERPER_API_KEY belum diisi di file .env.',
                'data'    => [],
            ];
        }

        $cleanKeyword = trim($keyword) ?: 'kesehatan hewan';
        $cacheKey = 'serper_vet_' . substr(md5($apiKey), 0, 8) . '_' . md5(strtolower($cleanKeyword));

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['success'] ?? false) === true) {
            return $cached;
        }

        try {
            $siteFilter = '(site:ditjenpkh.pertanian.go.id OR site:satwagia.com OR site:royalcanin.com/id OR site:halodoc.com/artikel)';
            $httpOptions = [];
            if ($caBundle = $this->resolveCaBundlePath()) {
                $httpOptions['verify'] = $caBundle;
            }

            $response = Http::withOptions($httpOptions)->withHeaders([
                'X-API-KEY'    => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)->post(config('services.serper.url'), [
                'q'   => "{$cleanKeyword} {$siteFilter}",
                'gl'  => 'id',
                'hl'  => 'id',
                'num' => 10,
            ]);

            if ($response->failed()) {
                return [
                    'success' => false,
                    'message' => $response->json('message') ?? 'Gagal mengambil artikel dari Serper API (HTTP ' . $response->status() . ').',
                    'data'    => [],
                ];
            }

            $items = collect($response->json('organic', []))
                ->filter(fn ($item) => !empty($item['title']) && !empty($item['link']))
                ->map(fn ($item) => [
                    'judul'        => $item['title'],
                    'link'         => $item['link'],
                    'ringkasan'    => $item['snippet'] ?? 'Baca selengkapnya pada situs sumber.',
                    'gambar'       => $item['imageUrl'] ?? $item['thumbnailUrl'] ?? null,
                    'sumber'       => parse_url($item['link'], PHP_URL_HOST),
                    'published_at' => $item['date'] ?? null,
                ])
                ->values()
                ->all();

            $result = [
                'success' => true,
                'message' => 'Berhasil mengambil artikel kesehatan hewan.',
                'data'    => $items,
            ];

            if (!empty($items)) {
                Cache::put($cacheKey, $result, now()->addMinutes(60));
            }

            return $result;
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Koneksi ke API bermasalah: ' . $e->getMessage(),
                'data'    => [],
            ];
        }
    }

    /**
     * Cari berkas CA bundle yang valid bila curl.cainfo di php.ini menunjuk ke folder Laragon lama.
     */
    private function resolveCaBundlePath(): ?string
    {
        $configured = trim((string) ini_get('curl.cainfo'));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = [
            trim((string) ini_get('openssl.cafile')),
            trim((string) env('CURL_CA_BUNDLE', '')),
            trim((string) env('SSL_CERT_FILE', '')),
            dirname(PHP_BINARY, 4) . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem',
            dirname(base_path(), 2) . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem',
        ];

        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}