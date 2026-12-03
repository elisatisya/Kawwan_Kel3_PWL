<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Antrean — KAWWAN Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body>
    <div class="kawwan-toast-container" id="kawwanToastContainer"></div>

    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button class="admin-menu-toggle" id="adminMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h2>Pemesanan Antrean</h2>
                        <p class="topbar-sub">Pantau seluruh reservasi antrean pemilik hewan, status layanan, dan kelancaran operasional.</p>
                    </div>
                </div>

                <div class="admin-user">
                    <div class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <div>
                        <span class="admin-user-name">{{ auth()->user()->name }}</span>
                        <span class="admin-user-role">Administrator</span>
                    </div>
                </div>
            </header>

            <main class="admin-content">

                @if (session('success'))
                    <div class="pemilik-alert is-success" style="margin-bottom: 16px;">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                <div class="admin-stats">
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-ticket"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Total Pemesanan</span>
                            <span class="admin-stat-value">{{ $stat['total'] }}</span>
                            <span class="admin-stat-sub">Seluruh reservasi</span>
                        </div>
                    </div>
                    <div class="admin-stat-card is-highlight">
                        <div class="admin-stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Antrean Hari Ini</span>
                            <span class="admin-stat-value text-orange">{{ $stat['hari_ini'] }}</span>
                            <span class="admin-stat-sub">Jadwal tanggal hari ini</span>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-hourglass-half"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Menunggu / Aktif</span>
                            <span class="admin-stat-value">{{ $stat['menunggu'] }}</span>
                            <span class="admin-stat-sub">Perlu pelayanan</span>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Selesai Dilayani</span>
                            <span class="admin-stat-value">{{ $stat['selesai'] }}</span>
                            <span class="admin-stat-sub">Pemeriksaan tuntas</span>
                        </div>
                    </div>
                </div>

                <section class="admin-card verif-card">
                    <div class="verif-card-head">
                        <div>
                            <h3>Daftar Reservasi Antrean</h3>
                            <p>Pantau seluruh reservasi antrean pemilik hewan, status layanan, dan kelancaran operasional.</p>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.pemesanan.index') }}" class="admin-search-toolbar">
                        <div class="toolbar-search-input">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama pemilik, jenis hewan, atau nomor antrean..." class="form-control">
                        </div>
                        <div class="toolbar-filter-select">
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                                <option value="menunggu" {{ $statusFilter === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                <option value="dikonfirmasi" {{ $statusFilter === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                                <option value="sedang_dilayani" {{ $statusFilter === 'sedang_dilayani' ? 'selected' : '' }}>Sedang Dilayani</option>
                                <option value="selesai" {{ $statusFilter === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="dibatalkan" {{ $statusFilter === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                                <option value="tidak_hadir" {{ $statusFilter === 'tidak_hadir' ? 'selected' : '' }}>Tidak Hadir</option>
                            </select>
                        </div>
<<<<<<< HEAD
                        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                        @if ($search !== '' || $statusFilter !== 'semua')
                            <a href="{{ route('admin.pemesanan.index') }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
=======
                        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        <a href="{{ route('admin.pemesanan.index') }}" class="booking-btn booking-btn-reset-icon" title="Reset Filter" aria-label="Reset Filter">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
>>>>>>> 0c38622 (memperbaiki tampilan agar konsisten)
                    </form>

                    @if ($pemesananList->isEmpty())
                        <div class="admin-empty-state">
                            <div class="admin-empty-icon"><i class="fa-solid fa-ticket"></i></div>
                            <h4>Belum Ada Pemesanan Antrean</h4>
                            <p>Belum ada data pemesanan antrean yang sesuai dengan filter saat ini.</p>
                        </div>
                    @else
                        <div class="admin-table-wrap">
                            <table class="admin-table verif-table pemesanan-admin-table">
                                <thead>
                                    <tr>
                                        <th>Jadwal</th>
                                        <th>Pemilik &amp; Hewan</th>
                                        <th>Layanan</th>
                                        <th>Nomor Antrean</th>
                                        <th>Pembayaran</th>
                                        <th>Status Booking</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pemesananList as $p)
                                        <tr>
                                            <td>
                                                @if ($p->jadwalPelayanan)
                                                    <strong>{{ $p->jadwalPelayanan->tanggal->format('d M Y') }}</strong>
                                                    <small class="text-muted d-block">{{ substr($p->jadwalPelayanan->waktu_mulai, 0, 5) }} - {{ substr($p->jadwalPelayanan->waktu_selesai, 0, 5) }} WIB</small>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $p->user?->name ?? '-' }}</strong>
                                                <small class="text-muted d-block">{{ ucfirst($p->hewan?->jenis ?? '-') }}{{ $p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : '' }}</small>
                                            </td>
                                            <td>
                                                @php
                                                    $namaLayanan = $p->pemesananLayanan->isNotEmpty()
                                                        ? $p->pemesananLayanan->map(fn($pl) => $pl->layanan?->nama)->filter()->join(', ')
                                                        : 'Pelayanan Umum';
                                                @endphp
                                                <span class="pemesanan-layanan-text" title="{{ $namaLayanan }}">{{ $namaLayanan }}</span>
                                            </td>
                                            <td>
                                                @if ($p->antrean->isNotEmpty())
                                                    @foreach ($p->antrean as $a)
                                                        <span class="pemilik-badge is-dikonfirmasi">{{ $a->nomor_antrean }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">Belum terbit</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($p->pembayaran)
                                                    <span class="pemilik-badge {{ $p->pembayaran->status === 'lunas' ? 'is-tersedia' : 'is-menunggu' }}">
                                                        {{ ucfirst(str_replace('_', ' ', $p->pembayaran->status)) }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">Belum dibayar</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $statusBadge = match($p->status) {
                                                        'dikonfirmasi', 'selesai' => 'is-tersedia',
                                                        'sedang_dilayani' => 'is-dikonfirmasi',
                                                        default => 'is-menunggu',
                                                    };
                                                @endphp
                                                <span class="pemilik-badge {{ $statusBadge }}">{{ ucfirst(str_replace('_', ' ', $p->status)) }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $adminPemesananPayload = [
                                                        'id' => $p->id,
                                                        'tanggal' => $p->jadwalPelayanan?->tanggal?->format('d M Y') ?? '-',
                                                        'waktu' => $p->jadwalPelayanan
                                                            ? substr($p->jadwalPelayanan->waktu_mulai, 0, 5) . ' - ' . substr($p->jadwalPelayanan->waktu_selesai, 0, 5) . ' WIB'
                                                            : '-',
                                                        'dokter' => $p->jadwalPelayanan?->dokter?->name ?? 'Dokter Puskeswan',
                                                        'pemilik' => $p->user?->name ?? '-',
                                                        'telepon' => $p->user?->nomor_telepon ?? '-',
                                                        'hewan' => ucfirst($p->hewan?->jenis ?? '-') . ($p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : ''),
                                                        'layanan' => $namaLayanan,
                                                        'antrean' => $p->antrean->isNotEmpty() ? $p->antrean->pluck('nomor_antrean')->join(', ') : 'Belum terbit',
                                                        'pembayaran' => $p->pembayaran ? ucfirst(str_replace('_', ' ', $p->pembayaran->status)) : 'Belum dibayar',
                                                        'status' => $p->status,
                                                        'status_label' => ucfirst(str_replace('_', ' ', $p->status)),
                                                        'badge_class' => $statusBadge,
                                                        'status_url' => route('admin.pemesanan.status', $p),
                                                    ];
                                                @endphp
                                                <div class="booking-actions">
                                                    <button type="button"
                                                            class="booking-action-btn booking-action-pay"
                                                            onclick="openDetailPemesananAdminModal(this)"
                                                            data-pemesanan='@json($adminPemesananPayload)'>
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
                            {{ $pemesananList->links() }}
                        </div>
                    @endif
                </section>

                {{-- MODAL DETAIL & STATUS PEMESANAN ADMIN --}}
                <div id="modalDetailPemesananAdmin" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
                    <div class="pemilik-modal-overlay" onclick="closeDetailPemesananAdminModal()"></div>
                    <div class="pemilik-modal-dialog kader-detail-dialog">
                        <div class="pemilik-modal-head">
                            <div>
                                <h2>Detail <span>Pemesanan Antrean</span></h2>
                                <p>Informasi lengkap pemesanan, antrean, pembayaran, dan pembaruan status booking.</p>
                            </div>
                            <button type="button" class="pemilik-modal-close" onclick="closeDetailPemesananAdminModal()" aria-label="Tutup">&times;</button>
                        </div>

                        <div class="kader-detail-section">
                            <div class="kader-detail-section-head">
                                <h3><i class="fa-solid fa-ticket"></i> Informasi Pemesanan</h3>
                                <span id="dpaStatusBadge" class="pemilik-badge">-</span>
                            </div>
                            <div class="kader-detail-grid">
                                <div class="kader-detail-item">
                                    <small>Pemilik Hewan</small>
                                    <strong id="dpaPemilik">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Kontak Pemilik</small>
                                    <strong id="dpaTelepon">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Jenis Hewan</small>
                                    <strong id="dpaHewan">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Nomor Antrean</small>
                                    <strong id="dpaAntrean">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Jadwal Pelayanan</small>
                                    <strong id="dpaJadwal">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Dokter Bertugas</small>
                                    <strong id="dpaDokter">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Status Pembayaran</small>
                                    <strong id="dpaPembayaran">-</strong>
                                </div>
                                <div class="kader-detail-item">
                                    <small>Layanan</small>
                                    <strong id="dpaLayanan">-</strong>
                                </div>
                            </div>
                        </div>

                        <div class="kader-detail-section">
                            <div class="kader-detail-section-head">
                                <h3><i class="fa-solid fa-sliders"></i> Perbarui Status Booking</h3>
                            </div>
                            <form id="dpaStatusForm" method="POST" action="" class="pemilik-simple-form">
                                @csrf
                                @method('PATCH')
                                <div class="pemilik-form-group">
                                    <label for="dpaStatusSelect">Status Pemesanan</label>
                                    <select id="dpaStatusSelect" name="status" required>
                                        <option value="menunggu">Menunggu</option>
                                        <option value="dikonfirmasi">Dikonfirmasi</option>
                                        <option value="sedang_dilayani">Sedang Dilayani</option>
                                        <option value="selesai">Selesai</option>
                                        <option value="dibatalkan">Dibatalkan</option>
                                        <option value="tidak_hadir">Tidak Hadir</option>
                                    </select>
                                </div>
                                <div class="pemilik-form-actions pay-modal-actions">
                                    <button type="submit" class="kader-modal-btn is-primary">
                                        <i class="fa-solid fa-save"></i>
                                        <span>Simpan Status</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>