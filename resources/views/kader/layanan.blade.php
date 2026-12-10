<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $currentMode === 'create' ? 'Tambah Layanan' : ($currentMode === 'edit' ? 'Edit Layanan' : 'Layanan & Harga') }} — KAWWAN Kader</title>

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
                    Booking & Pembayaran
                </a>
                <a href="{{ route('kader.layanan.index') }}" class="{{ request()->routeIs('kader.layanan.*') ? 'active' : '' }}">
                    Layanan & Harga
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
                        <h2>{{ $currentMode === 'create' ? 'Tambah Layanan' : ($currentMode === 'edit' ? 'Edit Layanan' : 'Pengelolaan Tarif Pelayanan') }}</h2>
                        <p class="topbar-sub">Atur jenis pelayanan, tarif, durasi, dan dokter yang menangani layanan kesehatan hewan.</p>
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
@if ($currentMode === 'create' || $currentMode === 'edit')
    @php
        $isEdit = $currentMode === 'edit';
        $dokterTerpilih = old(
            'dokter_ids',
            $isEdit ? $layanan->dokter->pluck('id')->toArray() : []
        );
    @endphp

    <div class="form-layanan">

        <h1>{{ $isEdit ? 'Edit' : 'Tambah' }} <span>Layanan</span></h1>
        <p>{{ $isEdit ? 'Perbarui informasi, harga, dan dokter yang menangani layanan.' : 'Masukkan informasi, harga, dan dokter yang menangani layanan baru.' }}</p>

        <form action="{{ $isEdit ? route('kader.layanan.update', $layanan) : route('kader.layanan.store') }}" method="POST">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-group">
                <label>Nama Layanan *</label>
                <input
                    type="text"
                    name="nama"
                    value="{{ old('nama', $isEdit ? $layanan->nama : '') }}"
                    placeholder="Contoh: Pemeriksaan Umum"
                    required
                >
                @error('nama')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea
                    name="deskripsi"
                    rows="4"
                    placeholder="Jelaskan layanan yang diberikan"
                >{{ old('deskripsi', $isEdit ? $layanan->deskripsi : '') }}</textarea>
                @error('deskripsi')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Harga Layanan (Rp) *</label>
                <input
                    type="number"
                    name="biaya"
                    min="0"
                    value="{{ old('biaya', $isEdit ? $layanan->biaya : 0) }}"
                    required
                >
                <div class="form-hint">Masukkan 0 jika layanan diberikan secara gratis.</div>
                @error('biaya')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Durasi Pelayanan (menit)</label>
                <input
                    type="number"
                    name="durasi_menit"
                    min="1"
                    value="{{ old('durasi_menit', $isEdit ? $layanan->durasi_menit : '') }}"
                    placeholder="Contoh: 30"
                >
                @error('durasi_menit')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Dokter yang Menangani *</label>

                <div class="dokter-list">
                    @forelse ($dokter as $item)
                        <label class="dokter-option">
                            <input
                                type="checkbox"
                                name="dokter_ids[]"
                                value="{{ $item->id }}"
                                {{ in_array($item->id, $dokterTerpilih) ? 'checked' : '' }}
                            >
                            <span>{{ $item->name }}</span>
                        </label>
                    @empty
                        <p class="form-error-inline">
                            Belum ada akun dokter yang terdaftar.
                        </p>
                    @endforelse
                </div>

                <div class="form-hint">
                    Pilih minimal satu dokter yang menangani layanan ini.
                </div>

                @error('dokter_ids')
                    <div class="form-error">{{ $message }}</div>
                @enderror

                @error('dokter_ids.*')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-actions">
                <button
                    type="submit"
                    class="form-btn form-primary"
                    {{ $dokter->isEmpty() ? 'disabled' : '' }}
                >
                    <i class="fa-solid fa-save"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' }}
                </button>

                <a
                    href="{{ route('kader.layanan.index') }}"
                    class="form-btn form-secondary"
                >
                    Kembali
                </a>
            </div>

        </form>

    </div>
