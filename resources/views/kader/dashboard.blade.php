<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Dashboard Kader' }} — KAWWAN Kader</title>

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
                'title' => 'Dashboard Kader Puskesmas',
                'subtitle' => 'Selamat datang di panel pengelolaan pelayanan kesehatan hewan KAWWAN.',
            ])

            <main class="dokter-content">
{{-- HERO --}}
<section class="pemilik-hero-banner">
    <div class="pemilik-welcome-text">
        <span class="pemilik-welcome-tag"><i class="fa-solid fa-notes-medical"></i> Panel Kader Puskesmas</span>
        <h1>Halo, {{ auth()->user()->name }}</h1>
        <p>Kelola jadwal pelayanan, booking dan pembayaran, layanan, serta antrean pasien hewan secara terpadu dalam satu panel.</p>
    </div>
    <div class="pemilik-hero-visual">
        <img src="{{ asset('images/klinik-hewan.png') }}" alt="Ilustrasi Klinik Hewan KAWWAN">
    </div>
</section>

{{-- STATISTIK DASHBOARD --}}
<div class="kader-dashboard-stats">

    <div class="dokter-card kader-stat-card">
        <div class="kader-stat-top">
            <h3>Booking Hari Ini</h3>
            <span class="kader-stat-icon"><i class="fa-regular fa-calendar-check"></i></span>
        </div>
        <div class="kader-stat-value">{{ $stat['booking_hari_ini'] }}</div>
        <p>Jadwal hari ini</p>
    </div>

    <div class="dokter-card kader-stat-card">
        <div class="kader-stat-top">
            <h3>Booking Aktif</h3>
            <span class="kader-stat-icon"><i class="fa-solid fa-ticket"></i></span>
        </div>
        <div class="kader-stat-value">{{ $stat['total_aktif'] }}</div>
        <p>Total booking berjalan</p>
    </div>

    <div class="dokter-card kader-stat-card">
        <div class="kader-stat-top">
            <h3>Menunggu</h3>
            <span class="kader-stat-icon"><i class="fa-regular fa-clock"></i></span>
        </div>
        <div class="kader-stat-value">{{ $stat['menunggu_kedatangan'] }}</div>
        <p>Menunggu konfirmasi</p>
    </div>

    <div class="dokter-card kader-stat-card">
        <div class="kader-stat-top">
            <h3>Belum Dibayar</h3>
            <span class="kader-stat-icon"><i class="fa-solid fa-wallet"></i></span>
        </div>
        <div class="kader-stat-value">{{ $stat['belum_dibayar'] }}</div>
        <p>Belum ada pembayaran</p>
    </div>

    <div class="dokter-card kader-stat-card">
        <div class="kader-stat-top">
            <h3>Artikel Tayang</h3>
            <span class="kader-stat-icon"><i class="fa-solid fa-newspaper"></i></span>
        </div>
        <div class="kader-stat-value">{{ $stat['artikel_diajukan'] }}</div>
        <p>Artikel aktif/diajukan</p>
    </div>

</div>

{{-- JADWAL PELAYANAN HARI INI --}}
<section class="dokter-card">

    <h2>Jadwal Pelayanan Hari Ini</h2>
    <p>Daftar pemesanan berdasarkan jadwal pelayanan.</p>

    @if ($pemesananHariIni->isEmpty())

        <p class="dokter-empty">
            Belum ada pemesanan untuk hari ini.
        </p>

    @else

        <div class="dokter-table-wrap">
            <table class="dokter-table">

                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pemilik</th>
                        <th>Jenis Hewan</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($pemesananHariIni as $p)

                        @php
                            $bayar = $pembayaran->get($p->id);
                        @endphp

                        <tr>
                            {{-- WAKTU --}}
                            <td>
                                {{ substr($p->jadwalPelayanan->waktu_mulai, 0, 5) }}
                                -
                                {{ substr($p->jadwalPelayanan->waktu_selesai, 0, 5) }}
                            </td>

                            {{-- PEMILIK --}}
                            <td>
                                {{ $p->user?->name ?? '-' }}
                            </td>

                            {{-- HEWAN --}}
                            <td>
                                {{ ucfirst($p->hewan?->jenis ?? '-') }}{{ $p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : '' }}
                            </td>

                            {{-- STATUS BOOKING --}}
                            <td>
                                <span class="dokter-badge is-{{ $p->status }}">
                                    {{ $labelStatus[$p->status] ?? ucfirst($p->status) }}
                                </span>
                            </td>

                            {{-- STATUS PEMBAYARAN --}}
                            <td>
                                @if ($bayar && $bayar->status === 'lunas')
                                    <span class="admin-status-badge is-aktif">Lunas</span>
                                @elseif ($bayar && $bayar->status === 'menunggu_verifikasi')
                                    <span class="admin-status-badge is-menunggu">Menunggu Verifikasi</span>
                                @elseif ($bayar && $bayar->status === 'ditolak')
                                    <span class="admin-status-badge is-menunggu">Ditolak</span>
                                @elseif ($bayar && $bayar->status === 'dikembalikan')
                                    <span class="admin-status-badge is-aktif">Dikembalikan</span>
                                @else
                                    <span class="admin-status-badge is-menunggu">Belum Dibayar</span>
                                @endif
                            </td>

                        </tr>

                    @endforeach
                </tbody>

            </table>
        </div>

    @endif

</section>

{{-- PEMESANAN MENDATANG (60 hari ke depan) --}}
@if ($pemesananMendatang->isNotEmpty())
<section class="dokter-card">

    <h2>Pemesanan Mendatang <small class="kader-sub-badge">(dalam 60 hari ke depan)</small></h2>
    <p>Daftar booking yang akan datang — belum dibatalkan.</p>

    <div class="dokter-table-wrap">
        <table class="dokter-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Waktu</th>
                    <th>Pemilik</th>
                    <th>Jenis Hewan</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pemesananMendatang as $p)
                    @php $bayar = $pembayaran->get($p->id); @endphp
                    <tr>
                        <td>
                            <strong>{{ $p->jadwalPelayanan->tanggal->format('d M Y') }}</strong>
                        </td>
                        <td>
                            {{ substr($p->jadwalPelayanan->waktu_mulai, 0, 5) }}
                            –
                            {{ substr($p->jadwalPelayanan->waktu_selesai, 0, 5) }}
                        </td>
                        <td>{{ $p->user?->name ?? '-' }}</td>
                        <td>
                            {{ ucfirst($p->hewan?->jenis ?? '-') }}{{ $p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : '' }}
                        </td>
                        <td>
                            <span class="dokter-badge is-{{ $p->status }}">
                                {{ $labelStatus[$p->status] ?? ucfirst($p->status) }}
                            </span>
                        </td>
                        <td>
                            @if ($bayar && $bayar->status === 'lunas')
                                <span class="admin-status-badge is-aktif">Lunas</span>
                            @elseif ($bayar && $bayar->status === 'menunggu_verifikasi')
                                <span class="admin-status-badge is-menunggu">Menunggu Verifikasi</span>
                            @elseif ($bayar && $bayar->status === 'ditolak')
                                <span class="admin-status-badge is-menunggu">Ditolak</span>
                            @elseif ($bayar && $bayar->status === 'dikembalikan')
                                <span class="admin-status-badge is-aktif">Dikembalikan</span>
                            @else
                                <span class="admin-status-badge is-menunggu">Belum Dibayar</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</section>
@endif
            </main>
        </div>

    </div>

</body>
</html>