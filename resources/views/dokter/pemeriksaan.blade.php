<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan — KAWWAN Dokter</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body>

    <div class="dokter-shell">

        <div class="dokter-backdrop" id="dokterBackdrop"></div>

        <aside class="dokter-sidebar" id="dokterSidebar">
            <a href="{{ route('dokter.dashboard') }}" class="dokter-brand">
                <img src="{{ asset('images/logo-kawwan.png') }}" alt="Logo KAWWAN">
            </a>

            <p class="dokter-menu-label">Menu Dokter</p>

            <nav class="dokter-menu" aria-label="Navigasi dokter">
                <a href="{{ route('dokter.dashboard') }}" class="{{ request()->routeIs('dokter.dashboard') ? 'active' : '' }}">
                    Dashboard
                </a>
                <a href="{{ route('dokter.jadwal.index') }}" class="{{ request()->routeIs('dokter.jadwal.*') ? 'active' : '' }}">
                    Jadwal Praktik
                </a>
                <a href="{{ route('dokter.pemeriksaan.index') }}" class="{{ request()->routeIs('dokter.pemeriksaan.*') ? 'active' : '' }}">
                    Pemeriksaan
                </a>
                <a href="{{ route('dokter.riwayat.index') }}" class="{{ request()->routeIs('dokter.riwayat.*') ? 'active' : '' }}">
                    Riwayat Pemeriksaan
                </a>
                <a href="{{ route('dokter.profil') }}" class="{{ request()->routeIs('dokter.profil*') ? 'active' : '' }}">
                    Profil
                </a>
            </nav>

            <form action="{{ route('logout') }}" method="POST" class="dokter-logout" id="formLogout">
                @csrf
                <button type="button" class="btn btn-outline" onclick="confirmLogout('dokter hewan')">
                    Keluar
                </button>
            </form>
        </aside>

        <div class="dokter-main">
            <header class="dokter-topbar">
                <div class="dokter-topbar-left">
                    <button class="dokter-menu-toggle" id="dokterMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h2>Pemeriksaan Pasien Hewan</h2>
                        <p class="topbar-sub">Pasien yang pembayarannya sudah diverifikasi Kader dan siap diperiksa.</p>
                    </div>
                </div>

                <a href="{{ route('dokter.profil') }}" class="dokter-user" title="Buka halaman profil">
                    <div class="dokter-avatar">
                        @if (auth()->user()->foto)
                            <img src="{{ asset('storage/'.auth()->user()->foto) }}" alt="Foto {{ auth()->user()->name }}">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <span class="dokter-user-name">{{ trim((auth()->user()->gelar_depan ? auth()->user()->gelar_depan.' ' : '').auth()->user()->name.(auth()->user()->gelar_belakang ? ', '.auth()->user()->gelar_belakang : '')) }}</span>
                        <span class="dokter-user-role">Dokter Hewan</span>
                    </div>
                </a>
            </header>

            <main class="dokter-content">

                @if (session('success'))
                    <div class="dokter-alert is-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="dokter-alert is-error"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>
                @endif

                <section class="dokter-card">
                    <div class="dokter-card-head">
                        <div>
                            <h3>Antrean Pasien</h3>
                            <p class="dokter-card-sub">Pasien yang pembayarannya sudah diverifikasi Kader.</p>
                        </div>

                        <form method="GET" class="dokter-toolbar">
                            <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()">
                        </form>
                    </div>

                    @if ($antrean->isEmpty())
                        <p class="dokter-empty">Tidak ada antrean pada tanggal ini.</p>
                    @else
                        <div class="dokter-table-wrap">
                            <table class="dokter-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Jenis Hewan</th>
                                        <th>Pemilik</th>
                                        <th>Layanan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($antrean as $a)
                                        @php
                                            $p = $a->pemesanan;
                                            $hasil = $p->pemeriksaan;
                                            $pemeriksaanPayload = [
                                                'nomor' => $a->nomor_antrean,
                                                'status' => $a->status,
                                                'status_label' => \Illuminate\Support\Str::headline($a->status),
                                                'booking_status' => $p->status,
                                                'hewan' => ucfirst($p->hewan?->jenis ?? '-') . ($p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : ''),
                                                'kelamin' => ucfirst($p->hewan?->jenis_kelamin ?? '-'),
                                                'umur' => $p->hewan?->umur ?? '-',
                                                'pemilik' => $p->user?->name ?? '-',
                                                'layanan' => $p->pemesananLayanan->map(fn ($l) => $l->layanan?->nama)->filter()->join(', ') ?: '-',
                                                'mulai_url' => route('dokter.pemeriksaan.mulai', $a),
                                                'simpan_url' => route('dokter.pemeriksaan.simpan', $a),
                                                'cetak_url' => route('dokter.pemeriksaan.cetak', $a),
                                                'hasil' => $hasil ? [
                                                    'keluhan' => $hasil->keluhan,
                                                    'hasil_pemeriksaan' => $hasil->hasil_pemeriksaan,
                                                    'tindakan' => $hasil->tindakan,
                                                    'catatan' => $hasil->catatan,
                                                ] : null,
                                            ];
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $a->nomor_antrean }}</strong></td>
                                            <td>
                                                 {{ ucfirst($p->hewan?->jenis ?? '-') }}{{ $p->hewan?->ras ? ' ('.$p->hewan->ras.')' : '' }}
                                            </td>
                                            <td>{{ $p->user?->name ?? '-' }}</td>
                                            <td>{{ $p->pemesananLayanan->map(fn ($l) => $l->layanan?->nama)->filter()->join(', ') ?: '-' }}</td>
                                            <td>
                                                <span class="dokter-badge is-{{ $a->status }}">{{ \Illuminate\Support\Str::headline($a->status) }}</span>
                                            </td>
                                            <td>
                                                <div class="booking-actions">
                                                    <button type="button"
                                                            class="booking-action-btn booking-action-pay dokter-action-trigger"
                                                            onclick="openPemeriksaanDokterModal(this)"
                                                            data-pemeriksaan='@json($pemeriksaanPayload)'>
                                                        <i class="fa-solid fa-eye"></i>
                                                        <span>Detail</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

            </main>
        </div>
    </div>

    {{-- Modal Popup Pemeriksaan Pasien Dokter --}}
    <div id="modalPemeriksaanDokter" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closePemeriksaanDokterModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Pemeriksaan <span id="dpModalNomor">-</span></h2>
                    <p id="dpModalSubtitle">Identitas pasien hewan dan pencatatan hasil pemeriksaan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closePemeriksaanDokterModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-paw"></i> Identitas Pasien</h3>
                    <span id="dpStatusBadge" class="dokter-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Jenis Hewan</small>
                        <strong id="dpHewan">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Kelamin &amp; Umur</small>
                        <strong id="dpKelaminUmur">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Pemilik</small>
                        <strong id="dpPemilik">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Layanan</small>
                        <strong id="dpLayanan">-</strong>
                    </div>
                </div>
            </div>

            {{-- Menunggu Konfirmasi Kader --}}
            <div id="dpWaitingKaderBox" class="kader-detail-section" hidden>
                <div class="kader-detail-empty">
                    Menunggu Kader mengonfirmasi kehadiran pasien sebelum pemeriksaan dapat dimulai.
                </div>
            </div>

            {{-- Mulai Pemeriksaan (jika masih menunggu dan sudah dikonfirmasi Kader) --}}
            <div id="dpMulaiWrap" class="kader-detail-section" hidden>
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-play"></i> Mulai Pemeriksaan</h3>
                </div>
                <p style="margin: 0 0 10px; font-size: 12.5px; color: #81766E;">Kehadiran pasien sudah dikonfirmasi Kader. Anda dapat memulai pemeriksaan sekarang atau langsung mengisi form di bawah.</p>
                <form id="dpMulaiForm" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="kader-modal-btn is-primary">
                        <i class="fa-solid fa-stethoscope"></i> Tandai Sedang Dilayani
                    </button>
                </form>
            </div>

            {{-- Form Hasil Pemeriksaan --}}
            <form id="dpSimpanForm" method="POST" action="" class="pemilik-simple-form" hidden>
                @csrf
                <div class="pemilik-form-group">
                    <label for="dpKeluhan">Keluhan *</label>
                    <textarea id="dpKeluhan" name="keluhan" rows="2" placeholder="Masukkan keluhan yang disampaikan pemilik" required></textarea>
                </div>
                <div class="pemilik-form-group">
                    <label for="dpHasil">Hasil Pemeriksaan *</label>
                    <textarea id="dpHasil" name="hasil_pemeriksaan" rows="3" placeholder="Masukkan diagnosis / temuan pemeriksaan" required></textarea>
                </div>
                <div class="pemilik-form-group">
                    <label for="dpTindakan">Tindakan *</label>
                    <textarea id="dpTindakan" name="tindakan" rows="2" placeholder="Masukkan tindakan atau obat yang diberikan" required></textarea>
                </div>
                <div class="pemilik-form-group">
                    <label for="dpCatatan">Catatan Tambahan</label>
                    <textarea id="dpCatatan" name="catatan" rows="2" placeholder="Opsional"></textarea>
                </div>
                <div class="pemilik-form-actions pay-modal-actions">
                    <button type="submit" class="pemilik-btn pemilik-btn-primary">
                        <i class="fa-solid fa-save"></i> Simpan Hasil Pemeriksaan
                    </button>
                </div>
            </form>

            {{-- Hasil Pemeriksaan Selesai --}}
            <div id="dpSelesaiWrap" class="kader-detail-section" hidden>
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-file-medical"></i> Hasil Pemeriksaan</h3>
                    <a id="dpCetakLink" href="#" target="_blank" class="booking-action-btn booking-action-pay">
                        <i class="fa-solid fa-print"></i> Cetak Hasil
                    </a>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item is-full">
                        <small>Keluhan</small>
                        <strong id="dpViewKeluhan">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Hasil Pemeriksaan</small>
                        <strong id="dpViewHasil">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Tindakan</small>
                        <strong id="dpViewTindakan">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Catatan</small>
                        <strong id="dpViewCatatan">-</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>