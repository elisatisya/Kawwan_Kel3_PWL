<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ isset($hewan) ? 'Catatan Pasien' : 'Riwayat Pemeriksaan' }} — KAWWAN Dokter</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>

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
                        <h2>{{ isset($hewan) ? 'Catatan Pasien' : 'Riwayat Pemeriksaan Pasien' }}</h2>
                        <p class="topbar-sub">Daftar pasien hewan dan catatan rekam medis hasil pemeriksaan.</p>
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
                @isset($hewan)
                    <a href="{{ route('dokter.riwayat.index') }}" class="riwayat-back">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke riwayat
                    </a>

                    <section class="dokter-card">
                        <h3>{{ ucfirst($hewan->jenis) }}{{ $hewan->ras ? ' (' . $hewan->ras . ')' : '' }}</h3>
                        <p class="dokter-card-sub">Identitas pasien hewan.</p>

                        <div class="riwayat-info">
                            <div><span>Jenis Hewan</span><strong>{{ ucfirst($hewan->jenis) }}</strong></div>
                            <div><span>Ras</span><strong>{{ $hewan->ras ?: '-' }}</strong></div>
                            <div><span>Jenis Kelamin</span><strong>{{ ucfirst($hewan->jenis_kelamin) }}</strong></div>
                            <div><span>Umur</span><strong>{{ $hewan->umur ?? '-' }}</strong></div>
                            <div><span>Pemilik</span><strong>{{ $hewan->pemilik?->name ?? '-' }}</strong></div>
                            <div><span>Telepon</span><strong>{{ $hewan->pemilik?->nomor_telepon ?: '-' }}</strong></div>
                        </div>
                    </section>

                    <div class="riwayat-list">
                        @forelse ($riwayat as $r)
                            @php $a = $r->pemesanan->antrean->first(); @endphp
                            <section class="dokter-card riwayat-card">
                                <div class="riwayat-item-head">
                                    <span class="riwayat-item-date">{{ $r->created_at->format('d M Y, H:i') }} WIB</span>
                                    <div class="riwayat-item-aksi">
                                        <span class="dokter-badge is-{{ $r->pemesanan->status }}">{{ \Illuminate\Support\Str::headline($r->pemesanan->status) }}</span>
                                        @if ($a)
                                            <a href="{{ route('dokter.pemeriksaan.cetak', $a) }}" target="_blank" class="btn btn-outline btn-sm">
                                                <i class="fa-solid fa-print"></i> Cetak
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <div class="riwayat-grid">
                                    <div class="riwayat-box"><span>Keluhan</span><p>{{ $r->keluhan ?: '-' }}</p></div>
                                    <div class="riwayat-box"><span>Hasil Pemeriksaan</span><p>{{ $r->hasil_pemeriksaan ?: '-' }}</p></div>
                                    <div class="riwayat-box"><span>Tindakan</span><p>{{ $r->tindakan ?: '-' }}</p></div>
                                    <div class="riwayat-box"><span>Catatan</span><p>{{ $r->catatan ?: '-' }}</p></div>
                                </div>
                            </section>
                        @empty
                            <section class="dokter-card">
                                <p class="dokter-empty">Belum ada catatan pemeriksaan untuk hewan ini.</p>
                            </section>
                        @endforelse
                    </div>
                @else
                    <section class="dokter-card">
                        <div class="dokter-card-head">
                            <div>
                                <h3>Daftar Pasien Hewan</h3>
                                <p class="dokter-card-sub">Pilih hewan untuk melihat catatan pemeriksaannya.</p>
                            </div>
                        </div>

                        <form method="GET" action="{{ route('dokter.riwayat.index') }}" class="riwayat-search">
                                <input type="text" name="q" value="{{ $q }}" placeholder="Cari jenis hewan atau pemilik...">
                                <button type="submit" class="btn btn-primary">Cari</button>
                                <a href="{{ route('dokter.riwayat.index') }}" class="booking-btn booking-btn-reset-icon" title="Reset Pencarian" aria-label="Reset Pencarian">
                                    <i class="fa-solid fa-xmark"></i>
                                </a>
                            </form>

                            @if ($pasien->isEmpty())
                                <p class="dokter-empty">Belum ada riwayat pemeriksaan.</p>
                            @else
                                <div class="dokter-table-wrap">
                                    <table class="riwayat-table">
                                        <thead>
                                            <tr>
                                                <th>Jenis Hewan</th>
                                                <th>Ras</th>
                                                <th>Pemilik</th>
                                                <th>Total</th>
                                                <th>Terakhir</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($pasien as $h)
                                                @php
                                                    $catatan = $h->pemesanan->pluck('pemeriksaan')->filter();
                                                    $terakhir = $catatan->sortByDesc('created_at')->first()?->created_at;
                                                    $records = $h->pemesanan
                                                        ->filter(fn ($pm) => $pm->pemeriksaan !== null)
                                                        ->sortByDesc(fn ($pm) => $pm->pemeriksaan->created_at)
                                                        ->map(function ($pm) {
                                                            $r = $pm->pemeriksaan;
                                                            $ant = $pm->antrean->first();
                                                            return [
                                                                'tanggal' => $r->created_at->format('d M Y, H:i') . ' WIB',
                                                                'status' => $pm->status,
                                                                'status_label' => \Illuminate\Support\Str::headline($pm->status),
                                                                'keluhan' => $r->keluhan ?: '-',
                                                                'hasil_pemeriksaan' => $r->hasil_pemeriksaan ?: '-',
                                                                'tindakan' => $r->tindakan ?: '-',
                                                                'catatan' => $r->catatan ?: '-',
                                                                'cetak_url' => $ant ? route('dokter.pemeriksaan.cetak', $ant) : null,
                                                            ];
                                                        })
                                                        ->values()
                                                        ->all();

                                                    $riwayatPayload = [
                                                        'hewan' => ucfirst($h->jenis) . ($h->ras ? ' (' . $h->ras . ')' : ''),
                                                        'kelamin' => ucfirst($h->jenis_kelamin),
                                                        'umur' => $h->umur ?? '-',
                                                        'pemilik' => $h->pemilik?->name ?? '-',
                                                        'telepon' => $h->pemilik?->nomor_telepon ?: '-',
                                                        'records' => $records,
                                                    ];
                                                @endphp
                                                <tr>
                                                    <td><strong>{{ ucfirst($h->jenis) }}</strong></td>
                                                    <td>{{ $h->ras ?: '-' }}</td>
                                                    <td>{{ $h->pemilik?->name ?? '-' }}</td>
                                                    <td>{{ $catatan->count() }}</td>
                                                    <td>{{ $terakhir ? $terakhir->format('d M Y') : '-' }}</td>
                                                    <td>
                                                        <div class="booking-actions">
                                                            <button type="button"
                                                                    class="booking-action-btn booking-action-pay dokter-action-trigger"
                                                                    onclick="openRiwayatDokterModal(this)"
                                                                    data-riwayat='@json($riwayatPayload)'>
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

                                {{ $pasien->links() }}
                            @endif
                    </section>
                @endisset
            </main>
        </div>

    </div>

    {{-- Modal Popup Detail Riwayat Pemeriksaan Pasien --}}
    <div id="modalRiwayatDokter" class="pemilik-modal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="pemilik-modal-overlay" onclick="closeRiwayatDokterModal()"></div>
        <div class="pemilik-modal-dialog kader-detail-dialog">
            <div class="pemilik-modal-head">
                <div>
                    <h2>Riwayat <span id="drModalHewan">-</span></h2>
                    <p>Identitas pasien hewan dan seluruh catatan rekam medis dokter.</p>
                </div>
                <button type="button" class="pemilik-modal-close" onclick="closeRiwayatDokterModal()" aria-label="Tutup">&times;</button>
            </div>

            <div class="kader-detail-section">
                <div class="kader-detail-section-head">
                    <h3><i class="fa-solid fa-paw"></i> Identitas Pasien</h3>
                </div>
                <div class="kader-detail-grid">
                    <div class="kader-detail-item">
                        <small>Pemilik</small>
                        <strong id="drPemilik">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Telepon</small>
                        <strong id="drTelepon">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Jenis Kelamin</small>
                        <strong id="drKelamin">-</strong>
                    </div>
                    <div class="kader-detail-item">
                        <small>Umur</small>
                        <strong id="drUmur">-</strong>
                    </div>
                </div>
            </div>

            <div id="drRecordsList" class="dr-records-list"></div>
        </div>
    </div>

</body>
</html>