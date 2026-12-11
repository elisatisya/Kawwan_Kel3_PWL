@php
    $kaderUser = auth()->user();
@endphp

<header class="dokter-topbar">
    <div class="dokter-topbar-left">
        <button class="dokter-menu-toggle" id="dokterMenuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="topbar-title-group">
            <h2>{{ $title ?? 'Panel Kader Puskesmas' }}</h2>
            @if (! empty($subtitle))
                <p class="topbar-sub">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    <a href="{{ route('kader.profil') }}" class="dokter-user" title="Buka halaman profil">
        <div class="dokter-avatar">
            @if ($kaderUser?->foto)
                <img src="{{ asset('storage/'.$kaderUser->foto) }}" alt="Foto {{ $kaderUser->name }}">
            @else
                {{ strtoupper(substr($kaderUser?->name ?? 'K', 0, 1)) }}
            @endif
        </div>

        <div>
            <span class="dokter-user-name">{{ $kaderUser?->name ?? '-' }}</span>
            <span class="dokter-user-role">Kader Puskesmas</span>
        </div>
    </a>
</header>
