<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NewsApiService
{
    public function search(string $keyword = 'kesehatan hewan'): array
    {
        $cleanKeyword = trim($keyword) ?: 'kesehatan hewan';
        $cacheKey = 'serper_vet_' . md5(strtolower($cleanKeyword));

        return Cache::remember($cacheKey, now()->addMinutes(60), function () use ($cleanKeyword) {
            try {
                $siteFilter = '(site:ditjenpkh.pertanian.go.id OR site:satwagia.com OR site:royalcanin.com/id OR site:halodoc.com/artikel)';

                $response = Http::withHeaders([
                    'X-API-KEY'    => config('services.serper.key'),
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
                        'message' => $response->json('message') ?? 'Gagal mengambil artikel dari Serper API.',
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

                return [
                    'success' => true,
                    'message' => 'Berhasil mengambil artikel kesehatan hewan.',
                    'data'    => $items,
                ];
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'message' => 'Koneksi ke API bermasalah: ' . $e->getMessage(),
                    'data'    => [],
                ];
            }
        });
    }
}