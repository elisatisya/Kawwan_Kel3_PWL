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
            Booking &amp; Pembayaran
        </a>
        <a href="{{ route('kader.layanan.index') }}" class="{{ request()->routeIs('kader.layanan.*') ? 'active' : '' }}">
            Layanan &amp; Harga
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
