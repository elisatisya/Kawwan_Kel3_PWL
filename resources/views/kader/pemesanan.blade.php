<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ isset($pemilik) ? 'Daftarkan Booking' : 'Booking & Pembayaran' }} — KAWWAN Kader</title>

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
            <a href="{{ route('kader.dashboard') }}" class="dokter-brand">
                <img src="{{ asset('images/logo-kawwan.png') }}" alt="Logo KAWWAN">
            </a>

            <p class="dokter-menu-label">Menu Kader Puskesmas</p>

            <nav class="dokter-menu" aria-label="Navigasi kader">
                <a href="{{ route('kader.dashboard') }}" class="{{ request()->routeIs('kader.dashboard') ? 'active' : '' }}">
                    Dashboard
                </a>
                <a href="{{ route('kader.jadwal.index') }}" class="{{ request()->routeIs('kader.jadwal.*') ? 'active' : '' }}">
                    Jadwal Pelayanan
                </a>
                <a href="{{ route('kader.pemesanan.index') }}" class="{{ request()->routeIs('kader.pemesanan.*') || request()->routeIs('kader.pembayaran.*') ? 'active' : '' }}">
                    Booking &amp; Pembayaran
                </a>
                <a href="{{ route('kader.layanan.index') }}" class="{{ request()->routeIs('kader.layanan.*') ? 'active' : '' }}">
                    Layanan &amp; Harga
                </a>
                <a href="{{ route('kader.antrean.index') }}" class="{{ request()->routeIs('kader.antrean.*') ? 'active' : '' }}">
                    Antrean
                </a>
                <a href="{{ route('kader.artikel.index') }}" class="{{ request()->routeIs('kader.artikel.*') ? 'active' : '' }}">
                    Artikel
                </a>
                <a href="{{ route('kader.profil') }}" class="{{ request()->routeIs('kader.profil*') ? 'active' : '' }}">
                    Profil
                </a>
            </nav>

            <form action="{{ route('logout') }}" method="POST" class="dokter-logout" id="formLogout">
                @csrf
                <button type="button" class="btn btn-outline" onclick="confirmLogout('kader puskesmas')">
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
                        <h2>{{ isset($pemilik) ? 'Daftarkan Booking' : 'Pemesanan Pelayanan Hewan' }}</h2>
                        <p class="topbar-sub">Pantau booking yang masuk, konfirmasi kehadiran hewan, dan periksa status pembayarannya.</p>
                    </div>
                </div>

                <a href="{{ route('kader.profil') }}" class="dokter-user" title="Buka halaman profil">
                    <div class="dokter-avatar">
                        @if (auth()->user()->foto)
                            <img src="{{ asset('storage/'.auth()->user()->foto) }}" alt="Foto {{ auth()->user()->name }}">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </div>

                    <div>
                        <span class="dokter-user-name">{{ auth()->user()->name }}</span>
                        <span class="dokter-user-role">Kader Puskesmas</span>
                    </div>
                </a>
            </header>

            <main class="dokter-content">
