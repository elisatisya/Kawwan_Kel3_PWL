<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemeriksaan — KAWWAN Pemilik Hewan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body class="pemilik-body">

    <div class="pemilik-shell">
        @include('pemilik.partials.navbar')

        <div class="pemilik-main-wrap">
            <header class="pemilik-topbar">
                <div class="pemilik-topbar-left">
                    <button class="pemilik-menu-toggle" id="pemilikMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h2>Riwayat Pemeriksaan Hewan</h2>
                        <p class="topbar-sub">Catatan rekam medis, hasil diagnosa, tindakan, dan saran dokter untuk hewan peliharaan Anda.</p>
                    </div>
                </div>

                <a href="{{ route('pemilik.profil') }}" class="pemilik-user-profile" title="Lihat Profil">
                    <div class="pemilik-avatar">
                        @if (auth()->user()->foto)
                            <img src="{{ asset('storage/'.auth()->user()->foto) }}" alt="Foto {{ auth()->user()->name }}">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <span class="pemilik-user-name">{{ auth()->user()->name }}</span>
                        <span class="pemilik-user-role">Pemilik Hewan</span>
                    </div>
                </a>
            </header>

            <main class="pemilik-main">
<div class="pemilik-container">

    <section class="pemilik-card">
        <div class="pemilik-card-header">
            <div>
                <h2>Daftar Rekam Medis</h2>
                <p>Total {{ $riwayat->total() }} riwayat pemeriksaan ditemukan.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('pemilik.riwayat.index') }}" class="booking-toolbar booking-toolbar-single" style="margin-bottom: 18px;">
            <div class="booking-filter-row booking-filter-row-single">
                <div class="booking-search booking-search-inline">
                    <label for="filterRiwayatCari">Cari keluhan / diagnosa / dokter</label>
                    <input type="text"
                           id="filterRiwayatCari"
                           name="q"
                           value="{{ $q }}"
                           placeholder="Cari keluhan, hasil pemeriksaan, tindakan, atau dokter...">
                </div>

                <div class="booking-filter-item booking-date-inline">
                    <label for="filterRiwayatHewan">Filter hewan</label>
                    <select id="filterRiwayatHewan" name="hewan_id" onchange="this.form.submit()">
                        <option value="">Semua hewan saya</option>
                        @foreach ($daftarHewan as $h)
                            <option value="{{ $h->id }}" @selected((string) $hewanId === (string) $h->id)>
                                {{ ucfirst($h->jenis) }}{{ $h->ras ? ' (' . $h->ras . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="booking-buttons">
                    <button type="submit" class="booking-btn booking-btn-primary">
                        <i class="fa-solid fa-filter"></i>
                        Filter
                    </button>
                    <a href="{{ route('pemilik.riwayat.index') }}"
                       class="booking-btn booking-btn-reset-icon"
                       title="Reset Filter"
                       aria-label="Reset Filter">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                </div>
            </div>
        </form>

        @if ($riwayat->isEmpty())
            <div class="pemilik-empty">
                <div class="pemilik-empty-icon"><i class="fa-solid fa-file-medical"></i></div>
                <h3>Belum Ada Riwayat Pemeriksaan</h3>
                <p>Catatan rekam medis setelah hewan Anda selesai diperiksa oleh dokter hewan akan tampil di sini.</p>
                <a href="{{ route('pemilik.pemesanan.index') }}" class="pemilik-btn pemilik-btn-outline">
                    <i class="fa-solid fa-ticket"></i>
                    <span>Lihat Pemesanan Antrean</span>
                </a>
            </div>
        @else
            <div class="pemilik-table-wrap">
                <table class="pemilik-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Hewan</th>
                            <th>Dokter</th>
                            <th>Keluhan</th>
                            <th>Hasil Pemeriksaan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat as $item)
                            @php
                                $p = $item->pemesanan;
                                $hewan = $p?->hewan;
                                $jadwal = $p?->jadwalPelayanan;
                                $antrean = $p?->antrean->first();
                                $dokterObj = $antrean?->dokter ?? $jadwal?->dokter;
                                $namaDokter = $dokterObj
                                    ? trim(($dokterObj->gelar_depan ? $dokterObj->gelar_depan . ' ' : '') . $dokterObj->name . ($dokterObj->gelar_belakang ? ', ' . $dokterObj->gelar_belakang : ''))
                                    : 'Dokter Puskeswan';
                                $tanggalLabel = $jadwal?->tanggal
                                    ? $jadwal->tanggal->format('d M Y')
                                    : $item->created_at->format('d M Y');
                                $waktuLabel = $jadwal
                                    ? substr($jadwal->waktu_mulai, 0, 5) . ' - ' . substr($jadwal->waktu_selesai, 0, 5) . ' WIB'
                                    : $item->created_at->format('H:i') . ' WIB';
                                $layananLabel = $p && $p->pemesananLayanan->isNotEmpty()
                                    ? $p->pemesananLayanan->map(fn ($pl) => $pl->layanan?->nama)->filter()->join(', ')
                                    : 'Pelayanan Umum';
                                $riwayatPayload = [
                                    'tanggal' => $tanggalLabel . ' · ' . $waktuLabel,
                                    'antrean' => $antrean?->nomor_antrean ?: '-',
                                    'hewan' => ucfirst($hewan?->jenis ?? '-') . ($hewan?->ras ? ' (' . $hewan->ras . ')' : ''),
                                    'dokter' => $namaDokter,
                                    'layanan' => $layananLabel,
                                    'keluhan' => $item->keluhan ?: '-',
                                    'hasil' => $item->hasil_pemeriksaan ?: '-',
                                    'tindakan' => $item->tindakan ?: '-',
                                    'catatan' => $item->catatan ?: '-',
                                    'cetak_url' => route('pemilik.riwayat.cetak', $item),
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $tanggalLabel }}</strong>
                                    <div class="pemilik-text-muted">{{ $waktuLabel }}</div>
                                </td>
                                <td>
                                    <strong>{{ ucfirst($hewan?->jenis ?? '-') }}</strong>
                                    @if ($hewan?->ras)
                                        <div class="pemilik-text-muted">{{ $hewan->ras }}</div>
                                    @endif
                                </td>
                                <td>{{ $namaDokter }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($item->keluhan ?: '-', 45) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($item->hasil_pemeriksaan ?: '-', 45) }}</td>
                                <td>
                                    <div class="booking-actions">
                                        <button type="button"
                                                class="booking-action-btn booking-action-pay"
                                                onclick="openDetailRiwayatPemilikModal(this)"
                                                data-riwayat='@json($riwayatPayload)'>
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

            <div class="kader-pagination-wrap">
                {{ $riwayat->links() }}
            </div>
        @endif
    </section>

    {{-- Modal Detail Rekam Medis Pemilik --}}
    <div id="modalDetailRiwayatPemilik" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailRiwayatPemilikModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Rekam Medis</span></h2>
                    <p>Hasil pemeriksaan dokter hewan dan catatan tindakan medis.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailRiwayatPemilikModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-paw"></i> Informasi Pemeriksaan</h3>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Hewan Peliharaan</small>
                        <strong id="rpHewan">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Nomor Antrean</small>
                        <strong id="rpAntrean">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Tanggal &amp; Jam</small>
                        <strong id="rpTanggal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Dokter Pemeriksa</small>
                        <strong id="rpDokter">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Layanan</small>
                        <strong id="rpLayanan">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-stethoscope"></i> Hasil &amp; Tindakan Dokter</h3>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item is-full">
                        <small>Keluhan</small>
                        <strong id="rpKeluhan">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Hasil Pemeriksaan</small>
                        <strong id="rpHasil">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Tindakan</small>
                        <strong id="rpTindakan">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Catatan Dokter</small>
                        <strong id="rpCatatan">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-status-actions">
                    <a id="rpCetakBtn" href="#" target="_blank" rel="noopener noreferrer" class="kader-modal-btn is-primary">
                        <i class="fa-solid fa-print"></i> Cetak Hasil Pemeriksaan
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
            </main>
        </div>
    </div>

</body>
</html>
