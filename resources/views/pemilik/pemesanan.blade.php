<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Pemesanan Antrean' }} — KAWWAN Pemilik Hewan</title>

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
                        <h2>Pemesanan Antrean Pelayanan</h2>
                        <p class="topbar-sub">Daftarkan hewan peliharaan Anda pada jadwal pelayanan, pilih layanan, dan pantau nomor antrean serta status pembayaran.</p>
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

    @if (session('success'))
        <div class="pemilik-alert is-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="pemilik-alert is-error">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Panduan Alur Singkat --}}
    <div class="pemilik-steps-bar">
        <div class="pemilik-step-item">
            <span class="pemilik-step-num">1</span>
            <div>
                <strong>Pilih Hewan &amp; Jadwal</strong>
                <span>Tentukan anabul dan jam praktik dokter</span>
            </div>
        </div>
        <div class="pemilik-step-item">
            <span class="pemilik-step-num">2</span>
            <div>
                <strong>Pilih Layanan</strong>
                <span>Lihat estimasi biaya secara transparan</span>
            </div>
        </div>
        <div class="pemilik-step-item">
            <span class="pemilik-step-num">3</span>
            <div>
                <strong>Dapatkan Nomor Antrean</strong>
                <span>Pantau status &amp; konfirmasi pembayaran</span>
            </div>
        </div>
    </div>

    {{-- Form Pendaftaran Pemesanan Antrean --}}
    <section class="pemilik-card">
        <div class="pemilik-card-header">
            <div>
                <h2>Buat Pemesanan Baru</h2>
                <p>Daftarkan hewan peliharaan Anda pada jadwal pelayanan, pilih layanan, lalu pantau nomor antrean dan status pembayaran.</p>
            </div>
        </div>

        @if ($daftarHewan->isEmpty())
            <div class="pemilik-empty">
                <div class="pemilik-empty-icon"><i class="fa-solid fa-paw"></i></div>
                <h3>Anda Belum Memiliki Data Hewan</h3>
                <p>Tambahkan data hewan peliharaan Anda terlebih dahulu sebelum melakukan pemesanan antrean.</p>
                <a href="{{ route('pemilik.hewan.index') }}" class="pemilik-btn pemilik-btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Data Hewan</span>
                </a>
            </div>
        @elseif ($jadwalTersedia->isEmpty())
            <div class="pemilik-empty">
                <div class="pemilik-empty-icon"><i class="fa-regular fa-calendar-xmark"></i></div>
                <h3>Belum Ada Jadwal Tersedia</h3>
                <p>Saat ini belum ada jadwal pelayanan puskeswan yang memiliki kuota tersedia.</p>
            </div>
        @else
            <form method="POST" action="{{ route('pemilik.pemesanan.store') }}" class="pemilik-booking-form" id="pemilikBookingForm">
                @csrf

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="hewan_id">Pilih Hewan Peliharaan *</label>
                        <select id="hewan_id" name="hewan_id" required>
                            <option value="">Pilih hewan</option>
                            @foreach ($daftarHewan as $h)
                                <option value="{{ $h->id }}" @selected(old('hewan_id') == $h->id)>
                                    {{ ucfirst($h->jenis) }}{{ $h->ras ? ' (' . $h->ras . ')' : '' }} — {{ ucfirst($h->jenis_kelamin) }}
                                </option>
                            @endforeach
                        </select>
                        @error('hewan_id')
                            <span class="pemilik-form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pemilik-form-group">
                        <label for="jadwal_pelayanan_id">Pilih Jadwal Pelayanan *</label>
                        <select id="jadwal_pelayanan_id" name="jadwal_pelayanan_id" required onchange="syncLayananByJadwal()">
                            <option value="">Pilih jadwal pelayanan</option>
                            @foreach ($jadwalTersedia as $j)
                                @php
                                    $sisa = $j->kuota === null ? 'tanpa batas' : ($j->kuota - $j->terpakai);
                                    $dokterLayananIds = $j->dokter?->layananDokter?->pluck('id')->values()->all() ?? [];
                                    $spesialisText = $j->dokter?->spesialis ? ' [' . $j->dokter->spesialis . ']' : '';
                                @endphp
                                <option value="{{ $j->id }}"
                                        data-layanan-ids='@json($dokterLayananIds)'
                                        @selected((old('jadwal_pelayanan_id') ?? $jadwalDipilih) == $j->id)>
                                    {{ $j->tanggal->format('d M Y') }} ({{ substr($j->waktu_mulai, 0, 5) }} - {{ substr($j->waktu_selesai, 0, 5) }} WIB) — {{ $j->dokter?->name ?? 'Dokter Puskeswan' }}{{ $spesialisText }} (Sisa kuota: {{ $sisa }})
                                </option>
                            @endforeach
                        </select>
                        @error('jadwal_pelayanan_id')
                            <span class="pemilik-form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                @if ($daftarLayanan->isNotEmpty())
                    <div class="pemilik-form-group" id="layananSection" style="display: none;">
                        <label>Pilih Layanan Pelayanan * <small class="text-muted" id="layananSyncHint">(Wajib pilih minimal 1 layanan)</small></label>
                        <div class="pemilik-service-checks" id="pemilikServiceChecks">
                            @php
                                $oldLayanan = old('layanan_ids', []);
                            @endphp
                            @foreach ($daftarLayanan as $l)
                                <label class="pemilik-service-check-item">
                                    <input type="checkbox"
                                           name="layanan_ids[]"
                                           value="{{ $l->id }}"
                                           data-biaya="{{ $l->biaya }}"
                                           @checked(in_array($l->id, $oldLayanan))>
                                    <div class="pemilik-service-check-info">
                                        <strong>{{ $l->nama }}</strong>
                                        <span>{{ $l->biaya == 0 ? 'Gratis' : 'Rp ' . number_format($l->biaya, 0, ',', '.') }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('layanan_ids')
                            <span class="pemilik-form-error">{{ $message }}</span>
                        @enderror
                        <p class="pemilik-total-estimate">
                            <span>Estimasi Total Biaya:</span>
                            <strong id="pemilikTotalEstimasi">Rp 0</strong>
                        </p>
                    </div>
                @endif

                <div class="pemilik-form-actions">
                    <button type="submit" class="pemilik-btn pemilik-btn-primary">
                        Pesan Antrean Sekarang
                    </button>
                </div>
            </form>
            <script>
                function syncLayananByJadwal() {
                    const select = document.getElementById('jadwal_pelayanan_id');
                    const section = document.getElementById('layananSection');
                    const container = document.getElementById('pemilikServiceChecks');
                    const hint = document.getElementById('layananSyncHint');
                    if (!select || !container || !section) return;

                    if (!select.value) {
                        section.style.display = 'none';
                        container.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                            if (cb.checked) {
                                cb.checked = false;
                                cb.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        });
                        return;
                    }

                    section.style.display = '';
                    const selectedOpt = select.options[select.selectedIndex];
                    let allowedIds = [];
                    if (selectedOpt && selectedOpt.dataset.layananIds) {
                        try {
                            allowedIds = JSON.parse(selectedOpt.dataset.layananIds);
                        } catch {}
                    }

                    const filterActive = Array.isArray(allowedIds) && allowedIds.length > 0;
                    if (hint) {
                        hint.textContent = filterActive
                            ? '(Wajib pilih minimal 1 — disesuaikan dengan spesialisasi dokter)'
                            : '(Wajib pilih minimal 1 layanan)';
                    }

                    container.querySelectorAll('.pemilik-service-check-item').forEach(item => {
                        const cb = item.querySelector('input[type="checkbox"]');
                        if (!cb) return;
                        const id = Number(cb.value);
                        const allowed = !filterActive || allowedIds.includes(id);
                        item.style.display = allowed ? '' : 'none';
                        if (!allowed && cb.checked) {
                            cb.checked = false;
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }

                document.addEventListener('DOMContentLoaded', () => {
                    syncLayananByJadwal();

                    const form = document.getElementById('pemilikBookingForm');
                    form?.addEventListener('submit', (e) => {
                        const container = document.getElementById('pemilikServiceChecks');
                        if (!container) return;
                        const checked = container.querySelectorAll('input[type="checkbox"]:checked').length;
                        if (checked === 0) {
                            e.preventDefault();
                            alert('Pilih minimal satu layanan pelayanan terlebih dahulu.');
                        }
                    });
                });
            </script>
        @endif
    </section>

    {{-- Daftar Riwayat Pemesanan & Antrean --}}
    <section class="pemilik-card pemilik-section-margin">
        <div class="pemilik-card-header">
            <div>
                <h2>Daftar Pemesanan &amp; Antrean Saya</h2>
                <p>Pantau nomor antrean, status pemeriksaan, dan konfirmasi pembayaran</p>
            </div>
             @if (! empty($loyalitasRingkasan['voucher']))
                <span class="pemilik-badge is-tersedia">
                    Progres Voucher {{ $loyalitasRingkasan['voucher']->diskon_persen }}%:
                    {{ $loyalitasRingkasan['progres'] }}/{{ $loyalitasRingkasan['target'] }} transaksi
                </span>
            @endif
        </div>

        @if ($daftarPemesanan->isEmpty())
            <div class="pemilik-empty">
                <h3>Belum Ada Pemesanan Antrean</h3>
                <p>Pemesanan yang Anda daftarkan akan muncul di daftar ini beserta status antreannya.</p>
            </div>
        @else
            <div class="pemilik-table-wrap">
                <table class="pemilik-table pemesanan-pemilik-table">
                    <thead>
                        <tr>
                            <th>Jadwal</th>
                            <th>Jenis Hewan</th>
                            <th>Layanan &amp; Biaya</th>
                            <th>Nomor Antrean</th>
                            <th>Status Booking</th>
                            <th>Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarPemesanan as $p)
                            @php
                                $totalBiaya = $p->pemesananLayanan->sum('biaya');
                                $bayar = $p->pembayaran;
                                $antreanList = $p->antrean;
                            @endphp
                            <tr>
                                <td>
                                    @if ($p->jadwalPelayanan)
                                        <strong>{{ $p->jadwalPelayanan->tanggal->format('d M Y') }}</strong>
                                        <div class="pemilik-text-muted">
                                            {{ substr($p->jadwalPelayanan->waktu_mulai, 0, 5) }} - {{ substr($p->jadwalPelayanan->waktu_selesai, 0, 5) }} WIB
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ ucfirst($p->hewan?->jenis ?? '-') }}</strong>
                                    <div class="pemilik-text-muted">{{ $p->hewan?->ras ?: 'Campuran' }}</div>
                                </td>
                                <td>
                                    @if ($p->pemesananLayanan->isNotEmpty())
                                        @php $namaLayanan = $p->pemesananLayanan->map(fn ($pl) => $pl->layanan?->nama)->filter()->join(', '); @endphp
                                        <span class="pemesanan-layanan-text" title="{{ $namaLayanan }}">{{ $namaLayanan }}</span>
                                        <div class="pemilik-text-muted">
                                            Total: Rp {{ number_format($totalBiaya, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <span>Pelayanan Umum</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($antreanList->isNotEmpty())
                                        @foreach ($antreanList as $a)
                                            <span class="pemilik-badge is-dikonfirmasi">{{ $a->nomor_antrean }}</span>
                                        @endforeach
                                    @else
                                        <span class="pemilik-text-muted">Menunggu verifikasi</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $badgeStatus = match ($p->status) {
                                            'dikonfirmasi', 'selesai' => 'is-tersedia',
                                            'sedang_dilayani' => 'is-dikonfirmasi',
                                            default => 'is-menunggu',
                                        };
                                    @endphp
                                    <span class="pemilik-badge {{ $badgeStatus }}">
                                        {{ ucfirst(str_replace('_', ' ', $p->status)) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($bayar)
                                        @if ($bayar->status === 'lunas')
                                            <span class="pemilik-badge is-tersedia">Lunas</span>
                                        @elseif ($bayar->status === 'menunggu_verifikasi')
                                            <span class="pemilik-badge is-menunggu">Menunggu Verifikasi</span>
                                        @elseif ($bayar->status === 'dikembalikan')
                                            <span class="pemilik-badge is-dikonfirmasi">Dikembalikan</span>
                                            <div class="pemilik-text-muted pemesanan-alasan" title="Alasan: {{ $bayar->refund_catatan }}">
                                                Rp {{ number_format($bayar->refund_jumlah, 0, ',', '.') }} via {{ \App\Models\Pembayaran::METODE_REFUND[$bayar->refund_metode] ?? '-' }}
                                                @if ($bayar->refund_nomor_rekening)
                                                    ({{ $bayar->refund_nomor_rekening }})
                                                @endif
                                                , {{ $bayar->refund_tanggal?->format('d M Y') }}
                                            </div>
                                            @if ($bayar->refund_bukti)
                                                <div style="margin-top: 4px; display: flex; gap: 10px; flex-wrap: wrap;">
                                                    <a href="{{ asset('storage/' . $bayar->refund_bukti) }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="pemilik-text-muted"
                                                       style="color: #C2410C; font-weight: 600; text-decoration: underline;">
                                                        <i class="fa-regular fa-image"></i> Lihat Bukti Refund
                                                    </a>
                                                    <a href="{{ route('pemilik.pemesanan.refund.cetak', $p) }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="pemilik-text-muted"
                                                       style="color: #166534; font-weight: 600; text-decoration: underline;">
                                                        <i class="fa-solid fa-print"></i> Cetak Bukti
                                                    </a>
                                                </div>
                                            @else
                                                <div style="margin-top: 4px;">
                                                    <a href="{{ route('pemilik.pemesanan.refund.cetak', $p) }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="pemilik-text-muted"
                                                       style="color: #166534; font-weight: 600; text-decoration: underline;">
                                                        <i class="fa-solid fa-print"></i> Cetak Bukti
                                                    </a>
                                                </div>
                                            @endif
                                        @else
                                            <span class="pemilik-badge is-menunggu">Ditolak</span>
                                            @if ($bayar->catatan)
                                                <div class="pemilik-text-muted pemesanan-alasan" title="{{ $bayar->catatan }}">Alasan: {{ $bayar->catatan }}</div>
                                            @endif
                                        @endif
                                        @if ($bayar->status !== 'dikembalikan' && $bayar->refund_nomor_rekening)
                                            <div class="pemilik-text-muted pemesanan-alasan">
                                                Tujuan refund: {{ \App\Models\Pembayaran::METODE_REFUND[$bayar->refund_tujuan_metode] ?? '-' }} ({{ $bayar->refund_nomor_rekening }})
                                            </div>
                                        @endif
                                        <div class="pemilik-text-muted">
                                            Rp {{ number_format($bayar->jumlah, 0, ',', '.') }}
                                            ({{ match($bayar->metode) {
                                                'qris'             => 'QRIS',
                                                'gopay'            => 'GoPay',
                                                'ovo'              => 'OVO',
                                                'dana'             => 'DANA',
                                                'transfer_bca'     => 'Transfer BCA',
                                                'transfer_bri'     => 'Transfer BRI',
                                                'transfer_mandiri' => 'Transfer Mandiri',
                                                'transfer_bni'     => 'Transfer BNI',
                                                default            => strtoupper($bayar->metode),
                                            } }})
                                        </div>
                                        @if ($bayar->nominal_diskon > 0)
                                            <div class="pemilik-text-muted" style="color: #059669; font-weight: 600;">
                                                Voucher {{ $bayar->kode_voucher }} (-Rp {{ number_format($bayar->nominal_diskon, 0, ',', '.') }})
                                            </div>
                                        @endif
                                    @else
                                        @if ($totalBiaya <= 0)
                                            <span class="pemilik-badge is-tersedia">Gratis</span>
                                            <div class="pemilik-text-muted">Tanpa pembayaran</div>
                                        @else
                                            <span class="pemilik-badge is-neutral">Belum Dibayar</span>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $isGratis = $totalBiaya <= 0;
                                        $bisaBayar = ! $isGratis && ! in_array($p->status, ['dibatalkan', 'tidak_hadir', 'selesai']) && (! $bayar || $bayar->status === 'ditolak');
                                        $bisaBatal = $p->status === 'menunggu';
                                        $hewanLabel = ucfirst($p->hewan?->jenis ?? '-') . ($p->hewan?->ras ? ' (' . $p->hewan->ras . ')' : '');
                                        $jadwalLabel = $p->jadwalPelayanan
                                            ? $p->jadwalPelayanan->tanggal->format('d M Y') . ', ' . substr($p->jadwalPelayanan->waktu_mulai, 0, 5) . ' - ' . substr($p->jadwalPelayanan->waktu_selesai, 0, 5) . ' WIB'
                                            : '-';
                                        $layananLabel = $p->pemesananLayanan->isNotEmpty()
                                            ? $p->pemesananLayanan->map(fn ($pl) => $pl->layanan?->nama)->filter()->join(', ')
                                            : 'Pelayanan Umum';
                                        $pemesananPayload = [
                                            'id' => $p->id,
                                            'hewan' => $hewanLabel,
                                            'jadwal' => $jadwalLabel,
                                            'dokter' => $p->jadwalPelayanan?->dokter?->name ?? 'Dokter Puskeswan',
                                            'layanan' => $layananLabel,
                                            'total_biaya' => $totalBiaya > 0 ? $totalBiaya : 0,
                                            'total_label' => $isGratis
                                                ? 'Gratis (Rp 0)'
                                                : ($bayar && $bayar->nominal_diskon > 0
                                                    ? 'Rp ' . number_format($bayar->jumlah, 0, ',', '.') . ' (Hemat Rp ' . number_format($bayar->nominal_diskon, 0, ',', '.') . ' · ' . $bayar->kode_voucher . ')'
                                                    : 'Rp ' . number_format($totalBiaya, 0, ',', '.')),
                                            'cek_voucher_url' => route('pemilik.pemesanan.cek-voucher', $p),
                                            'antrean' => $antreanList->isNotEmpty() ? $antreanList->pluck('nomor_antrean')->join(', ') : 'Menunggu verifikasi',
                                            'status' => $p->status,
                                            'status_label' => ucfirst(str_replace('_', ' ', $p->status)),
                                            'badge_status' => $badgeStatus,
                                            'pay_status' => $bayar?->status ?? ($isGratis ? 'gratis' : 'belum_dibayar'),
                                            'pay_status_label' => $bayar
                                                ? match ($bayar->status) {
                                                    'lunas' => 'Lunas',
                                                    'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                                    'dikembalikan' => 'Dikembalikan',
                                                    default => 'Ditolak',
                                                }
                                                : ($isGratis ? 'Gratis' : 'Belum Dibayar'),
                                            'pay_metode' => $bayar ? match($bayar->metode) {
                                                'qris' => 'QRIS', 'gopay' => 'GoPay', 'ovo' => 'OVO', 'dana' => 'DANA',
                                                'transfer_bca' => 'Transfer BCA', 'transfer_bri' => 'Transfer BRI',
                                                'transfer_mandiri' => 'Transfer Mandiri', 'transfer_bni' => 'Transfer BNI',
                                                default => strtoupper($bayar->metode),
                                            } : ($isGratis ? 'Tanpa Pembayaran' : '-'),
                                            'pay_catatan' => $bayar?->catatan,
                                            'pay_refund' => $bayar?->status === 'dikembalikan'
                                                ? 'Dana Rp ' . number_format($bayar->refund_jumlah, 0, ',', '.')
                                                    . ' dikembalikan via ' . (\App\Models\Pembayaran::METODE_REFUND[$bayar->refund_metode] ?? '-')
                                                    . ($bayar->refund_nomor_rekening ? ' ke ' . $bayar->refund_nomor_rekening . ($bayar->refund_atas_nama ? ' (a.n. ' . $bayar->refund_atas_nama . ')' : '') : '')
                                                    . ' pada ' . ($bayar->refund_tanggal?->format('d M Y') ?? '-') . '.'
                                                    . ($bayar->refund_catatan ? ' Catatan: ' . $bayar->refund_catatan : '')
                                                : null,
                                            'refund_bukti_url' => ($bayar && $bayar->status === 'dikembalikan' && $bayar->refund_bukti)
                                                ? asset('storage/' . $bayar->refund_bukti)
                                                : null,
                                            'refund_cetak_url' => ($bayar && $bayar->status === 'dikembalikan')
                                                ? route('pemilik.pemesanan.refund.cetak', $p)
                                                : null,
                                            'sudah_bayar' => (bool) ($bayar && $bayar->status !== 'dikembalikan'),
                                            'bisa_isi_refund' => (bool) ($bayar && $bayar->status !== 'dikembalikan' && ($p->status === 'dibatalkan' || $bayar->status === 'ditolak')),
                                            'refund_rek_url' => route('pemilik.pemesanan.refund-rekening', $p),
                                            'refund_tujuan' => ($bayar && $bayar->refund_nomor_rekening) ? [
                                                'metode_kode' => $bayar->refund_tujuan_metode,
                                                'metode_label' => \App\Models\Pembayaran::METODE_REFUND[$bayar->refund_tujuan_metode] ?? ($bayar->refund_tujuan_metode ?? '-'),
                                                'nomor_rekening' => $bayar->refund_nomor_rekening,
                                                'atas_nama' => $bayar->refund_atas_nama,
                                                'catatan' => $bayar->refund_catatan,
                                            ] : null,
                                            'default_nama' => auth()->user()->name,
                                            'default_telepon' => auth()->user()->nomor_telepon,
                                            'bisa_bayar' => $bisaBayar,
                                            'bayar_label' => ($bayar && $bayar->status === 'ditolak') ? 'Bayar Ulang' : 'Bayar Sekarang',
                                            'bayar_url' => route('pemilik.pemesanan.bayar', $p),
                                            'bisa_batal' => $bisaBatal,
                                            'batal_url' => route('pemilik.pemesanan.batal', $p),
                                        ];
                                    @endphp

                                    <div class="booking-actions">
                                        <button type="button"
                                                class="booking-action-btn booking-action-pay"
                                                onclick="openDetailPemesananPemilikModal(this)"
                                                data-pemesanan='@json($pemesananPayload)'>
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
                {{ $daftarPemesanan->links() }}
            </div>
        @endif
    </section>

    {{-- Modal Popup Detail Pemesanan Antrean Pemilik --}}
    <div id="modalDetailPemesananPemilik" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailPemesananPemilikModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Pemesanan Antrean</span></h2>
                    <p>Informasi jadwal, nomor antrean, pembayaran, dan tindakan pemesanan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailPemesananPemilikModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-regular fa-calendar-check"></i> Informasi Booking</h3>
                    <span id="ppStatusBadge" class="pemilik-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Hewan Peliharaan</small>
                        <strong id="ppHewan">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Nomor Antrean</small>
                        <strong id="ppAntrean">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Jadwal Pelayanan</small>
                        <strong id="ppJadwal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Dokter Bertugas</small>
                        <strong id="ppDokter">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Layanan &amp; Estimasi Biaya</small>
                        <strong id="ppLayanan">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-wallet"></i> Status Pembayaran</h3>
                    <span id="ppPayBadge" class="pemilik-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Total Biaya</small>
                        <strong id="ppTotal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Metode Pembayaran</small>
                        <strong id="ppMetode">-</strong>
                    </div>
                </div>
                <div id="ppRejectNote" class="kader-reject-note" hidden></div>
                <div id="ppRefundReqInfo" class="kader-reject-note" style="background:#FFF7ED;border-color:#FED7AA;color:#9A3412;" hidden></div>
                <div id="ppRefundNote" class="pemilik-text-muted" hidden></div>
                <div id="ppRefundProofWrap" class="kader-proof-wrap" hidden>
                    <a id="ppRefundProofLink" href="#" target="_blank" rel="noopener noreferrer">
                        <img id="ppRefundProofImg" src="" alt="Bukti transfer refund" class="kader-proof-thumb">
                    </a>
                    <small>Bukti transfer pengembalian dana dari Kader. Klik untuk melihat ukuran penuh.</small>
                    <a id="ppRefundCetakBtn" href="#" target="_blank" rel="noopener noreferrer" class="kader-modal-btn is-neutral" hidden>
                        <i class="fa-solid fa-print"></i> Cetak Bukti Refund
                    </a>
                </div>
            </div>

            <div id="ppActionsSection" class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan Pemesanan</h3>
                </div>
                <div class="kader-status-actions">
                    <button type="button" class="kader-modal-btn is-primary" id="ppBayarBtn" hidden>
                        <i class="fa-solid fa-wallet"></i>
                        <span id="ppBayarBtnText">Bayar Sekarang</span>
                    </button>

                    <button type="button" class="kader-modal-btn is-warning" id="ppRefundRekBtn" onclick="togglePemilikRefundForm('rekening')" hidden>
                        <i class="fa-solid fa-building-columns"></i>
                        <span id="ppRefundRekBtnText">Isi Rekening Refund</span>
                    </button>

                    <button type="button" class="kader-modal-btn is-danger-outline" id="ppBatalRefundBtn" onclick="togglePemilikRefundForm('batal')" hidden>
                        <i class="fa-solid fa-ban"></i>
                        <span>Batalkan &amp; Ajukan Refund</span>
                    </button>

                    <form id="ppBatalForm"
                          method="POST"
                          action=""
                          data-confirm="Yakin ingin membatalkan pemesanan antrean ini?"
                          hidden>
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="kader-modal-btn is-danger-outline">
                            <i class="fa-solid fa-ban"></i>
                            <span>Batalkan Booking</span>
                        </button>
                    </form>
                </div>

                <form id="ppRefundReqForm" method="POST" action="" class="kader-reject-box kader-refund-box" hidden>
                    @csrf
                    @method('PATCH')
                    <strong id="ppRefundFormHeading" style="font-size:13px;color:#9A3412;">Tujuan Pengembalian Dana (Refund)</strong>
                    <div class="kader-detail-grid">
                        <div>
                            <label for="ppRefundMetode">Bank / E-Wallet Tujuan *</label>
                            <select id="ppRefundMetode" name="refund_tujuan_metode" required onchange="prefillPemilikRefundNumber(this.value)">
                                <option value="">-- Pilih Tujuan --</option>
                                @foreach (\App\Models\Pembayaran::METODE_REFUND as $kode => $label)
                                    <option value="{{ $kode }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ppRefundNomor">No. Rekening / No. E-Wallet *</label>
                            <input type="text" id="ppRefundNomor" name="refund_nomor_rekening" maxlength="50" placeholder="Contoh: 081234567890 / 1234567890" required>
                        </div>
                    </div>
                    <div>
                        <label for="ppRefundAtasNama">Atas Nama Pemilik Rekening *</label>
                        <input type="text" id="ppRefundAtasNama" name="refund_atas_nama" maxlength="100" placeholder="Nama lengkap sesuai rekening / e-wallet" required>
                    </div>
                    <div>
                        <label for="ppRefundCatatan">Catatan / Alasan (Opsional)</label>
                        <textarea id="ppRefundCatatan" name="refund_catatan" rows="2" maxlength="500" placeholder="Contoh: Salah transfer atau ingin menjadwal ulang..."></textarea>
                    </div>
                    <div class="kader-reject-submit">
                        <button type="button" class="kader-modal-btn is-neutral" onclick="togglePemilikRefundForm(null, false)">Batal</button>
                        <button type="submit" class="kader-modal-btn is-primary" id="ppRefundSubmitBtn">Kirim Tujuan Refund</button>
                    </div>
                </form>

                <div id="ppNoActionsEmpty" class="kader-detail-empty" hidden>
                    Tidak ada tindakan lanjutan untuk pemesanan ini.
                </div>
            </div>
        </div>
    </div>

    <div id="modalBayar"
         class="pemilik-modal"
         role="dialog"
         aria-modal="true"
         aria-hidden="true"
         data-vouchers='@json($daftarVoucherBayar)'>
        <div class="pemilik-modal-overlay" onclick="closeBayarModal()"></div>
        <div class="pemilik-modal-dialog pay-modal-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Pembayaran <span>Online</span></h2>
                    <p>Pilih metode pembayaran, gunakan voucher jika ada, lalu unggah bukti transfer atau scan QRIS.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeBayarModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="pay-summary-card">
                <div class="pay-summary-meta">
                    <strong id="payModalHewan">-</strong>
                    <span id="payModalJadwal">-</span>
                    <small id="payModalLayanan">-</small>
                </div>
                <div class="pay-summary-total">
                    <div class="pay-summary-breakdown" id="payModalBreakdown" hidden>
                        <span id="payModalSubtotal">Rp 0</span>
                        <small id="payModalDiskonText">-Rp 0</small>
                    </div>
                    <span>Total Bayar</span>
                    <strong id="payModalTotal">Rp 0</strong>
                </div>
            </div>

            <form method="POST"
                  action=""
                  enctype="multipart/form-data"
                  id="modalBayarForm"
                  class="pemilik-simple-form">
                @csrf
                <input type="hidden" name="jumlah" id="payModalJumlahInput" value="0">
                <input type="hidden" name="user_voucher_id" id="payModalUserVoucherId" value="">
                <input type="hidden" name="kode_voucher" id="payModalKodeVoucherHidden" value="">

                <div class="pemilik-form-group">
                    <label for="payModalMetode">Metode Pembayaran *</label>
                    <select id="payModalMetode" name="metode" required onchange="updateModalPayInfo(this.value)">
                        <option value="">-- Pilih Metode Pembayaran --</option>
                        <optgroup label="QRIS">
                            <option value="qris">QRIS (Scan QR)</option>
                        </optgroup>
                        <optgroup label="E-Wallet">
                            <option value="gopay">GoPay</option>
                            <option value="ovo">OVO</option>
                            <option value="dana">DANA</option>
                        </optgroup>
                        <optgroup label="Transfer Bank">
                            <option value="transfer_bca">Transfer BCA</option>
                            <option value="transfer_bri">Transfer BRI</option>
                            <option value="transfer_mandiri">Transfer Mandiri</option>
                            <option value="transfer_bni">Transfer BNI</option>
                        </optgroup>
                    </select>
                </div>

                {{-- Panel Info Metode Pembayaran --}}
                <div id="payModalInfoPanel" class="pay-info-panel" hidden>
                    {{-- QRIS --}}
                    <div id="payModalQrWrap" class="pay-qr-wrap" hidden>
                        @if (file_exists(public_path('images/qris-kawwan.png')))
                            <img src="{{ asset('images/qris-kawwan.png') }}" alt="QRIS KAWWAN" class="pay-qr-img">
                        @else
                            <div class="pay-qris-card">
                                <span class="pay-qris-badge">QRIS</span>
                                <svg class="pay-qris-svg" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-label="QR Code KAWWAN Puskesmas">
                                    <rect width="120" height="120" rx="8" fill="#FFFFFF"/>
                                    <rect x="10" y="10" width="30" height="30" rx="3" fill="none" stroke="#181310" stroke-width="5"/>
                                    <rect x="19" y="19" width="12" height="12" rx="1.5" fill="#FF6B00"/>
                                    <rect x="80" y="10" width="30" height="30" rx="3" fill="none" stroke="#181310" stroke-width="5"/>
                                    <rect x="89" y="19" width="12" height="12" rx="1.5" fill="#181310"/>
                                    <rect x="10" y="80" width="30" height="30" rx="3" fill="none" stroke="#181310" stroke-width="5"/>
                                    <rect x="19" y="89" width="12" height="12" rx="1.5" fill="#181310"/>
                                    <rect x="48" y="12" width="8" height="8" fill="#181310"/>
                                    <rect x="62" y="12" width="8" height="8" fill="#181310"/>
                                    <rect x="48" y="26" width="16" height="8" fill="#181310"/>
                                    <rect x="12" y="48" width="8" height="16" fill="#181310"/>
                                    <rect x="26" y="54" width="14" height="8" fill="#181310"/>
                                    <rect x="48" y="48" width="24" height="24" rx="4" fill="#FF6B00"/>
                                    <circle cx="60" cy="60" r="5" fill="#FFFFFF"/>
                                    <rect x="80" y="48" width="10" height="10" fill="#181310"/>
                                    <rect x="98" y="48" width="12" height="8" fill="#181310"/>
                                    <rect x="88" y="64" width="22" height="8" fill="#181310"/>
                                    <rect x="48" y="80" width="10" height="10" fill="#181310"/>
                                    <rect x="64" y="80" width="18" height="8" fill="#181310"/>
                                    <rect x="48" y="96" width="20" height="12" fill="#181310"/>
                                    <rect x="76" y="94" width="14" height="14" fill="#181310"/>
                                    <rect x="96" y="82" width="14" height="26" fill="#181310"/>
                                </svg>
                                <span class="pay-qris-merchant">KAWWAN PUSKESWAN</span>
                            </div>
                        @endif
                        <p class="pay-qr-note">Scan QR di atas melalui aplikasi e-wallet / m-banking Anda, lalu unggah bukti bayar di bawah.</p>
                    </div>

                    {{-- Transfer Bank / E-Wallet --}}
                    <div id="payModalTransferWrap" class="pay-transfer-info" hidden>
                        <div class="pay-transfer-row">
                            <div>
                                <div class="pay-rekening-label" id="payModalRekLabel">-</div>
                                <div class="pay-rekening-no" id="payModalRekNo">-</div>
                                <div class="pay-rekening-name" id="payModalRekName">-</div>
                            </div>
                            <button type="button" class="pay-copy-btn" id="payCopyBtn" onclick="copyRekeningNo()">
                                <i class="fa-regular fa-copy"></i>
                                <span>Salin</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pemilik-form-group pay-voucher-box">
                    <label for="payModalKodeVoucherInput">Voucher / Promo Pembayaran (Opsional)</label>
                    <small class="pay-voucher-hint">Pilih voucher yang tersedia di bawah atau ketik kode promo. Promo metode bank otomatis aktif saat bank terkait dipilih.</small>
                    <div id="payVoucherChips" class="pay-voucher-chips" hidden></div>
                    <div class="pay-voucher-input-row">
                        <input type="text"
                               id="payModalKodeVoucherInput"
                               maxlength="40"
                               placeholder="Masukkan kode voucher (misal: BARU20, BRI20)"
                               style="text-transform: uppercase;">
                        <button type="button" class="pay-copy-btn" id="payApplyVoucherBtn" onclick="applyKodeVoucherBayar()">
                            <span>Terapkan</span>
                        </button>
                        <button type="button" class="pay-voucher-clear-btn" id="payClearVoucherBtn" onclick="clearVoucherBayar()" hidden>
                            <span>Lepas</span>
                        </button>
                    </div>
                    <div id="payVoucherFeedback" class="pay-voucher-feedback" hidden></div>
                </div>

                <div class="pemilik-form-group">
                    <label for="payModalBukti">Bukti Pembayaran *</label>
                    <label for="payModalBukti" class="pay-upload-dropzone" id="payUploadDropzone">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span id="payModalFileName">Klik untuk memilih gambar bukti (JPG, PNG, WEBP)</span>
                        <input type="file"
                               id="payModalBukti"
                               name="bukti_pembayaran"
                               accept=".jpg,.jpeg,.png,.webp"
                               class="pay-file-input"
                               required>
                    </label>
                    <img id="payModalPreview" class="pay-proof-preview" alt="Preview bukti pembayaran" hidden>
                </div>

                <div class="pemilik-form-actions pay-modal-actions">
                    <button type="submit" class="pemilik-btn pemilik-btn-primary">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Kirim Pembayaran</span>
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