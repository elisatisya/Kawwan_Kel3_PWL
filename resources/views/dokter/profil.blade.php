<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'Profil Dokter' }} — KAWWAN Dokter</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>

    @vite(['resources/css/styles.css', 'resources/js/script.js'])
</head>
<body>

    <div class="dokter-shell">

        @include('dokter.partials.sidebar')

        <div class="dokter-main">
            @include('dokter.partials.topbar', [
                'title' => 'Profil Dokter Hewan',
                'subtitle' => 'Kelola informasi pribadi, gelar akademik, dan keamanan akun Dokter Anda.',
            ])

            <main class="dokter-content">
@php $editing = $errors->any(); @endphp

    @if (session('success'))
        <div class="profil-alert"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    <form id="profilForm" method="POST" action="{{ route('dokter.profil.update') }}" enctype="multipart/form-data" class="profil-form {{ $editing ? 'is-editing' : '' }}">
        @csrf
        @method('PUT')

        <div class="profil-layout">

            <aside class="dokter-card profil-side">
                <div class="profil-avatar-wrap">
                    <div class="profil-foto">
                        <img id="profilFotoPreview" src="{{ $user->foto ? asset('storage/'.$user->foto) : '' }}" alt="Foto profil" @if (! $user->foto) hidden @endif>
                        <span id="profilFotoInisial" @if ($user->foto) hidden @endif>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    </div>
                    <label for="profilFoto" class="profil-photo-btn profil-edit-only" title="Ubah foto">
                        <i class="fa-solid fa-camera"></i>
                    </label>
                    <input type="file" id="profilFoto" name="foto" accept=".jpg,.jpeg,.png,.webp" hidden data-edit>
                    <input type="hidden" name="hapus_foto" id="hapusFoto" value="0">
                </div>

                <h2>{{ trim(($user->gelar_depan ? $user->gelar_depan.' ' : '').$user->name.($user->gelar_belakang ? ', '.$user->gelar_belakang : '')) }}</h2>
                <span class="profil-role"><i class="fa-solid fa-user-doctor"></i> Dokter Hewan</span>
                @if ($user->spesialis)
                    <span class="pemilik-badge is-tersedia" style="margin-top: 6px; display: inline-block;">{{ $user->spesialis }}</span>
                @endif
                <p style="margin-top: 8px; font-size: 13px; color: var(--muted, #64748b); font-weight: 600;">
                    <i class="fa-solid fa-paw" style="color: #ea580c;"></i>
                    Pasien Ditangani: <strong>{{ $user->dokterProfil?->jumlah_pasien_ditangani ?? 0 }}</strong>
                </p>
                <p class="profil-email">{{ $user->email }}</p>

                <button type="button" id="profilEditBtn" class="btn btn-outline profil-view-only">
                    <i class="fa-solid fa-pen"></i> Edit Profil
                </button>

                @if ($user->foto)
                    <button type="button" id="profilHapusFotoBtn" class="btn btn-outline profil-edit-only" style="margin-top: 8px;">
                        <i class="fa-solid fa-trash"></i> Hapus Foto
                    </button>
                @endif

                <p class="profil-hint profil-edit-only">Klik ikon kamera untuk mengganti foto. Format JPG, PNG, atau WEBP, maksimal 2 MB.</p>
                @error('foto')<p class="profil-error">{{ $message }}</p>@enderror
            </aside>

            <div class="profil-main">
                <section class="dokter-card">
                    <h3><i class="fa-regular fa-id-card"></i> Informasi Pribadi</h3>
                    <p class="dokter-card-sub">Data akun yang tampil di sistem KAWWAN.</p>

                    <div class="profil-grid">
                        <div class="profil-field">
                            <label for="gelar_depan">Gelar Depan</label>
                            <input type="text" id="gelar_depan" name="gelar_depan" value="{{ old('gelar_depan', $user->gelar_depan) }}" placeholder="Contoh: drh." data-edit @disabled(! $editing)>
                            @error('gelar_depan')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field">
                            <label for="gelar_belakang">Gelar Belakang</label>
                            <input type="text" id="gelar_belakang" name="gelar_belakang" value="{{ old('gelar_belakang', $user->gelar_belakang) }}" placeholder="Contoh: M.Si." data-edit @disabled(! $editing)>
                            @error('gelar_belakang')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field">
                            <label for="name">Nama Lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" placeholder="Nama Lengkap" required data-edit @disabled(! $editing)>
                            @error('name')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" placeholder="nama@gmail.com" required data-edit @disabled(! $editing)>
                            @error('email')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field">
                            <label for="nik">NIK</label>
                            <input type="text" id="nik" value="{{ $user->nik ?: '-' }}" disabled data-locked>
                        </div>
                        <div class="profil-field">
                            <label for="spesialis">Spesialis Dokter <small class="text-muted">(Diatur oleh Admin)</small></label>
                            <input type="text" id="spesialis" value="{{ $user->spesialis ?: 'Belum ditentukan oleh Admin' }}" disabled data-locked>
                            @if ($user->spesialis_deskripsi)
                                <small class="text-muted" style="display: block; margin-top: 4px;">{{ $user->spesialis_deskripsi }}</small>
                            @endif
                        </div>
                        <div class="profil-field">
                            <label for="nomor_telepon">Nomor Telepon</label>
                            <input type="text" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon', $user->nomor_telepon) }}" placeholder="081234567890" data-edit @disabled(! $editing)>
                            @error('nomor_telepon')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field profil-full">
                            <label for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" rows="3" placeholder="Masukkan Alamat Lengkap" data-edit @disabled(! $editing)>{{ old('alamat', $user->alamat) }}</textarea>
                            @error('alamat')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="dokter-card profil-edit-only">
                    <h3><i class="fa-solid fa-lock"></i> Ubah Password</h3>
                    <p class="dokter-card-sub">Kosongkan jika tidak ingin mengganti password.</p>

                    <div class="profil-grid">
                        <div class="profil-field">
                            <label for="password">Password Baru</label>
                            <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" data-edit @disabled(! $editing)>
                            @error('password')<p class="profil-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="profil-field">
                            <label for="password_confirmation">Konfirmasi Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password baru" autocomplete="new-password" data-edit @disabled(! $editing)>
                        </div>
                    </div>
                </section>

                <div class="profil-actions profil-edit-only">
                    <a href="{{ route('dokter.profil') }}" class="booking-btn booking-btn-reset-icon" title="Batal" aria-label="Batal"><i class="fa-solid fa-xmark"></i></a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </div>

        </div>
    </form>

    {{-- Hapus foto: foto benar-benar dihapus setelah klik "Simpan Perubahan" --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tombol = document.getElementById('profilHapusFotoBtn');
            if (!tombol) return;

            const penanda = document.getElementById('hapusFoto');
            const input = document.getElementById('profilFoto');
            const preview = document.getElementById('profilFotoPreview');
            const inisial = document.getElementById('profilFotoInisial');

            tombol.addEventListener('click', () => {
                penanda.value = '1';
                input.value = '';
                preview.hidden = true;
                inisial.hidden = false;
                tombol.style.display = 'none';
            });

            input.addEventListener('change', () => {
                if (input.files[0]) {
                    penanda.value = '0';
                    tombol.style.display = '';
                }
            });
        });
    </script>
            </main>
        </div>

    </div>

</body>
</html>