@isset($pemilik)
    <div class="dokter-head">
        <h1>Daftarkan <span>Booking</span></h1>
        <p>Pilih pemilik, hewan, dan jadwal pelayanan. Kuota dicek otomatis saat disimpan.</p>
    </div>

    <section class="dokter-card">
        <form method="POST" action="{{ route('kader.pemesanan.store') }}" class="kader-form">
            @csrf

            <div>
                <label class="form-label" for="kaderPemilik">Pemilik hewan</label>
                <select id="kaderPemilik" name="user_id" class="form-control" data-hewan='@json($hewanPerPemilik)' required>
                    <option value="">Pilih pemilik</option>
                    @foreach ($pemilik as $u)
                        <option value="{{ $u->id }}" @selected(old('user_id') == $u->id)>
                            {{ $u->name }}{{ $u->nomor_telepon ? ' — '.$u->nomor_telepon : '' }}
                        </option>
                    @endforeach
                </select>
                @error('user_id')<p class="kader-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label" for="kaderHewan">Hewan</label>
                <select id="kaderHewan" name="hewan_id" class="form-control" data-selected="{{ old('hewan_id') }}" required disabled>
                    <option value="">Pilih pemilik dulu</option>
                </select>
                @error('hewan_id')<p class="kader-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label" for="kaderJadwal">Jadwal pelayanan</label>
                <select id="kaderJadwal" name="jadwal_pelayanan_id" class="form-control" required>
                    <option value="">Pilih jadwal</option>
                    @foreach ($jadwal as $j)
                        @php $sisa = $j->kuota === null ? 'tanpa batas' : ($j->kuota - $j->terpakai); @endphp
                        <option value="{{ $j->id }}" @selected((old('jadwal_pelayanan_id') ?? $jadwalDipilih) == $j->id)>
                            {{ $j->tanggal->format('d M Y') }} · {{ substr($j->waktu_mulai, 0, 5) }}-{{ substr($j->waktu_selesai, 0, 5) }} WIB · sisa kuota {{ $sisa }}
                        </option>
                    @endforeach
                </select>
                @error('jadwal_pelayanan_id')<p class="kader-error">{{ $message }}</p>@enderror
                @if ($jadwal->isEmpty())
                    <p class="kader-error">Belum ada jadwal yang tersedia. Jadwal dibuat oleh admin.</p>
                @endif
            </div>

            <div class="kader-aksi">
                <button type="submit" class="btn btn-primary">Simpan &amp; lanjut ke pembayaran</button>
                <a href="{{ route('kader.pemesanan.index') }}" class="booking-btn booking-btn-reset-icon" title="Batal" aria-label="Batal"><i class="fa-solid fa-xmark"></i></a>
            </div>
        </form>
    </section>