@else
    <div class="layanan-page">

        @if (session('success'))
            <div class="layanan-alert">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="layanan-alert layanan-alert-error">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="layanan-panel">

            <div class="layanan-toolbar">
                <h2>Daftar Layanan</h2>

                <button type="button" class="layanan-btn" onclick="openTambahLayananModal()">
                    <i class="fa-solid fa-plus"></i>
                    Tambah Layanan
                </button>
            </div>

            <div class="layanan-table-wrap">
                <table class="layanan-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Layanan</th>
                            <th>Deskripsi</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>Dokter yang Menangani</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($layanan as $item)
                            <tr>
                                <td>{{ $layanan->firstItem() + $loop->index }}</td>

                                <td>
                                    <strong>{{ $item->nama }}</strong>
                                </td>

                                <td>{{ $item->deskripsi ?: '-' }}</td>

                                <td>
                                    @if ($item->biaya == 0)
                                        <span class="layanan-free">Gratis</span>
                                    @else
                                        Rp {{ number_format($item->biaya, 0, ',', '.') }}
                                    @endif
                                </td>

                                <td>
                                    {{ $item->durasi_menit ? $item->durasi_menit . ' menit' : '-' }}
                                </td>

                                <td>
                                    @if ($item->dokter->isNotEmpty())
                                        <div class="dokter-tags">
                                            @foreach ($item->dokter as $dokterItem)
                                                <span class="dokter-tag">
                                                    {{ $dokterItem->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="dokter-kosong">
                                            Belum ditentukan
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if ($item->aktif)
                                        <span class="layanan-badge layanan-aktif">Aktif</span>
                                    @else
                                        <span class="layanan-badge layanan-nonaktif">Nonaktif</span>
                                    @endif
                                </td>

                                <td>
                                    @php
                                        $layananPayload = [
                                            'id' => $item->id,
                                            'update_url' => route('kader.layanan.update', $item),
                                            'status_url' => route('kader.layanan.status', $item),
                                            'delete_url' => route('kader.layanan.destroy', $item),
                                            'nama' => $item->nama,
                                            'deskripsi' => $item->deskripsi,
                                            'biaya' => $item->biaya,
                                            'biaya_label' => $item->biaya == 0 ? 'Gratis' : 'Rp ' . number_format($item->biaya, 0, ',', '.'),
                                            'durasi_menit' => $item->durasi_menit,
                                            'durasi_label' => $item->durasi_menit ? $item->durasi_menit . ' menit' : '-',
                                            'aktif' => (bool) $item->aktif,
                                            'dokter_names' => $item->dokter->pluck('name')->values()->all(),
                                            'dokter_ids' => $item->dokter->pluck('id')->values()->all(),
                                        ];
                                    @endphp
                                    <div class="booking-actions">
                                        <button type="button"
                                                class="booking-action-btn booking-action-pay"
                                                onclick="openDetailLayananKaderModal(this)"
                                                data-layanan='@json($layananPayload)'>
                                            <i class="fa-solid fa-eye"></i>
                                            Detail
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="layanan-empty">
                                    Belum ada layanan yang ditambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="kader-pagination-wrap">
                {{ $layanan->links() }}
            </div>

        </div>
    </div>

    {{-- Modal Popup Detail & Aksi Layanan Kader --}}
    <div id="modalDetailLayananKader" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailLayananKaderModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Layanan</span></h2>
                    <p>Informasi tarif pelayanan, durasi, dokter yang menangani, dan tindakan layanan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailLayananKaderModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-stethoscope"></i> Informasi Layanan</h3>
                    <span id="dlStatusBadge" class="layanan-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Nama Layanan</small>
                        <strong id="dlNama">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Tarif / Harga</small>
                        <strong id="dlHarga">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Durasi Pelayanan</small>
                        <strong id="dlDurasi">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Dokter yang Menangani</small>
                        <strong id="dlDokter">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Deskripsi Layanan</small>
                        <strong id="dlDeskripsi">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan Layanan</h3>
                </div>
                <div class="kader-status-actions">
                    <button type="button" class="kader-modal-btn is-primary" id="dlEditBtn">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Edit Layanan</span>
                    </button>

                    <form id="dlStatusForm" method="POST" action="">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="kader-modal-btn is-warning" id="dlStatusBtn">
                            <i class="fa-solid fa-power-off"></i>
                            <span>Nonaktifkan Layanan</span>
                        </button>
                    </form>

                    <form id="dlDeleteForm"
                          method="POST"
                          action=""
                          data-confirm="Yakin ingin menghapus layanan ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="kader-modal-btn is-danger-outline" id="dlDeleteBtn">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Hapus Layanan</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Popup Tambah / Edit Layanan Kader --}}
    <div id="modalLayananKader"
         class="pemilik-modal"
         role="dialog"
         aria-modal="true"
         aria-hidden="true"
         data-store-url="{{ route('kader.layanan.store') }}">
        <div class="pemilik-modal-overlay" onclick="closeLayananKaderModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2 id="modalLayananKaderTitle">Tambah <span>Layanan</span></h2>
                    <p id="modalLayananKaderDesc">Masukkan informasi, harga, dan dokter yang menangani layanan baru.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeLayananKaderModal()" aria-label="Tutup">&times;</button>
            </div>

            <form id="formLayananKaderModal" method="POST" action="{{ route('kader.layanan.store') }}" class="pemilik-simple-form">
                @csrf
                <input type="hidden" name="_method" id="modalLayananMethod" value="POST">

                <div class="pemilik-form-group">
                    <label for="mlNama">Nama Layanan *</label>
                    <input type="text" id="mlNama" name="nama" placeholder="Contoh: Pemeriksaan Umum" required>
                </div>

                <div class="pemilik-form-group">
                    <label for="mlDeskripsi">Deskripsi</label>
                    <textarea id="mlDeskripsi" name="deskripsi" rows="3" placeholder="Jelaskan layanan yang diberikan"></textarea>
                </div>

                <div class="pemilik-form-grid-2">
                    <div class="pemilik-form-group">
                        <label for="mlBiaya">Harga Layanan (Rp) *</label>
                        <input type="number" id="mlBiaya" name="biaya" min="0" value="0" required>
                    </div>

                    <div class="pemilik-form-group">
                        <label for="mlDurasi">Durasi (menit)</label>
                        <input type="number" id="mlDurasi" name="durasi_menit" min="1" placeholder="Contoh: 30">
                    </div>
                </div>

                <div class="pemilik-form-group">
                    <label>Dokter yang Menangani *</label>
                    <div class="dokter-list" id="mlDokterList">
                        @forelse ($dokter ?? [] as $itemDok)
                            <label class="dokter-option">
                                <input type="checkbox" name="dokter_ids[]" value="{{ $itemDok->id }}">
                                <span>{{ $itemDok->name }}</span>
                            </label>
                        @empty
                            <p class="form-error-inline">Belum ada akun dokter yang terdaftar.</p>
                        @endforelse
                    </div>
                </div>

                <div class="pemilik-form-actions pay-modal-actions">
                    <button type="submit" class="pemilik-btn pemilik-btn-primary" id="modalLayananSubmitBtn">
                        <i class="fa-solid fa-save"></i>
                        <span>Simpan Layanan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
            </main>
        </div>

    </div>

</body>
</html>