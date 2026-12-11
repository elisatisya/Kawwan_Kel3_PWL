<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Artikel — KAWWAN Kader</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body>

    <div class="dokter-shell">

        @include('kader.partials.sidebar')

        <div class="dokter-main">
            @include('kader.partials.topbar', [
                'title' => 'Kelola Artikel Kesehatan Hewan',
                'subtitle' => 'Cari dan kurasi artikel dari internet, lalu publikasikan ke halaman utama untuk pemilik hewan.',
            ])

            <main class="dokter-content">

                @if (session('success'))
                    <div class="dokter-alert is-success">
                        <p>{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div class="dokter-alert is-error">
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="dokter-alert is-error">
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                {{-- PANEL 1: PENCARIAN ARTIKEL DARI NEWSDATA.IO API --}}
                <section class="dokter-card kawwan-api-panel"
                         id="kaderArtikelApi"
                         data-search-url="{{ route('kader.artikel.search-api') }}"
                         data-import-url="{{ route('kader.artikel.import') }}"
                         data-csrf="{{ csrf_token() }}"
                         data-default-img="{{ asset('images/klinik-hewan.png') }}">

                    <div class="kawwan-search-row">
                        <input type="text"
                               id="api-keyword"
                               class="kawwan-input"
                               value="kesehatan hewan"
                               placeholder="Masukkan topik, misal: rabies, vaksin kucing, perawatan anjing...">
                        <button type="button" id="btn-search-api" class="kawwan-btn-primary">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span>Cari Artikel</span>
                        </button>
                    </div>

                    <div class="kawwan-tag-group" role="group" aria-label="Preset topik pencarian">
                        <button type="button" class="kawwan-tag-btn is-active" data-q="kesehatan hewan">Kesehatan Hewan</button>
                        <button type="button" class="kawwan-tag-btn" data-q="rabies">Rabies</button>
                        <button type="button" class="kawwan-tag-btn" data-q="vaksin kucing">Vaksin Kucing</button>
                        <button type="button" class="kawwan-tag-btn" data-q="hewan peliharaan">Hewan Peliharaan</button>
                        <button type="button" class="kawwan-tag-btn" data-q="anjing kucing">Anjing &amp; Kucing</button>
                    </div>

                    <div id="api-status" class="kawwan-api-status" aria-live="polite"></div>
                    <div id="api-results" class="kawwan-article-grid"></div>
                </section>

                {{-- PANEL 2: DAFTAR ARTIKEL TERSIMPAN DI DATABASE --}}
                <section class="dokter-card kawwan-saved-panel">
                    <div class="kawwan-panel-head">
                        <div class="kader-head">
                            <h3>Artikel Tersimpan</h3>
                            <p>Artikel berstatus <strong>Published</strong> otomatis tampil di halaman utama untuk Pemilik Hewan.</p>
                        </div>
                        <span class="antrean-count">Total: {{ $artikels->total() }} Artikel</span>
                    </div>

                    @if ($artikels->isEmpty())
                        <div class="dokter-empty kawwan-empty-state">
                            <i class="fa-solid fa-newspaper"></i>
                            <p>Belum ada artikel yang diimpor. Gunakan panel pencarian di atas untuk menambahkan artikel.</p>
                        </div>
                    @else
                        <div class="dokter-table-wrap">
                            <table class="dokter-table kawwan-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Judul &amp; Sumber</th>
                                        <th>Kategori</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($artikels as $artikel)
                                        @php
                                            $thumb = $artikel->gambar
                                                ? (str_starts_with($artikel->gambar, 'http') ? $artikel->gambar : asset('storage/' . $artikel->gambar))
                                                : asset('images/klinik-hewan.png');
                                            $sumberLabel = $artikel->sumber ?: (parse_url($artikel->link, PHP_URL_HOST) ?: 'Sumber Eksternal');
                                        @endphp
                                        <tr>
                                            <td>{{ $loop->iteration + ($artikels->currentPage() - 1) * $artikels->perPage() }}</td>
                                            <td>
                                                <div class="kawwan-saved-item">
                                                    <img src="{{ $thumb }}"
                                                         alt="{{ $artikel->judul }}"
                                                         class="kawwan-saved-thumb"
                                                         data-fallback-src="{{ asset('images/klinik-hewan.png') }}">
                                                    <div class="kawwan-saved-meta">
                                                        <a href="{{ $artikel->link }}"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           class="kawwan-saved-title">
                                                            {{ $artikel->judul }}
                                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                        </a>
                                                        <small class="kawwan-saved-source">{{ $sumberLabel }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="kawwan-badge">{{ $artikel->kategori }}</span>
                                            </td>
                                            <td>
                                                @if ($artikel->status === 'published')
                                                    <span class="kawwan-status-badge is-published">Published</span>
                                                @else
                                                    <span class="kawwan-status-badge is-draft">Draft</span>
                                                @endif
                                            </td>
                                            <td>
                                                {{ ($artikel->published_at ?? $artikel->created_at)?->format('d M Y') ?? '-' }}
                                            </td>
                                            <td>
                                                @php
                                                    $artikelPayload = [
                                                        'id' => $artikel->id,
                                                        'judul' => $artikel->judul,
                                                        'sumber' => $sumberLabel,
                                                        'link' => $artikel->link,
                                                        'kategori' => $artikel->kategori,
                                                        'status' => $artikel->status,
                                                        'status_label' => $artikel->status === 'published' ? 'Published' : 'Draft',
                                                        'tanggal' => ($artikel->published_at ?? $artikel->created_at)?->format('d M Y') ?? '-',
                                                        'deskripsi' => $artikel->deskripsi ?: 'Tidak ada ringkasan deskripsi untuk artikel ini.',
                                                        'thumb' => $thumb,
                                                        'toggle_url' => route('kader.artikel.update-status', $artikel),
                                                        'next_status' => $artikel->status === 'published' ? 'draft' : 'published',
                                                        'delete_url' => route('kader.artikel.destroy', $artikel),
                                                    ];
                                                @endphp
                                                <div class="booking-actions">
                                                    <button type="button"
                                                            class="booking-action-btn booking-action-pay"
                                                            onclick="openDetailArtikelKaderModal(this)"
                                                            data-artikel='@json($artikelPayload)'>
                                                        <i class="fa-solid fa-eye"></i>
                                                        Detail
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($artikels->hasPages())
                            <div class="kader-pagination-wrap">
                                {{ $artikels->links() }}
                            </div>
                        @endif
                    @endif
                </section>

                {{-- MODAL DETAIL & AKSI ARTIKEL KADER --}}
                <div id="modalDetailArtikelKader" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
                    <div class="pemilik-modal-overlay" onclick="closeDetailArtikelKaderModal()"></div>
                    <div class="pemilik-modal-dialog kader-detail-dialog">
                        <div class="pemilik-modal-head">
                            <div>
                                <h2>Detail <span>Artikel</span></h2>
                                <p>Informasi artikel tersimpan, status publikasi, dan tindakan pengelolaan.</p>
                            </div>
                            <button type="button" class="pemilik-modal-close" onclick="closeDetailArtikelKaderModal()" aria-label="Tutup">&times;</button>
                        </div>

                        <div class="kader-detail-section">
                            <div class="kader-detail-section-head">
                                <h3><i class="fa-solid fa-newspaper"></i> Ringkasan Artikel</h3>
                                <span id="daStatusBadge" class="kawwan-status-badge">-</span>
                            </div>
                            <div class="kader-detail-grid">
                                <div class="kader-detail-item is-full">
                                    <small>Judul Artikel</small>
                                    <strong id="daJudul">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Sumber</small>
                                    <strong id="daSumber">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Kategori</small>
                                    <strong id="daKategori">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Tanggal</small>
                                    <strong id="daTanggal">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Tautan Asli</small>
                                    <a id="daExternalLink" href="#" target="_blank" rel="noopener noreferrer" class="kawwan-saved-title">
                                        Buka Artikel Sumber <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </div>
                                <div class="kader-detail-item is-full">
                                    <small>Ringkasan / Deskripsi</small>
                                    <strong id="daDeskripsi">-</strong>
                                </div>
                            </div>
                        </div>

                        <div class="kader-detail-section">
                            <div class="kader-detail-section-head">
                                <h3><i class="fa-solid fa-sliders"></i> Tindakan Artikel</h3>
                            </div>
                            <div class="kader-status-actions">
                                <form id="daToggleForm" method="POST" action="">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" id="daNextStatus" value="published">
                                    <button type="submit" id="daToggleBtn" class="kader-modal-btn is-primary">
                                        <i class="fa-solid fa-globe"></i>
                                        <span>Publish Artikel</span>
                                    </button>
                                </form>

                                <form id="daDeleteForm"
                                      method="POST"
                                      action=""
                                      data-confirm="Yakin ingin menghapus artikel ini dari daftar tersimpan?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kader-modal-btn is-danger-outline">
                                        <i class="fa-solid fa-trash-can"></i>
                                        <span>Hapus Artikel</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>

    </div>

</body>
</html>