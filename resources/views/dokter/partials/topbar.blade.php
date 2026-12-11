@php
    $dokterUser = auth()->user();
    $namaDokter = trim(
        ($dokterUser?->gelar_depan ? $dokterUser->gelar_depan.' ' : '')
        .($dokterUser?->name ?? '')
        .($dokterUser?->gelar_belakang ? ', '.$dokterUser->gelar_belakang : '')
    );
@endphp

<header class="dokter-topbar">
    <div class="dokter-topbar-left">
        <button class="dokter-menu-toggle" id="dokterMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="topbar-title-group">
            <h2>{{ $title ?? 'Panel Dokter Hewan' }}</h2>
            @if (! empty($subtitle))
                <p class="topbar-sub">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    <a href="{{ route('dokter.profil') }}" class="dokter-user" title="Buka halaman profil">
        <div class="dokter-avatar">
            @if ($dokterUser?->foto)
                <img src="{{ asset('storage/'.$dokterUser->foto) }}" alt="Foto {{ $dokterUser->name }}">
            @else
                {{ strtoupper(substr($dokterUser?->name ?? 'D', 0, 1)) }}
            @endif
        </div>
        <div>
            <span class="dokter-user-name">{{ $namaDokter ?: '-' }}</span>
            <span class="dokter-user-role">Dokter Hewan</span>
        </div>
    </a>
</header>
