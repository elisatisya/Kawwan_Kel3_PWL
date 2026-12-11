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
