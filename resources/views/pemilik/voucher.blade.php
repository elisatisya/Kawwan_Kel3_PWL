<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher &amp; Promo Saya — KAWWAN Pemilik Hewan</title>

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
                        <h2>Voucher &amp; Promo Saya</h2>
                        <p class="topbar-sub">Redeem kode voucher, pantau progres hadiah 3x transaksi, dan lihat promo metode pembayaran.</p>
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

                    <div class="pemilik-grid-2">
                        <section class="pemilik-card">
                            <div class="pemilik-card-header">
                                <div>
                                    <h2>Redeem Kode Voucher</h2>
                                    <p>Masukkan kode voucher dari Admin atau kode hadiah Anda untuk diklaim ke dompet.</p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('pemilik.voucher.redeem') }}" class="voucher-redeem-form">
                                @csrf
                                <div class="voucher-redeem-row">
                                    <input type="text"
                                           name="kode_voucher"
                                           value="{{ old('kode_voucher') }}"
                                           maxlength="40"
                                           placeholder="Masukkan kode (misal: BARU20 / LOYAL20 / KAW-...)"
                                           style="text-transform: uppercase;"
                                           required>
                                    <button type="submit" class="pemilik-btn pemilik-btn-primary">
                                        <i class="fa-solid fa-ticket"></i>
                                        <span>Redeem</span>
                                    </button>
                                </div>
                                @error('kode_voucher')
                                    <span class="pemilik-form-error">{{ $message }}</span>
                                @enderror
                            </form>

                            @if ($voucherPenggunaBaruBelumDiklaim->isNotEmpty())
                                <div class="voucher-claim-banner">
                                    <div>
                                        <strong>Promo Pengguna Baru Tersedia!</strong>
                                        <span>Anda berhak mengklaim voucher diskon untuk transaksi berbayar pertama.</span>
                                    </div>
                                    <div class="voucher-claim-actions">
                                        @foreach ($voucherPenggunaBaruBelumDiklaim as $vBaru)
                                            <form method="POST" action="{{ route('pemilik.voucher.redeem') }}">
                                                @csrf
                                                <input type="hidden" name="kode_voucher" value="{{ $vBaru->kode }}">
                                                <button type="submit" class="pemilik-btn-sm">
                                                    Klaim {{ $vBaru->kode }} (-{{ $vBaru->diskon_persen }}%)
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </section>

                        <section class="pemilik-card">
                            <div class="pemilik-card-header">
                                <div>
                                    <h2>Progres Hadiah Loyalitas</h2>
                                    <p>Selesaikan {{ $loyalitas['target'] }}x transaksi pelayanan lunas &amp; selesai untuk mendapatkan voucher.</p>
                                </div>
                                @if ($loyalitas['voucher'])
                                    <span class="pemilik-badge is-tersedia">Diskon {{ $loyalitas['voucher']->diskon_persen }}%</span>
                                @endif
                            </div>

                            <div class="voucher-loyalty-box">
                                <div class="voucher-loyalty-head">
                                    <strong>Progres Saat Ini: {{ $loyalitas['progres'] }} / {{ $loyalitas['target'] }} transaksi</strong>
                                    <span>Total selesai: {{ $loyalitas['jumlah_transaksi'] }} transaksi</span>
                                </div>
                                <div class="voucher-progress-track">
                                    <div class="voucher-progress-fill" style="width: {{ $loyalitas['persen'] }}%;"></div>
                                </div>
                                <p class="voucher-loyalty-note">
                                    @if ($loyalitas['jumlah_transaksi'] > 0 && $loyalitas['jumlah_transaksi'] % $loyalitas['target'] === 0)
                                        Selamat! Anda baru saja mencapai target {{ $loyalitas['target'] }}x transaksi. Cek voucher hadiah di dompet Anda di bawah, dan transaksi berikutnya mulai hitungan siklus baru.
                                    @else
                                        Butuh {{ $loyalitas['sisa'] }} transaksi pelayanan berbayar selesai &amp; lunas lagi untuk menerima voucher berikutnya.
                                    @endif
                                </p>
                            </div>
                        </section>
                    </div>

                    <section class="pemilik-card pemilik-section-margin">
                        <div class="pemilik-card-header">
                            <div>
                                <h2>Dompet Voucher Saya</h2>
                                <p>Voucher yang sudah Anda miliki dan dapat langsung dipilih saat melakukan pembayaran antrean.</p>
                            </div>
                            <a href="{{ route('pemilik.pemesanan.index') }}" class="pemilik-btn-sm">
                                Ke Pemesanan &amp; Bayar
                            </a>
                        </div>

                        @if ($userVouchers->isEmpty())
                            <div class="pemilik-empty">
                                <div class="pemilik-empty-icon"><i class="fa-solid fa-ticket"></i></div>
                                <h3>Belum Ada Voucher di Dompet</h3>
                                <p>Redeem kode voucher di atas atau selesaikan {{ $loyalitas['target'] }}x transaksi pelayanan untuk mendapatkan voucher diskon.</p>
                            </div>
                        @else
                            <div class="voucher-wallet-grid">
                                @foreach ($userVouchers as $uv)
                                    @php
                                        $v = $uv->voucher;
                                        $badgeCls = match ($uv->status) {
                                            \App\Models\UserVoucher::STATUS_TERSEDIA => 'is-tersedia',
                                            \App\Models\UserVoucher::STATUS_TERPAKAI => 'is-neutral',
                                            default => 'is-menunggu',
                                        };
                                        $statusText = match ($uv->status) {
                                            \App\Models\UserVoucher::STATUS_TERSEDIA => 'Tersedia',
                                            \App\Models\UserVoucher::STATUS_TERPAKAI => 'Sudah Dipakai',
                                            default => 'Kedaluwarsa',
                                        };
                                    @endphp
                                    <div class="voucher-ticket-card {{ $uv->status !== \App\Models\UserVoucher::STATUS_TERSEDIA ? 'is-used' : '' }}">
                                        <div class="voucher-ticket-top">
                                            <span class="voucher-discount-tag">-{{ $v?->diskon_persen ?? 0 }}%</span>
                                            <span class="pemilik-badge {{ $badgeCls }}">{{ $statusText }}</span>
                                        </div>
                                        <h3>{{ $v?->nama ?? 'Voucher KAWWAN' }}</h3>
                                        <p>{{ $v?->deskripsi ?: 'Gunakan saat membayar layanan pada menu Pemesanan Antrean.' }}</p>
                                        <div class="voucher-ticket-meta">
                                            <span class="voucher-code-pill">{{ $uv->kode_unik }}</span>
                                            @if ($v?->maksimal_diskon)
                                                <small>Maks potongan Rp {{ number_format($v->maksimal_diskon, 0, ',', '.') }}</small>
                                            @endif
                                            @if ($v?->minimal_transaksi > 0)
                                                <small>Min. transaksi Rp {{ number_format($v->minimal_transaksi, 0, ',', '.') }}</small>
                                            @endif
                                            @if ($v?->berlaku_sampai)
                                                <small>Berlaku s.d. {{ $v->berlaku_sampai->format('d M Y') }}</small>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="pemilik-card pemilik-section-margin">
                        <div class="pemilik-card-header">
                            <div>
                                <h2>Promo Pembayaran Bank &amp; Umum Aktif</h2>
                                <p>Pilih metode pembayaran yang sesuai di modal pembayaran lalu terapkan kode promo berikut.</p>
                            </div>
                        </div>

                        @if ($promoAktif->isEmpty())
                            <div class="pemilik-empty">
                                <h3>Belum Ada Promo Bank / Umum Aktif</h3>
                                <p>Promo transfer bank dan kode promo umum dari admin akan tampil di sini.</p>
                            </div>
                        @else
                            <div class="voucher-wallet-grid">
                                @foreach ($promoAktif as $promo)
                                    <div class="voucher-ticket-card">
                                        <div class="voucher-ticket-top">
                                            <span class="voucher-discount-tag">-{{ $promo->diskon_persen }}%</span>
                                            <span class="pemilik-badge is-dikonfirmasi">{{ $promo->tipe_label }}</span>
                                        </div>
                                        <h3>{{ $promo->nama }}</h3>
                                        <p>{{ $promo->deskripsi ?: 'Berlaku langsung saat pembayaran sesuai syarat metode.' }}</p>
                                        <div class="voucher-ticket-meta">
                                            <span class="voucher-code-pill">{{ $promo->kode }}</span>
                                            @if ($promo->tipe === \App\Models\Voucher::TIPE_METODE_PEMBAYARAN && !empty($promo->metode_labels))
                                                <small>Metode: {{ implode(', ', $promo->metode_labels) }}</small>
                                            @endif
                                            @if ($promo->maksimal_diskon)
                                                <small>Maks potongan Rp {{ number_format($promo->maksimal_diskon, 0, ',', '.') }}</small>
                                            @endif
                                            @if ($promo->minimal_transaksi > 0)
                                                <small>Min. transaksi Rp {{ number_format($promo->minimal_transaksi, 0, ',', '.') }}</small>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                </div>
            </main>
        </div>
    </div>

</body>
</html>
