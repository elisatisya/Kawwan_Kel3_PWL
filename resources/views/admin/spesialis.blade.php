<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Spesialis Dokter — KAWWAN Admin</title>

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
                        <h2>Kelola Spesialis Dokter</h2>
                        <p class="topbar-sub">Tambah, ubah, atau nonaktifkan bidang spesialisasi dokter yang dapat dipilih oleh beberapa dokter.</p>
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
                        <div class="admin-stat-icon"><i class="fa-solid fa-stethoscope"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Total Spesialis</span>
                            <span class="admin-stat-value">{{ $stat['total'] }}</span>
                            <span class="admin-stat-sub">Daftar bidang keahlian</span>
                        </div>
                    </div>
                    <div class="admin-stat-card is-highlight">
                        <div class="admin-stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Spesialis Aktif</span>
                            <span class="admin-stat-value text-orange">{{ $stat['aktif'] }}</span>
                            <span class="admin-stat-sub">Tersedia untuk dipilih dokter</span>
                        </div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon"><i class="fa-solid fa-user-doctor"></i></div>
                        <div class="admin-stat-body">
                            <span class="admin-stat-label">Dokter Terhubung</span>
                            <span class="admin-stat-value">{{ $stat['dokter_terhubung'] }}</span>
                            <span class="admin-stat-sub">Dokter sudah punya spesialis</span>
                        </div>
                    </div>
                </div>

                <section class="admin-card verif-card">
                    <div class="verif-card-head">
                        <div>
                            <h3>Daftar Spesialis Dokter Hewan</h3>
                            <p>Setiap spesialis dapat dipilih oleh beberapa dokter dan menyinkronkan layanan terkait secara otomatis.</p>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="openTambahSpesialisModal()">
                            <i class="fa-solid fa-plus"></i> Tambah Spesialis
                        </button>
                    </div>

                    <form method="GET" action="{{ route('admin.spesialis.index') }}" class="admin-search-toolbar">
                        <div class="toolbar-search-input">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau deskripsi spesialis..." class="form-control">
                        </div>
                        <div class="toolbar-filter-select">
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                                <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="nonaktif" {{ $statusFilter === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        <a href="{{ route('admin.spesialis.index') }}" class="booking-btn booking-btn-reset-icon" title="Reset Filter" aria-label="Reset Filter">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </form>

                    @if ($spesialisList->isEmpty())
                        <div class="admin-empty-state">
                            <div class="admin-empty-icon"><i class="fa-solid fa-stethoscope"></i></div>
                            <h4>Belum Ada Spesialis</h4>
                            <p>Tambahkan bidang spesialisasi dokter hewan agar dapat dipilih pada data dokter.</p>
                        </div>
                    @else
                        <div class="admin-table-wrap">
                            <table class="admin-table verif-table">
                                <thead>
                                    <tr>
                                        <th>Nama Spesialis</th>
                                        <th>Keyword Layanan</th>
                                        <th>Dokter Pengguna</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($spesialisList as $sp)
                                        @php
                                            $keywordsList = is_array($sp->keywords) ? $sp->keywords : [];
                                            $dokterNames = $sp->dokter->pluck('name')->values()->all();
                                            $payload = [
                                                'id' => $sp->id,
                                                'nama' => $sp->nama,
                                                'deskripsi' => $sp->deskripsi ?? '',
                                                'keywords_text' => implode(', ', $keywordsList),
                                                'dokter_count' => $sp->dokter_count,
                                                'dokter_names' => ! empty($dokterNames) ? implode(', ', $dokterNames) : 'Belum ada dokter',
                                                'aktif' => (bool) $sp->aktif,
                                                'status_label' => $sp->aktif ? 'Aktif' : 'Nonaktif',
                                                'update_url' => route('admin.spesialis.update', $sp),
                                                'toggle_url' => route('admin.spesialis.status', $sp),
                                                'delete_url' => route('admin.spesialis.destroy', $sp),
                                            ];
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $sp->nama }}</strong>
                                                @if ($sp->deskripsi)
                                                    <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($sp->deskripsi, 90) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if (! empty($keywordsList))
                                                    <span class="text-muted">{{ implode(', ', $keywordsList) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $sp->dokter_count }} Dokter</strong>
                                                @if (! empty($dokterNames))
                                                    <small class="text-muted d-block">{{ implode(', ', $dokterNames) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="admin-status-badge {{ $sp->aktif ? 'is-aktif' : 'is-ditolak' }}">
                                                    {{ $sp->aktif ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="booking-actions">
                                                    <button type="button"
                                                            class="booking-action-btn booking-action-pay"
                                                            onclick="openDetailSpesialisModal(this)"
                                                            data-spesialis='@json($payload)'>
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
                            {{ $spesialisList->links() }}
                        </div>
                    @endif
                </section>
            </main>
        </div>
    </div>

    @php
        $editSpesialisId = session('edit_spesialis_id');
        $isEditSpesialisError = $errors->any() && $editSpesialisId;
    @endphp

    <div id="modalDetailSpesialis" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeDetailSpesialisModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Detail <span>Spesialis</span></h2>
                    <p>Informasi bidang keahlian, kata kunci layanan, dokter pengguna, dan aksi pengelolaan.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeDetailSpesialisModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-stethoscope"></i> Informasi Spesialis</h3>
                    <span id="dspStatusBadge" class="admin-status-badge">-</span>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item is-full">
                        <small>Nama Spesialis</small>
                        <strong id="dspNama">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Deskripsi Penanganan</small>
                        <strong id="dspDeskripsi">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Keyword Sinkronisasi Layanan</small>
                        <strong id="dspKeywords">-</strong>
                    </div>
                    <div class="kader-detail-item is-full">
                        <small>Dokter yang Memilih Spesialis Ini</small>
                        <strong id="dspDokter">-</strong>
                    </div>
                </div>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-sliders"></i> Tindakan Spesialis</h3>
                </div>
                <div class="kader-status-actions">
                    <button type="button" class="kader-modal-btn is-primary" id="dspEditBtn">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Edit Spesialis</span>
                    </button>

                    <form id="dspToggleForm" method="POST" action="">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="kader-modal-btn is-warning" id="dspToggleBtn">
                            <i class="fa-solid fa-power-off"></i>
                            <span id="dspToggleText">Nonaktifkan</span>
                        </button>
                    </form>

                    <form id="dspDeleteForm"
                          method="POST"
                          action=""
                          data-confirm="Yakin ingin menghapus spesialis ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="kader-modal-btn is-danger-outline">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Hapus Spesialis</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="modalSpesialisForm" class="pemilik-modal {{ $errors->any() ? 'is-open' : '' }}" role="dialog" aria-modal="true">
        <div class="pemilik-modal-overlay" onclick="closeSpesialisModal()"></div>
        <div class="pemilik-modal-dialog pay-modal-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2 id="modalSpesialisTitle">{{ $isEditSpesialisError ? 'Edit Spesialis' : 'Tambah Spesialis Baru' }}</h2>
                    <p id="modalSpesialisDesc">{{ $isEditSpesialisError ? 'Perbarui nama, deskripsi, atau kata kunci layanan.' : 'Tambahkan bidang spesialisasi baru yang dapat dipilih oleh dokter hewan.' }}</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeSpesialisModal()" aria-label="Tutup">&times;</button>
            </div>

            @if ($errors->any())
                <div class="pemilik-alert is-error" style="margin-bottom: 12px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="formSpesialisModal"
                  method="POST"
                  action="{{ $isEditSpesialisError ? route('admin.spesialis.update', $editSpesialisId) : route('admin.spesialis.store') }}"
                  class="pemilik-simple-form">
                @csrf
                <input type="hidden" name="_method" id="spesialisFormMethod" value="{{ $isEditSpesialisError ? 'PUT' : 'POST' }}">

                <div class="pemilik-form-group">
                    <label for="spNama">Nama Spesialis *</label>
                    <input type="text" id="spNama" name="nama" value="{{ old('nama') }}" maxlength="120" placeholder="Contoh: Bedah (Veterinary Surgery)" required>
                </div>

                <div class="pemilik-form-group">
                    <label for="spDeskripsi">Deskripsi Penanganan (Opsional)</label>
                    <textarea id="spDeskripsi" name="deskripsi" rows="3" maxlength="500" placeholder="Jelaskan fokus penanganan bidang spesialisasi ini...">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="pemilik-form-group">
                    <label for="spKeywords">Kata Kunci Layanan (Pisahkan dengan koma)</label>
                    <input type="text" id="spKeywords" name="keywords_text" value="{{ old('keywords_text') }}" maxlength="300" placeholder="Contoh: steril, bedah, operasi">
                    <small class="text-muted">Digunakan untuk mencocokkan layanan di tabel layanan secara otomatis saat dokter memilih spesialis ini.</small>
                </div>

                <label class="voucher-checkbox-inline">
                    <input type="hidden" name="aktif" value="0">
                    <input type="checkbox" id="spAktif" name="aktif" value="1" @checked(old('aktif', true))>
                    <span>Aktifkan spesialis ini agar muncul di pilihan dokter</span>
                </label>

                <div class="pemilik-form-actions" style="justify-content: flex-end; margin-top: 6px;">
                    <button type="submit" class="btn btn-primary btn-sm" id="spesialisSubmitBtn">{{ $isEditSpesialisError ? 'Simpan Perubahan' : 'Simpan Spesialis' }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openTambahSpesialisModal() {
            const modal = document.getElementById('modalSpesialisForm');
            const form = document.getElementById('formSpesialisModal');
            document.getElementById('modalSpesialisTitle').textContent = 'Tambah Spesialis Baru';
            document.getElementById('modalSpesialisDesc').textContent = 'Tambahkan bidang spesialisasi baru yang dapat dipilih oleh dokter hewan.';
            document.getElementById('spesialisSubmitBtn').textContent = 'Simpan Spesialis';
            form.action = "{{ route('admin.spesialis.store') }}";
            document.getElementById('spesialisFormMethod').value = 'POST';
            document.getElementById('spNama').value = '';
            document.getElementById('spDeskripsi').value = '';
            document.getElementById('spKeywords').value = '';
            document.getElementById('spAktif').checked = true;
            modal.classList.add('is-open');
        }

        function openEditSpesialisModal(data) {
            const modal = document.getElementById('modalSpesialisForm');
            const form = document.getElementById('formSpesialisModal');
            document.getElementById('modalSpesialisTitle').textContent = 'Edit Spesialis';
            document.getElementById('modalSpesialisDesc').textContent = 'Perbarui nama, deskripsi, atau kata kunci layanan.';
            document.getElementById('spesialisSubmitBtn').textContent = 'Simpan Perubahan';
            form.action = data.update_url || '';
            document.getElementById('spesialisFormMethod').value = 'PUT';
            document.getElementById('spNama').value = data.nama || '';
            document.getElementById('spDeskripsi').value = data.deskripsi || '';
            document.getElementById('spKeywords').value = data.keywords_text || '';
            document.getElementById('spAktif').checked = Boolean(data.aktif);
            modal.classList.add('is-open');
        }

        function closeSpesialisModal() {
            document.getElementById('modalSpesialisForm')?.classList.remove('is-open');
        }

        function openDetailSpesialisModal(triggerBtn) {
            let data = null;
            try {
                data = JSON.parse(triggerBtn.getAttribute('data-spesialis') || '{}');
            } catch {
                return;
            }

            const badge = document.getElementById('dspStatusBadge');
            if (badge) {
                badge.textContent = data.status_label || '-';
                badge.className = 'admin-status-badge ' + (data.aktif ? 'is-aktif' : 'is-ditolak');
            }

            document.getElementById('dspNama').textContent = data.nama || '-';
            document.getElementById('dspDeskripsi').textContent = data.deskripsi || '-';
            document.getElementById('dspKeywords').textContent = data.keywords_text || '-';
            document.getElementById('dspDokter').textContent = `${data.dokter_count ?? 0} Dokter (${data.dokter_names || 'Belum ada dokter'})`;

            const editBtn = document.getElementById('dspEditBtn');
            if (editBtn) {
                editBtn.onclick = () => {
                    closeDetailSpesialisModal();
                    openEditSpesialisModal(data);
                };
            }

            const toggleForm = document.getElementById('dspToggleForm');
            const toggleText = document.getElementById('dspToggleText');
            if (toggleForm) toggleForm.action = data.toggle_url || '';
            if (toggleText) toggleText.textContent = data.aktif ? 'Nonaktifkan' : 'Aktifkan';

            const deleteForm = document.getElementById('dspDeleteForm');
            if (deleteForm) deleteForm.action = data.delete_url || '';

            const modal = document.getElementById('modalDetailSpesialis');
            if (modal) {
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeDetailSpesialisModal() {
            const modal = document.getElementById('modalDetailSpesialis');
            if (modal) {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeSpesialisModal();
                closeDetailSpesialisModal();
            }
        });
    </script>
</body>
</html>
