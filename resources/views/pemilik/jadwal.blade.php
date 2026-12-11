<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Jadwal & Layanan Pelayanan' }} — KAWWAN Pemilik Hewan</title>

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
                        <h2>Jadwal &amp; Layanan Pelayanan</h2>
                        <p class="topbar-sub">Informasi jadwal praktik dokter hewan yang tersedia beserta daftar jenis layanan dan tarif puskeswan.</p>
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

    {{-- Bagian 1: Jadwal Pelayanan Tersedia --}}
    <section class="pemilik-card">
        <div class="pemilik-card-header">
            <div>
                <h2>Jadwal Praktik Dokter</h2>
                <p>Pilih jadwal yang masih memiliki kuota untuk mendaftarkan hewan Anda. Lihat juga daftar layanan dan tarif puskeswan di bagian bawah.</p>
            </div>
            <a href="{{ route('pemilik.pemesanan.index') }}" class="pemilik-btn pemilik-btn-primary">
                <i class="fa-solid fa-ticket"></i>
                <span>Buat Pemesanan Antrean</span>
            </a>
        </div>

        @if ($jadwal->isEmpty())
            <div class="pemilik-empty">
                <div class="pemilik-empty-icon"><i class="fa-regular fa-calendar-xmark"></i></div>
                <h3>Belum Ada Jadwal Pelayanan</h3>
                <p>Saat ini belum ada jadwal praktik dokter hewan yang dibuka untuk waktu mendatang.</p>
            </div>
        @else
            <div class="pemilik-table-wrap">
                <table class="pemilik-table jadwal-pemilik-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jam Praktik</th>
                            <th>Dokter Bertugas</th>
                            <th>Layanan Dokter</th>
                            <th>Kuota</th>
                            <th>Sisa Kuota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal as $j)
                            @php
                                $sisa = $j->kuota === null ? null : max(0, $j->kuota - $j->terpakai);
                                $tersedia = $j->status === 'tersedia' && ($sisa === null || $sisa > 0);
                            @endphp
                            <tr>
                                <td><strong>{{ $j->tanggal->translatedFormat('d M Y') }}</strong></td>
                                <td>{{ substr($j->waktu_mulai, 0, 5) }} - {{ substr($j->waktu_selesai, 0, 5) }} WIB</td>
                                <td>
                                    <strong>{{ $j->dokter?->name ?? 'Dokter Puskeswan' }}</strong>
                                    @if ($j->dokter?->spesialis)
                                        <small class="d-block text-muted">{{ $j->dokter->spesialis }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if ($j->dokter && $j->dokter->layananDokter->isNotEmpty())
                                        @php $semuaLayanan = $j->dokter->layananDokter->pluck('nama'); @endphp
                                        <span class="jadwal-layanan-text" title="{{ $semuaLayanan->join(', ') }}">{{ $semuaLayanan->join(', ') }}</span>
                                    @else
                                        <span>Pelayanan Umum</span>
                                    @endif
                                </td>
                                <td>{{ $j->kuota ?? 'Tanpa batas' }}</td>
                                <td>{{ $sisa ?? 'Tersedia' }}</td>
                                <td>
                                    @if ($tersedia)
                                        <span class="pemilik-badge is-tersedia">Tersedia</span>
                                    @else
                                        <span class="pemilik-badge is-menunggu">Penuh</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $jadwalPemilikPayload = [
                                            'tanggal' => $j->tanggal->translatedFormat('l, d F Y'),
                                            'waktu' => substr($j->waktu_mulai, 0, 5) . ' - ' . substr($j->waktu_selesai, 0, 5) . ' WIB',
                                            'dokter' => $j->dokter?->name ?? 'Dokter Puskeswan',
                                            'layanan' => ($j->dokter && $j->dokter->layananDokter->isNotEmpty())
                                                ? $j->dokter->layananDokter->pluck('nama')->join(', ')
                                                : 'Pelayanan Umum',
                                            'kuota' => $j->kuota ?? 'Tanpa batas',
                                            'sisa' => $sisa ?? 'Tersedia',
                                            'tersedia' => $tersedia,
                                            'pesan_url' => route('pemilik.pemesanan.index', ['jadwal' => $j->id]),
                                        ];
                                    @endphp
                                    <div class="booking-actions">
                                        <button type="button"
                                                class="booking-action-btn booking-action-pay"
                                                onclick="openDetailJadwalPemilikModal(this)"
                                                data-jadwal='@json($jadwalPemilikPayload)'>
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
                {{ $jadwal->links() }}
            </div>
        @endif
    </section>

    {{-- Bagian 2: Daftar Layanan Pelayanan & Tarif --}}
    <section class="pemilik-card pemilik-section-margin">
        <div class="pemilik-card-header">
            <div>
                <h2>Daftar Layanan &amp; Tarif Pelayanan</h2>
                <p>Jenis layanan pemeriksaan dan perawatan kesehatan hewan yang tersedia di puskeswan</p>
            </div>
        </div>

        @if ($layanan->isEmpty())
            <div class="pemilik-empty">
                <div class="pemilik-empty-icon"><i class="fa-solid fa-stethoscope"></i></div>
                <h3>Belum Ada Data Layanan</h3>
                <p>Daftar layanan dan tarif pelayanan belum ditambahkan oleh petugas.</p>
            </div>
        @else
            <div class="pemilik-layanan-grid">
                @foreach ($layanan as $item)
                    @php
                        $namaLower = strtolower($item->nama);
                        $svcIcon = 'fa-heart-pulse';
                        if (str_contains($namaLower, 'vaksin')) {
                            $svcIcon = 'fa-syringe';
                        } elseif (str_contains($namaLower, 'steril')) {
                            $svcIcon = 'fa-shield-cat';
                        } elseif (str_contains($namaLower, 'obat') || str_contains($namaLower, 'pengobatan')) {
                            $svcIcon = 'fa-pills';
                        } elseif (str_contains($namaLower, 'vitamin')) {
                            $svcIcon = 'fa-bottle-droplet';
                        } elseif (str_contains($namaLower, 'konsultasi')) {
                            $svcIcon = 'fa-user-doctor';
                        } elseif (str_contains($namaLower, 'umum') || str_contains($namaLower, 'pemeriksaan')) {
                            $svcIcon = 'fa-stethoscope';
                        }
                    @endphp
                    <div class="pemilik-layanan-card">
                        <div>
                            <div class="pemilik-layanan-top">
                                <div class="pemilik-layanan-icon">
                                    <i class="fa-solid {{ $svcIcon }}"></i>
                                </div>
                                @if ($item->durasi_menit)
                                    <span class="pemilik-layanan-duration">
                                        <i class="fa-regular fa-clock"></i> {{ $item->durasi_menit }} menit
                                    </span>
                                @endif
                            </div>
                            <div class="pemilik-layanan-body" style="margin-top: 12px;">
                                <h3>{{ $item->nama }}</h3>
                                <p>{{ $item->deskripsi ?: 'Pelayanan kesehatan hewan oleh dokter hewan Puskeswan.' }}</p>
                            </div>
                        </div>
                        <div class="pemilik-layanan-footer">
                            @if ($item->biaya == 0)
                                <span class="pemilik-badge is-tersedia">Gratis</span>
                            @else
                                <span class="pemilik-layanan-price">Rp {{ number_format($item->biaya, 0, ',', '.') }}</span>
                            @endif
                            <span class="pemilik-layanan-doc">
                                <i class="fa-solid fa-user-doctor"></i>
                                {{ $item->dokter->isNotEmpty() ? $item->dokter->pluck('name')->join(', ') : 'Dokter Puskeswan' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Modal Popup Detail Jadwal Praktik Pemilik --}}
    <div id="modalDetailJadwalPemilik" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailJadwalPemilikModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Jadwal Praktik</span></h2>
                    <p>Informasi jadwal praktik dokter hewan, sisa kuota, dan pendaftaran antrean.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailJadwalPemilikModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-regular fa-calendar-check"></i> Informasi Jadwal Praktik</h3>
                    <span id="jpStatusBadge" class="pemilik-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Tanggal Praktik</small>
                        <strong id="jpTanggal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Jam Praktik</small>
                        <strong id="jpWaktu">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Dokter Bertugas</small>
                        <strong id="jpDokter">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Kuota &amp; Sisa Kuota</small>
                        <strong id="jpKuota">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Layanan Dokter</small>
                        <strong id="jpLayanan">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan</h3>
                </div>
                <div class="kader-status-actions">
                    <a id="jpPesanLink" href="#" class="kader-modal-btn is-primary" hidden>
                        <i class="fa-solid fa-ticket"></i>
                        <span>Pesan Antrean pada Jadwal Ini</span>
                    </a>
                </div>
                <div id="jpFullNotice" class="kader-detail-empty" hidden>
                    Kuota antrean untuk jadwal praktik ini sudah penuh. Silakan pilih jadwal lain yang masih tersedia.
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