@else
    <div class="booking-page"
         data-auto-open-detail="{{ session('open_detail_pemesanan') }}"
         data-auto-open-refund="{{ session('open_refund_form') ? '1' : '0' }}">

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="booking-alert booking-alert-success">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="booking-alert booking-alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <section class="booking-panel">

            {{-- PENCARIAN DAN FILTER (SATU BARIS) --}}
            <form method="GET"
                  action="{{ route('kader.pemesanan.index') }}"
                  class="booking-toolbar booking-toolbar-single">

                <div class="booking-filter-row booking-filter-row-single">
                    <div class="booking-search booking-search-inline">
                        <label for="filterCari">Cari nama pemilik</label>
                        <input
                            type="text"
                            id="filterCari"
                            name="cari"
                            value="{{ $cari ?? '' }}"
                            placeholder="Cari berdasarkan nama pemilik..."
                        >
                    </div>

                    <div class="booking-filter-item booking-date-inline">
                        <label for="filterJenisHewan">Jenis hewan</label>
                        <select id="filterJenisHewan" name="jenis_hewan" onchange="this.form.submit()">
                            <option value="">Semua jenis hewan</option>
                            @foreach ($daftarJenisHewan ?? [] as $jh)
                                <option value="{{ strtolower($jh) }}" @selected(strtolower($jenisHewan ?? '') === strtolower($jh))>
                                    {{ $jh }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="booking-buttons">
                        <button type="submit"
                                class="booking-btn booking-btn-primary">
                            <i class="fa-solid fa-filter"></i>
                            Filter
                        </button>

                        <a href="{{ route('kader.pemesanan.index') }}"
                           class="booking-btn booking-btn-reset-icon"
                           title="Reset Filter"
                           aria-label="Reset Filter">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </div>
                </div>
            </form>

            {{-- JUDUL DAFTAR --}}
            <div class="booking-section-title">
                <h2>Daftar Booking</h2>

                <div class="booking-section-meta">
                    <span class="booking-count">
                        {{ $pemesanan->total() }} pemesanan ditemukan
                    </span>
                </div>
            </div>

            @if ($pemesanan->isEmpty())

                <div class="booking-empty">
                    <i class="fa-solid fa-calendar-xmark"></i>
                    <p>Belum ada pemesanan yang sesuai.</p>
                    <small>Coba ubah kata kunci atau filter pencarian.</small>
                </div>

            @else

                <div class="booking-table-wrap">
                    <table class="booking-table">

                        <thead>
                            <tr>
                                <th>Jadwal Pelayanan</th>
                                <th>Pemilik</th>
                                <th>Jenis Hewan</th>
                                <th>Status Booking</th>
                                <th>Pembayaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($pemesanan as $p)

                                @php
                                    $bayar = $pembayaran->get($p->id);
                                    $totalBiaya = $p->pemesananLayanan->sum('biaya');
                                    $isGratis = $totalBiaya <= 0;

                                    $statusTampilan = $p->status === 'dikonfirmasi'
                                        ? 'Hadir'
                                        : ($labelStatus[$p->status] ?? ucfirst($p->status));

                                    $metodeLabel = $bayar ? match ($bayar->metode) {
                                        'qris'             => 'QRIS',
                                        'gopay'            => 'GoPay',
                                        'ovo'              => 'OVO',
                                        'dana'             => 'DANA',
                                        'transfer_bca'     => 'Transfer BCA',
                                        'transfer_bri'     => 'Transfer BRI',
                                        'transfer_mandiri' => 'Transfer Mandiri',
                                        'transfer_bni'     => 'Transfer BNI',
                                        default            => strtoupper($bayar->metode),
                                    } : '-';

                                    $layananItems = $p->pemesananLayanan->isNotEmpty()
                                        ? $p->pemesananLayanan->map(fn ($pl) => ($pl->layanan?->nama ?? '-') . ($pl->dokter ? ' (' . $pl->dokter->name . ')' : ''))->values()->all()
                                        : ['Pelayanan Umum'];

                                    $antreanNumbers = $p->antrean->isNotEmpty()
                                        ? $p->antrean->map(fn ($a) => $a->nomor_antrean . ($a->dokter ? ' — ' . $a->dokter->name : ''))->values()->all()
                                        : [];

                                    $detailPayload = [
                                        'id' => $p->id,
                                        'pemilik' => $p->user?->name ?? '-',
                                        'telepon' => $p->user?->nomor_telepon ?? '-',
                                        'hewan' => ucfirst($p->hewan?->jenis ?? '-') . ($p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : ''),
                                        'tanggal' => $p->jadwalPelayanan?->tanggal?->format('d M Y') ?? '-',
                                        'waktu' => $p->jadwalPelayanan
                                            ? substr($p->jadwalPelayanan->waktu_mulai, 0, 5) . ' - ' . substr($p->jadwalPelayanan->waktu_selesai, 0, 5) . ' WIB'
                                            : '-',
                                        'dokter_jadwal' => $p->jadwalPelayanan?->dokter?->name ?? '-',
                                        'layanan' => $layananItems,
                                        'antrean' => $antreanNumbers,
                                        'status' => $p->status,
                                        'status_label' => $statusTampilan,
                                        'status_url' => route('kader.pemesanan.status', $p),
                                        'transisi' => $transisi[$p->status] ?? [],
                                        'is_gratis' => $isGratis,
                                        'pembayaran' => $bayar ? [
                                            'status' => $bayar->status,
                                            'jumlah' => 'Rp ' . number_format($bayar->jumlah, 0, ',', '.'),
                                            'jumlah_angka' => $bayar->jumlah,
                                            'metode' => $metodeLabel,
                                            'dibayar_at' => $bayar->dibayar_at
                                                ? $bayar->dibayar_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB'
                                                : '-',
                                            'bukti_url' => $bayar->bukti_pembayaran
                                                ? asset('storage/' . $bayar->bukti_pembayaran)
                                                : null,
                                            'catatan' => $bayar->catatan,
                                            'verifikasi_url' => route('kader.pembayaran.verifikasi', $p),
                                            'tolak_url' => route('kader.pembayaran.tolak', $p),
                                            'bisa_refund' => $bayar->status !== 'dikembalikan'
                                                && ($p->status === 'dibatalkan' || $bayar->status === 'ditolak'),
                                            'refund_url' => route('kader.pembayaran.refund', $p),
                                            'refund_cetak_url' => route('kader.pembayaran.refund.cetak', $p),
                                            'refund' => $bayar->status === 'dikembalikan' ? [
                                                'jumlah' => 'Rp ' . number_format($bayar->refund_jumlah, 0, ',', '.'),
                                                'metode' => \App\Models\Pembayaran::METODE_REFUND[$bayar->refund_metode] ?? ($bayar->refund_metode ?? '-'),
                                                'nomor_rekening' => $bayar->refund_nomor_rekening ?: '-',
                                                'atas_nama' => $bayar->refund_atas_nama ?: '-',
                                                'tanggal' => $bayar->refund_tanggal?->format('d M Y') ?? '-',
                                                'catatan' => $bayar->refund_catatan ?: '-',
                                                'bukti_url' => $bayar->refund_bukti ? asset('storage/' . $bayar->refund_bukti) : null,
                                            ] : null,
                                            'tujuan_refund' => $bayar->refund_nomor_rekening ? [
                                                'metode_kode' => $bayar->refund_tujuan_metode,
                                                'metode_label' => \App\Models\Pembayaran::METODE_REFUND[$bayar->refund_tujuan_metode] ?? ($bayar->refund_tujuan_metode ?? '-'),
                                                'nomor_rekening' => $bayar->refund_nomor_rekening,
                                                'atas_nama' => $bayar->refund_atas_nama ?: '-',
                                                'catatan' => $bayar->refund_catatan,
                                            ] : null,
                                            'default_atas_nama' => $p->user?->name ?? '',
                                        ] : null,
                                    ];
                                @endphp

                                <tr>

                                    {{-- JADWAL --}}
                                    <td>
                                        @if ($p->jadwalPelayanan)
                                            <div class="booking-main-text">
                                                {{ $p->jadwalPelayanan->tanggal->format('d M Y') }}
                                            </div>

                                            <div class="booking-sub-text">
                                                <i class="fa-regular fa-clock"></i>
                                                {{ substr($p->jadwalPelayanan->waktu_mulai, 0, 5) }}
                                                -
                                                {{ substr($p->jadwalPelayanan->waktu_selesai, 0, 5) }}
                                                WIB
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>

                                    {{-- PEMILIK --}}
                                    <td>
                                        <div class="booking-main-text">
                                            {{ $p->user?->name ?? '-' }}
                                        </div>
                                        <div class="booking-sub-text">
                                            Pemilik hewan
                                        </div>
                                    </td>

                                    {{-- HEWAN --}}
                                    <td>
                                        <div class="booking-animal">
                                            <div class="booking-animal-icon">
                                                <i class="fa-solid fa-paw"></i>
                                            </div>

                                            <div class="booking-main-text">
                                                {{ ucfirst($p->hewan?->jenis ?? '-') }}{{ $p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : '' }}
                                            </div>
                                        </div>
                                    </td>

                                    {{-- STATUS BOOKING --}}
                                    <td>
                                        <span class="booking-status booking-status-{{ $p->status }}">
                                            {{ $statusTampilan }}
                                        </span>
                                    </td>

                                    {{-- PEMBAYARAN --}}
                                    <td>
                                        <div class="booking-payment">
                                            @if ($bayar)
                                                @if ($bayar->status === 'menunggu_verifikasi')
                                                    <span class="booking-payment-label booking-unpaid">
                                                        Menunggu Verifikasi
                                                    </span>
                                                @elseif ($bayar->status === 'lunas')
                                                    <span class="booking-payment-label booking-paid">
                                                        <i class="fa-solid fa-check-circle"></i>
                                                        Lunas
                                                    </span>
                                                @elseif ($bayar->status === 'dikembalikan')
                                                    <span class="booking-payment-label booking-paid">
                                                        <i class="fa-solid fa-rotate-left"></i>
                                                        Dikembalikan
                                                    </span>
                                                @elseif ($bayar->status === 'ditolak')
                                                    <span class="booking-payment-label booking-unpaid">
                                                        Ditolak
                                                    </span>
                                                @endif

                                                <span class="booking-sub-text">
                                                    Rp {{ number_format($bayar->jumlah, 0, ',', '.') }}
                                                    · {{ $metodeLabel }}
                                                </span>
                                            @else
                                                @if ($isGratis)
                                                    <span class="booking-payment-label booking-paid">
                                                        <i class="fa-solid fa-check-circle"></i>
                                                        Gratis
                                                    </span>
                                                    <span class="booking-sub-text">Tanpa pembayaran</span>
                                                @else
                                                    <span class="booking-payment-label booking-unpaid">
                                                        Belum Dibayar
                                                    </span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>

                                    {{-- AKSI --}}
                                    <td>
                                        <div class="booking-actions">
                                            <button type="button"
                                                    class="booking-action-btn booking-action-pay"
                                                    data-pemesanan-id="{{ $p->id }}"
                                                    onclick="openKaderDetailModal(this)"
                                                    data-detail='@json($detailPayload)'>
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

                {{-- PAGINATION --}}
                <div class="kader-pagination-wrap">
                    {{ $pemesanan->links() }}
                </div>

            @endif

        </section>
    </div>

    {{-- MODAL DETAIL PEMESANAN, PEMBAYARAN & AKSI KADER --}}
    <div id="kaderDetailModal" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeKaderDetailModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Pemesanan</span></h2>
                    <p>Informasi booking, verifikasi pembayaran, dan tindakan pesanan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeKaderDetailModal()" aria-label="Tutup">&times;</button>
            </div>

            @if ($errors->any() && session('open_detail_pemesanan'))
                <div class="booking-alert booking-alert-error" style="margin-bottom: 12px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- RINGKASAN PEMESANAN --}}
            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-regular fa-calendar-check"></i> Informasi Pemesanan</h3>
                    <span id="kdStatusBadge" class="booking-status">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Pemilik Hewan</small>
                        <strong id="kdPemilik">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Jenis Hewan</small>
                        <strong id="kdHewan">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Jadwal Pelayanan</small>
                        <strong id="kdJadwal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Nomor Antrean</small>
                        <strong id="kdAntrean">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Layanan &amp; Dokter</small>
                        <strong id="kdLayanan">-</strong>
                    </div>
                </div>
            </div>

            {{-- INFORMASI & VERIFIKASI PEMBAYARAN --}}
            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-wallet"></i> Pembayaran</h3>
                    <span id="kdPayBadge" class="booking-payment-label booking-unpaid">Belum Dibayar</span>
                </div>

                <div id="kdPayEmpty" class="kader-detail-empty" hidden>
                    Pemilik hewan belum mengirimkan pembayaran untuk booking ini.
                </div>

                <div id="kdPayContent" hidden>
                    <div class="kader-detail-grid">
                        <div class="kader-detail-item">
                            <small>Nominal</small>
                            <strong id="kdPayJumlah">-</strong>
                        </div>
                        <div class="kader-detail-item">
                            <small>Metode</small>
                            <strong id="kdPayMetode">-</strong>
                        </div>
                        <div class="kader-detail-item is-full">
                            <small>Waktu Verifikasi</small>
                            <strong id="kdPayWaktu">-</strong>
                        </div>
                    </div>

                    <div id="kdProofWrap" class="kader-proof-wrap" hidden>
                        <a id="kdProofLink" href="#" target="_blank" rel="noopener noreferrer">
                            <img id="kdProofImg" src="" alt="Bukti pembayaran" class="kader-proof-thumb">
                        </a>
                        <small>Klik gambar untuk melihat ukuran penuh.</small>
                    </div>

                    <div id="kdPayRejectNote" class="kader-reject-note" hidden></div>

                    {{-- Aksi Verifikasi / Tolak Pembayaran (jika menunggu_verifikasi) --}}
                    <div id="kdPayActionsWrap" class="kader-pay-actions" hidden>
                        <form id="kdVerifyForm" method="POST" action="" data-confirm="Apakah bukti pembayaran ini valid dan ingin diverifikasi?">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="kader-modal-btn is-success">
                                <i class="fa-solid fa-check"></i> Verifikasi Pembayaran
                            </button>
                        </form>

                        <button type="button" class="kader-modal-btn is-danger-outline" id="kdToggleRejectBtn" onclick="toggleKaderRejectForm()">
                            <i class="fa-solid fa-xmark"></i> Tolak Pembayaran
                        </button>
                    </div>

                    <form id="kdRejectForm" method="POST" action="" class="kader-reject-box" data-confirm="Yakin ingin menolak bukti pembayaran ini?" hidden>
                        @csrf
                        @method('PATCH')
                        <label for="kdRejectCatatan">Alasan Penolakan *</label>
                        <textarea id="kdRejectCatatan" name="catatan" rows="2" maxlength="500" placeholder="Tuliskan alasan jika bukti pembayaran tidak valid..." required></textarea>
                        <div class="kader-reject-submit">
                            <button type="submit" class="kader-modal-btn is-danger">Kirim Penolakan</button>
                        </div>
                    </form>

                    {{-- Informasi Refund (jika status dikembalikan) --}}
                    <div id="kdRefundInfo" class="kader-reject-box kader-refund-box" hidden>
                        <div class="kader-detail-section-head">
                            <h3><i class="fa-solid fa-rotate-left"></i> Pengembalian Dana</h3>
                            <a id="kdRefundCetak" href="#" target="_blank" rel="noopener noreferrer" class="kader-modal-btn is-neutral">
                                <i class="fa-solid fa-print"></i> Cetak Bukti
                            </a>
                        </div>
                        <div class="kader-detail-grid">
                            <div class="kader-detail-item">
                                <small>Jumlah Dikembalikan</small>
                                <strong id="kdRefundJumlah">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Metode Refund</small>
                                <strong id="kdRefundMetode">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>No. Rekening / E-Wallet Tujuan</small>
                                <strong id="kdRefundNomor">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Atas Nama</small>
                                <strong id="kdRefundAtasNama">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Tanggal Refund</small>
                                <strong id="kdRefundTanggal">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Catatan</small>
                                <strong id="kdRefundCatatan">-</strong>
                            </div>
                        </div>
                        <div id="kdRefundProofWrap" class="kader-proof-wrap" hidden>
                            <a id="kdRefundProofLink" href="#" target="_blank" rel="noopener noreferrer">
                                <img id="kdRefundProofImg" src="" alt="Bukti transfer refund" class="kader-proof-thumb">
                            </a>
                            <small>Bukti transfer refund. Klik gambar untuk melihat ukuran penuh.</small>
                        </div>
                    </div>

                    {{-- Rekening Tujuan Refund yang Diajukan Pemilik (jika ada) --}}
                    <div id="kdRefundReqInfo" class="kader-reject-box kader-refund-box" hidden>
                        <div class="kader-detail-section-head" style="margin-bottom:4px;">
                            <h3><i class="fa-solid fa-building-columns"></i> Rekening / E-Wallet Tujuan dari Pemilik</h3>
                        </div>
                        <div class="kader-detail-grid">
                            <div class="kader-detail-item">
                                <small>Metode Tujuan</small>
                                <strong id="kdRefundReqMetode">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>No. Rekening / E-Wallet</small>
                                <strong id="kdRefundReqNomor">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Atas Nama</small>
                                <strong id="kdRefundReqAtasNama">-</strong>
                            </div>
                            <div class="kader-detail-item">
                                <small>Catatan Pemilik</small>
                                <strong id="kdRefundReqCatatan">-</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Buka Form Refund (jika dibatalkan atau pembayaran ditolak) --}}
                    <div id="kdRefundActionsWrap" class="kader-pay-actions" hidden>
                        <button type="button" class="kader-modal-btn is-warning" onclick="toggleKaderRefundForm()">
                            <i class="fa-solid fa-rotate-left"></i> Proses Pengembalian Dana (Refund)
                        </button>
                    </div>

                    {{-- Form Pencatatan Refund --}}
                    <form id="kdRefundForm" method="POST" action="" enctype="multipart/form-data" class="kader-reject-box kader-refund-box" data-confirm="Yakin ingin mencatat pengembalian dana untuk pemesanan ini?" hidden>
                        @csrf
                        @method('PATCH')
                        <div class="kader-detail-grid">
                            <div>
                                <label for="kdRefundJumlahInput">Jumlah Refund (Rp) *</label>
                                <input type="number" id="kdRefundJumlahInput" name="refund_jumlah" min="0" step="1" required>
                            </div>
                            <div>
                                <label for="kdRefundMetodeInput">Metode Refund *</label>
                                <select id="kdRefundMetodeInput" name="refund_metode" required>
                                    <option value="">-- Pilih Metode --</option>
                                    @foreach (\App\Models\Pembayaran::METODE_REFUND as $kode => $label)
                                        <option value="{{ $kode }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="kdRefundNomorInput">No. Rekening / E-Wallet Tujuan *</label>
                                <input type="text" id="kdRefundNomorInput" name="refund_nomor_rekening" maxlength="50" placeholder="Nomor rekening / HP pemilik" required>
                            </div>
                            <div>
                                <label for="kdRefundAtasNamaInput">Atas Nama Penerima *</label>
                                <input type="text" id="kdRefundAtasNamaInput" name="refund_atas_nama" maxlength="100" placeholder="Nama pemilik rekening" required>
                            </div>
                        </div>
                        <div>
                            <label for="kdRefundTanggalInput">Tanggal Refund *</label>
                            <input type="date" id="kdRefundTanggalInput" name="refund_tanggal" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div>
                            <label for="kdRefundBuktiInput">Bukti Transfer Refund *</label>
                            <label for="kdRefundBuktiInput" class="pay-upload-dropzone" id="kdRefundDropzone">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                <span id="kdRefundFileName">Klik untuk memilih gambar bukti (JPG, PNG, WEBP)</span>
                                <input type="file"
                                       id="kdRefundBuktiInput"
                                       name="refund_bukti"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       class="pay-file-input"
                                       required>
                            </label>
                            <img id="kdRefundBuktiPreview" class="pay-proof-preview" alt="Preview bukti transfer refund" hidden>
                        </div>
                        <div>
                            <label for="kdRefundCatatanInput">Catatan Refund (Opsional)</label>
                            <textarea id="kdRefundCatatanInput" name="refund_catatan" rows="2" maxlength="500" placeholder="Keterangan pengembalian dana..."></textarea>
                        </div>
                        <div class="kader-reject-submit">
                            <button type="button" class="kader-modal-btn is-neutral" onclick="toggleKaderRefundForm()">Batal</button>
                            <button type="submit" class="kader-modal-btn is-primary">Simpan Refund &amp; Cetak Bukti</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- TINDAKAN STATUS BOOKING --}}
            <div id="kdStatusActionsSection" class="kader-detail-section" hidden>
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan Pemesanan</h3>
                </div>
                <div id="kdStatusActions" class="kader-status-actions" data-csrf="{{ csrf_token() }}"></div>
            </div>
        </div>
    </div>
@endisset
            </main>
        </div>

    </div>

</body>
</html>
