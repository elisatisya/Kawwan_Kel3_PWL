<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Voucher — KAWWAN Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body>
    <div class="kawwan-toast-container" id="kawwanToastContainer"></div>

    <div class="kawwan-dialog-backdrop" id="kawwanConfirmBackdrop">
        <div class="kawwan-dialog type-primary" id="kawwanConfirmDialog">
            <div class="kawwan-dialog-header">
                <span class="kawwan-dialog-tag" id="kawwanConfirmTag">Konfirmasi</span>
                <h3 class="kawwan-dialog-title" id="kawwanConfirmTitle">Konfirmasi Tindakan</h3>
                <button type="button" class="pemilik-modal-close kawwan-dialog-close" id="kawwanConfirmCancelBtn" title="Tutup" aria-label="Tutup">&times;</button>
            </div>
            <div class="kawwan-dialog-body">
                <p class="kawwan-dialog-desc" id="kawwanConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                <div class="kawwan-dialog-box" id="kawwanConfirmDetail" style="display: none;"></div>
            </div>
            <div class="kawwan-dialog-actions">
                <button type="button" class="btn btn-primary btn-sm" id="kawwanConfirmOkBtn">Lanjutkan</button>
            </div>
        </div>
    </div>

    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button class="admin-menu-toggle" id="adminMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="topbar-title-group">
                        <h2>Kelola Voucher</h2>
                        <p class="topbar-sub">Atur promo pengguna baru, hadiah loyalitas 3x transaksi, dan diskon transfer bank.</p>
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
                @if (session('error'))
                    <div class="pemilik-alert is-error" style="margin-bottom: 16px;">
                        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="pemilik-alert is-error" style="margin-bottom: 16px;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="admin-stats">
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-tags"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Total Voucher</span>
                            <span class="admin-stat-value">{{ $stat['total'] }}</span>
                            <span class="admin-stat-sub">Semua program promo</span>
                        </div>
                    </div>
                    <div class="admin-stat-card is-highlight">
                        <div class="admin-stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Voucher Aktif</span>
                            <span class="admin-stat-value text-orange">{{ $stat['aktif'] }}</span>
                            <span class="admin-stat-sub">Tampil saat pembayaran pemilik</span>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-wallet"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Diklaim Pemilik</span>
                            <span class="admin-stat-value">{{ $stat['total_klaim'] }}</span>
                            <span class="admin-stat-sub">Masuk dompet pengguna</span>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-receipt"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Total Digunakan</span>
                            <span class="admin-stat-value">{{ $stat['total_terpakai'] }}</span>
                            <span class="admin-stat-sub">Transaksi memakai diskon</span>
                        </div>
                    </div>
                </div>

                <section class="admin-card verif-card">
                    <div class="verif-card-head">
                        <div>
                            <h3>Daftar Program Voucher</h3>
                            <p>Kelola kode voucher, persentase diskon, kuota, dan syarat khusus transaksi.</p>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="openTambahVoucherModal()">
                            <i class="fa-solid fa-plus"></i> Tambah Voucher
                        </button>
                    </div>

                    <form method="GET" action="{{ route('admin.voucher.index') }}" class="admin-search-toolbar">
                        <div class="toolbar-search-input">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama voucher..." class="form-control">
                        </div>
                        <div class="toolbar-filter-select">
                            <select name="tipe" class="form-control" onchange="this.form.submit()">
                                <option value="semua" {{ $tipeFilter === 'semua' ? 'selected' : '' }}>Semua Tipe</option>
                                @foreach (\App\Models\Voucher::LABEL_TIPE as $kodeTipe => $labelTipe)
                                    <option value="{{ $kodeTipe }}" {{ $tipeFilter === $kodeTipe ? 'selected' : '' }}>{{ $labelTipe }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="toolbar-filter-select">
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                                <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="nonaktif" {{ $statusFilter === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        <a href="{{ route('admin.voucher.index') }}" class="booking-btn booking-btn-reset-icon" title="Reset Filter" aria-label="Reset Filter">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </form>

                    @if ($voucherList->isEmpty())
                        <div class="admin-empty-state">
                            <div class="admin-empty-icon"><i class="fa-solid fa-tags"></i></div>
                            <h4>Belum Ada Voucher</h4>
                            <p>Tambahkan voucher pengguna baru, hadiah 3x transaksi, atau promo bank agar pemilik hewan dapat memakainya saat pembayaran.</p>
                        </div>
                    @else
                        <div class="admin-table-wrap">
                            <table class="admin-table verif-table">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama &amp; Tipe</th>
                                        <th>Diskon &amp; Syarat</th>
                                        <th>Kuota</th>
                                        <th>Periode</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($voucherList as $v)
                                        @php
                                            $syaratRingkas = match ($v->tipe) {
                                                \App\Models\Voucher::TIPE_PENGGUNA_BARU => 'Khusus transaksi berbayar pertama',
                                                \App\Models\Voucher::TIPE_LOYALITAS => ($v->syarat_jumlah_transaksi ?? 3) . 'x transaksi selesai' . ($v->berulang ? ' (berulang)' : ' (1x)'),
                                                \App\Models\Voucher::TIPE_METODE_PEMBAYARAN => implode(', ', $v->metode_labels),
                                                default => $v->maksimal_pakai_per_user
                                                    ? 'Berlaku untuk umum (maks ' . $v->maksimal_pakai_per_user . 'x / akun)'
                                                    : 'Berlaku untuk umum (1x per akun)',
                                            };
                                            $batasUserLabel = $v->maksimal_pakai_per_user
                                                ? $v->maksimal_pakai_per_user . 'x per akun'
                                                : ($v->tipe === \App\Models\Voucher::TIPE_PENGGUNA_BARU ? '1x (pengguna baru)' : ($v->tipe === \App\Models\Voucher::TIPE_UMUM ? '1x per akun (default)' : 'Tidak dibatasi per akun'));
                                            $periodeLabel = ($v->berlaku_mulai || $v->berlaku_sampai)
                                                ? ($v->berlaku_mulai?->format('d M Y') ?? 'Sekarang') . ' - ' . ($v->berlaku_sampai?->format('d M Y') ?? 'Seterusnya')
                                                : 'Tanpa batas waktu';
                                            $voucherPayload = [
                                                'id' => $v->id,
                                                'kode' => $v->kode,
                                                'nama' => $v->nama,
                                                'deskripsi' => $v->deskripsi ?? '',
                                                'tipe' => $v->tipe,
                                                'tipe_label' => $v->tipe_label,
                                                'diskon_persen' => $v->diskon_persen,
                                                'diskon_label' => $v->diskon_persen . '%' . ($v->maksimal_diskon ? ' (Maks Rp ' . number_format($v->maksimal_diskon, 0, ',', '.') . ')' : ''),
                                                'maksimal_diskon' => $v->maksimal_diskon,
                                                'minimal_transaksi' => $v->minimal_transaksi,
                                                'minimal_label' => $v->minimal_transaksi > 0 ? 'Rp ' . number_format($v->minimal_transaksi, 0, ',', '.') : 'Tidak ada',
                                                'syarat_jumlah_transaksi' => $v->syarat_jumlah_transaksi,
                                                'berulang' => (bool) $v->berulang,
                                                'syarat_metode_pembayaran' => $v->syarat_metode_pembayaran ?? [],
                                                'syarat_label' => $syaratRingkas,
                                                'kuota' => $v->kuota,
                                                'maksimal_pakai_per_user' => $v->maksimal_pakai_per_user,
                                                'batas_user_label' => $batasUserLabel,
                                                'terpakai' => $v->terpakai,
                                                'kuota_label' => $v->terpakai . ' / ' . ($v->kuota ?? 'Tanpa batas'),
                                                'klaim_label' => $v->user_vouchers_count . ' diklaim (' . $v->user_vouchers_tersedia_count . ' belum dipakai)',
                                                'berlaku_mulai' => $v->berlaku_mulai?->format('Y-m-d') ?? '',
                                                'berlaku_sampai' => $v->berlaku_sampai?->format('Y-m-d') ?? '',
                                                'periode_label' => $periodeLabel,
                                                'aktif' => (bool) $v->aktif,
                                                'status_label' => $v->aktif ? 'Aktif' : 'Nonaktif',
                                                'update_url' => route('admin.voucher.update', $v),
                                                'toggle_url' => route('admin.voucher.status', $v),
                                                'delete_url' => route('admin.voucher.destroy', $v),
                                                'maksimal_pakai_per_user' => $v->maksimal_pakai_per_user,
                                            ];
                                        @endphp
                                        <tr>
                                            <td><span class="voucher-code-pill">{{ $v->kode }}</span></td>
                                            <td>
                                                <strong>{{ $v->nama }}</strong>
                                                <small class="text-muted d-block">{{ $v->tipe_label }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $v->diskon_persen }}%</strong>
                                                @if ($v->maksimal_diskon)
                                                    <span class="text-muted">(Maks Rp {{ number_format($v->maksimal_diskon, 0, ',', '.') }})</span>
                                                @endif
                                                <small class="text-muted d-block">{{ $syaratRingkas }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $v->terpakai }} / {{ $v->kuota ?? '∞' }}</strong>
                                                <small class="text-muted d-block">{{ $batasUserLabel }}</small>
                                            </td>
                                            <td>{{ $periodeLabel }}</td>
                                            <td>
                                                <span class="admin-status-badge {{ $v->aktif ? 'is-aktif' : 'is-ditolak' }}">
                                                    {{ $v->aktif ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="booking-actions">
                                                    <button type="button"
                                                            class="booking-action-btn booking-action-pay"
                                                            onclick="openDetailVoucherAdminModal(this)"
                                                            data-voucher='@json($voucherPayload)'>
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
                            {{ $voucherList->links() }}
                        </div>
                    @endif
                </section>
            </main>
        </div>
    </div>

    @php
        $editVoucherId = session('edit_voucher_id');
        $isEditVoucherError = $errors->any() && $editVoucherId;
    @endphp

    <div id="modalDetailVoucherAdmin" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailVoucherAdminModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Voucher</span></h2>
                    <p>Informasi kode voucher, ketentuan promo, dan aksi pengelolaan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailVoucherAdminModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-tags"></i> Informasi Voucher</h3>
                    <span id="dvaStatusBadge" class="admin-status-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Kode Voucher</small>
                        <strong id="dvaKode">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Tipe Promo</small>
                        <strong id="dvaTipe">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Nama Voucher</small>
                        <strong id="dvaNama">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Diskon</small>
                        <strong id="dvaDiskon">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Minimal Transaksi</small>
                        <strong id="dvaMinimal">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Kuota Terpakai</small>
                        <strong id="dvaKuota">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Batas per Pengguna</small>
                        <strong id="dvaBatasUser">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Sudah Dipakai Pemilik</small>
                        <strong id="dvaKlaim">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Masa Berlaku</small>
                        <strong id="dvaPeriode">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Aturan / Ketentuan</small>
                        <strong id="dvaSyarat">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Deskripsi</small>
                        <strong id="dvaDeskripsi">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan Voucher</h3>
                </div>
                <div class="kader-status-actions">
                    <button type="button" class="kader-modal-btn is-primary" id="dvaEditBtn">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Edit Voucher</span>
                    </button>

                    <form id="dvaToggleForm" method="POST" action="">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="kader-modal-btn is-warning" id="dvaToggleBtn">
                            <i class="fa-solid fa-power-off"></i>
                            <span id="dvaToggleText">Nonaktifkan</span>
                        </button>
                    </form>

                    <form id="dvaDeleteForm"
                          method="POST"
                          action=""
                          data-confirm="Yakin ingin menghapus voucher ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="kader-modal-btn is-danger-outline">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Hapus Voucher</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="modalVoucherForm" class="pemilik-modal {{ $errors->any() ? 'is-open' : '' }}" role="dialog" aria-modal="true">
        <div class="pemilik-modal-overlay" onclick="closeVoucherModal()"></div>
        <div class="pemilik-modal-dialog pay-modal-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2 id="modalVoucherTitle">{{ $isEditVoucherError ? 'Edit Voucher' : 'Tambah Voucher Baru' }}</h2>
                    <p id="modalVoucherDesc">{{ $isEditVoucherError ? 'Perbarui aturan, diskon, atau periode voucher.' : 'Buat kode voucher untuk pengguna baru, loyalitas 3x transaksi, atau bank.' }}</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeVoucherModal()" aria-label="Tutup">&times;</button>
            </div>

            @if ($errors->any())
                <div class="pemilik-alert is-error" style="margin-bottom: 12px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="formVoucherModal"
                  method="POST"
                  action="{{ $isEditVoucherError ? route('admin.voucher.update', $editVoucherId) : route('admin.voucher.store') }}"
                  class="pemilik-simple-form">
                @csrf
                <input type="hidden" name="_method" id="voucherFormMethod" value="{{ $isEditVoucherError ? 'PUT' : 'POST' }}">

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="vKode">Kode Voucher *</label>
                        <input type="text" id="vKode" name="kode" value="{{ old('kode') }}" maxlength="30" placeholder="Contoh: BARU20" style="text-transform: uppercase;" required>
                    </div>
                    <div class="pemilik-form-group">
                        <label for="vTipe">Tipe Voucher *</label>
                        <select id="vTipe" name="tipe" required onchange="syncVoucherTipeFields()">
                            @foreach (\App\Models\Voucher::LABEL_TIPE as $kodeTipe => $labelTipe)
                                <option value="{{ $kodeTipe }}" @selected(old('tipe', 'pengguna_baru') === $kodeTipe)>{{ $labelTipe }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pemilik-form-group">
                    <label for="vNama">Nama Voucher *</label>
                    <input type="text" id="vNama" name="nama" value="{{ old('nama') }}" maxlength="120" placeholder="Contoh: Voucher Pengguna Baru 20%" required>
                </div>

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="vDiskonPersen">Diskon (%) *</label>
                        <input type="number" id="vDiskonPersen" name="diskon_persen" value="{{ old('diskon_persen', 20) }}" min="1" max="100" required>
                    </div>
                    <div class="pemilik-form-group">
                        <label for="vMaksimalDiskon">Maksimal Diskon (Rp)</label>
                        <input type="number" id="vMaksimalDiskon" name="maksimal_diskon" value="{{ old('maksimal_diskon') }}" min="1" placeholder="Kosongkan jika tanpa batas">
                    </div>
                </div>

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="vMinimalTransaksi">Minimal Transaksi (Rp)</label>
                        <input type="number" id="vMinimalTransaksi" name="minimal_transaksi" value="{{ old('minimal_transaksi', 0) }}" min="0">
                    </div>
                    <div class="pemilik-form-group">
                        <label for="vKuota">Kuota Total (Semua Pengguna)</label>
                        <input type="number" id="vKuota" name="kuota" value="{{ old('kuota') }}" min="1" placeholder="Kosongkan jika tak terbatas">
                    </div>
                </div>

                <div class="pemilik-form-group">
                    <label for="vMaksPerUser">Batas Pemakaian per Pengguna (Opsional)</label>
                    <input type="number" id="vMaksPerUser" name="maksimal_pakai_per_user" value="{{ old('maksimal_pakai_per_user') }}" min="1" placeholder="Contoh: 3 (kosongkan jika mengikuti aturan default tipe voucher)">
                </div>

                <div id="voucherLoyalitasGroup" class="voucher-conditional-box" hidden>
                    <div class="pemilik-form-group">
                        <label for="vSyaratJumlah">Jumlah Transaksi Selesai &amp; Lunas untuk Dapat Voucher *</label>
                        <input type="number" id="vSyaratJumlah" name="syarat_jumlah_transaksi" value="{{ old('syarat_jumlah_transaksi', 3) }}" min="1" max="100">
                    </div>
                    <label class="voucher-checkbox-inline">
                        <input type="hidden" name="berulang" value="0">
                        <input type="checkbox" id="vBerulang" name="berulang" value="1" @checked(old('berulang', true))>
                        <span>Berikan berulang setiap kelipatan transaksi (3x, 6x, 9x, ...)</span>
                    </label>
                </div>

                <div id="voucherMetodeGroup" class="voucher-conditional-box" hidden>
                    <label class="voucher-conditional-title">Pilih Metode Pembayaran / Bank yang Berlaku *</label>
                    <div class="voucher-method-grid">
                        @php
                            $oldMetodes = old('syarat_metode_pembayaran', []);
                        @endphp
                        @foreach (\App\Models\Voucher::METODE_PEMBAYARAN as $kodeMetode => $labelMetode)
                            <label class="voucher-method-item">
                                <input type="checkbox"
                                       class="v-metode-checkbox"
                                       name="syarat_metode_pembayaran[]"
                                       value="{{ $kodeMetode }}"
                                       @checked(in_array($kodeMetode, $oldMetodes, true))>
                                <span>{{ $labelMetode }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="vBerlakuMulai">Berlaku Mulai</label>
                        <input type="date" id="vBerlakuMulai" name="berlaku_mulai" value="{{ old('berlaku_mulai') }}">
                    </div>
                    <div class="pemilik-form-group">
                        <label for="vBerlakuSampai">Berlaku Sampai</label>
                        <input type="date" id="vBerlakuSampai" name="berlaku_sampai" value="{{ old('berlaku_sampai') }}">
                    </div>
                </div>

                <div class="pemilik-form-group">
                    <label for="vDeskripsi">Deskripsi (Opsional)</label>
                    <textarea id="vDeskripsi" name="deskripsi" rows="2" maxlength="500" placeholder="Keterangan singkat promo untuk pemilik hewan...">{{ old('deskripsi') }}</textarea>
                </div>

                <label class="voucher-checkbox-inline">
                    <input type="hidden" name="aktif" value="0">
                    <input type="checkbox" id="vAktif" name="aktif" value="1" @checked(old('aktif', true))>
                    <span>Aktifkan voucher ini sekarang</span>
                </label>

                <div class="pemilik-form-actions" style="justify-content: flex-end; margin-top: 6px;">
                    <button type="submit" class="btn btn-primary btn-sm" id="voucherSubmitBtn">{{ $isEditVoucherError ? 'Simpan Perubahan' : 'Simpan Voucher' }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function syncVoucherTipeFields() {
            const tipe = document.getElementById('vTipe')?.value || '';
            const loyalGroup = document.getElementById('voucherLoyalitasGroup');
            const metodeGroup = document.getElementById('voucherMetodeGroup');
            const syaratJumlah = document.getElementById('vSyaratJumlah');

            if (loyalGroup) {
                const isLoyal = tipe === 'loyalitas_transaksi';
                loyalGroup.hidden = !isLoyal;
                if (syaratJumlah) {
                    syaratJumlah.required = isLoyal;
                }
            }

            if (metodeGroup) {
                metodeGroup.hidden = tipe !== 'metode_pembayaran';
            }
        }

        function openTambahVoucherModal() {
            const modal = document.getElementById('modalVoucherForm');
            const form = document.getElementById('formVoucherModal');
            document.getElementById('modalVoucherTitle').textContent = 'Tambah Voucher Baru';
            document.getElementById('modalVoucherDesc').textContent = 'Buat kode voucher untuk pengguna baru, loyalitas 3x transaksi, atau bank.';
            document.getElementById('voucherSubmitBtn').textContent = 'Simpan Voucher';
            form.action = "{{ route('admin.voucher.store') }}";
            document.getElementById('voucherFormMethod').value = 'POST';
            document.getElementById('vKode').value = '';
            document.getElementById('vNama').value = '';
            document.getElementById('vTipe').value = 'pengguna_baru';
            document.getElementById('vDiskonPersen').value = '20';
            document.getElementById('vMaksimalDiskon').value = '';
            document.getElementById('vMinimalTransaksi').value = '0';
            document.getElementById('vKuota').value = '';
            document.getElementById('vMaksPerUser').value = '';
            document.getElementById('vSyaratJumlah').value = '3';
            document.getElementById('vBerulang').checked = true;
            document.getElementById('vBerlakuMulai').value = '';
            document.getElementById('vBerlakuSampai').value = '';
            document.getElementById('vDeskripsi').value = '';
            document.getElementById('vAktif').checked = true;
            document.querySelectorAll('.v-metode-checkbox').forEach((cb) => {
                cb.checked = false;
            });
            syncVoucherTipeFields();
            modal.classList.add('is-open');
        }

        function openEditVoucherModal(data) {
            const modal = document.getElementById('modalVoucherForm');
            const form = document.getElementById('formVoucherModal');
            document.getElementById('modalVoucherTitle').textContent = 'Edit Voucher';
            document.getElementById('modalVoucherDesc').textContent = 'Perbarui aturan, diskon, atau periode voucher.';
            document.getElementById('voucherSubmitBtn').textContent = 'Simpan Perubahan';
            form.action = data.update_url || '';
            document.getElementById('voucherFormMethod').value = 'PUT';
            document.getElementById('vKode').value = data.kode || '';
            document.getElementById('vNama').value = data.nama || '';
            document.getElementById('vTipe').value = data.tipe || 'pengguna_baru';
            document.getElementById('vDiskonPersen').value = data.diskon_persen || '20';
            document.getElementById('vMaksimalDiskon').value = data.maksimal_diskon !== null ? data.maksimal_diskon : '';
            document.getElementById('vMinimalTransaksi').value = data.minimal_transaksi ?? 0;
            document.getElementById('vKuota').value = data.kuota !== null ? data.kuota : '';
            document.getElementById('vMaksPerUser').value = data.maksimal_pakai_per_user !== null && data.maksimal_pakai_per_user !== undefined ? data.maksimal_pakai_per_user : '';
            document.getElementById('vSyaratJumlah').value = data.syarat_jumlah_transaksi || '3';
            document.getElementById('vBerulang').checked = Boolean(data.berulang);
            document.getElementById('vBerlakuMulai').value = data.berlaku_mulai || '';
            document.getElementById('vBerlakuSampai').value = data.berlaku_sampai || '';
            document.getElementById('vDeskripsi').value = data.deskripsi || '';
            document.getElementById('vAktif').checked = Boolean(data.aktif);

            const selectedMetodes = Array.isArray(data.syarat_metode_pembayaran) ? data.syarat_metode_pembayaran : [];
            document.querySelectorAll('.v-metode-checkbox').forEach((cb) => {
                cb.checked = selectedMetodes.includes(cb.value);
            });

            syncVoucherTipeFields();
            modal.classList.add('is-open');
        }

        function closeVoucherModal() {
            document.getElementById('modalVoucherForm')?.classList.remove('is-open');
        }

        function openDetailVoucherAdminModal(triggerBtn) {
            let data = null;
            try {
                data = JSON.parse(triggerBtn.getAttribute('data-voucher') || '{}');
            } catch {
                return;
            }

            const badge = document.getElementById('dvaStatusBadge');
            if (badge) {
                badge.textContent = data.status_label || '-';
                badge.className = 'admin-status-badge ' + (data.aktif ? 'is-aktif' : 'is-ditolak');
            }

            document.getElementById('dvaKode').textContent = data.kode || '-';
            document.getElementById('dvaTipe').textContent = data.tipe_label || '-';
            document.getElementById('dvaNama').textContent = data.nama || '-';
            document.getElementById('dvaDiskon').textContent = data.diskon_label || '-';
            document.getElementById('dvaMinimal').textContent = data.minimal_label || '-';
            document.getElementById('dvaKuota').textContent = data.kuota_label || '-';
            document.getElementById('dvaBatasUser').textContent = data.batas_user_label || '-';
            document.getElementById('dvaKlaim').textContent = data.klaim_label || '-';
            document.getElementById('dvaPeriode').textContent = data.periode_label || '-';
            document.getElementById('dvaSyarat').textContent = data.syarat_label || '-';
            document.getElementById('dvaDeskripsi').textContent = data.deskripsi || '-';

            const editBtn = document.getElementById('dvaEditBtn');
            if (editBtn) {
                editBtn.onclick = () => {
                    closeDetailVoucherAdminModal();
                    openEditVoucherModal(data);
                };
            }

            const toggleForm = document.getElementById('dvaToggleForm');
            const toggleText = document.getElementById('dvaToggleText');
            if (toggleForm) {
                toggleForm.action = data.toggle_url || '';
            }
            if (toggleText) {
                toggleText.textContent = data.aktif ? 'Nonaktifkan Voucher' : 'Aktifkan Voucher';
            }

            const deleteForm = document.getElementById('dvaDeleteForm');
            if (deleteForm) {
                deleteForm.action = data.delete_url || '';
            }

            const modal = document.getElementById('modalDetailVoucherAdmin');
            if (modal) {
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeDetailVoucherAdminModal() {
            const modal = document.getElementById('modalDetailVoucherAdmin');
            if (modal) {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        }

        document.addEventListener('DOMContentLoaded', syncVoucherTipeFields);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeVoucherModal();
                closeDetailVoucherAdminModal();
            }
        });
    </script>
</body>
</html>
