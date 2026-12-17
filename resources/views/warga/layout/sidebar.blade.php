<aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}">Kas<span>RT</span></a>
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
    @if (auth()->user()->resident_id)
        <div class="nav-label">Transparansi</div>
        <a class="nav-link {{ request()->routeIs('laporan.arus-kas') ? 'active' : '' }}" href="{{ route('laporan.arus-kas') }}">Laporan kas</a>
        <a class="nav-link {{ request()->routeIs('pembayaran.*') ? 'active' : '' }}" href="{{ route('pembayaran.index') }}">Iuran &amp; Pembayaran</a>
        <div class="nav-label">Informasi</div>
        <a class="nav-link {{ request()->routeIs('info-rt.*') ? 'active' : '' }}" href="{{ route('info-rt.index') }}">Pengumuman RT</a>
        <a class="nav-link {{ request()->routeIs('pembayaran.tahunan') ? 'active' : '' }}" href="{{ route('pembayaran.tahunan') }}">Rekap Iuran Tahunan</a>
        <a class="nav-link {{ request()->routeIs('saran.*') ? 'active' : '' }}" href="{{ route('saran.index') }}">Kontak &amp; Saran</a>
    @endif
</aside>