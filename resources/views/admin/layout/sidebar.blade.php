<aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}">Kas<span>RT</span></a>
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
    <div class="nav-label">Administrasi</div>
    <a class="nav-link {{ request()->routeIs('transaksi.*') ? 'active' : '' }}" href="{{ route('transaksi.index') }}">Transaksi</a>
    <a class="nav-link {{ request()->routeIs('pengumuman.*') ? 'active' : '' }}" href="{{ route('pengumuman.index') }}">Pengumuman</a>
    <a class="nav-link {{ request()->routeIs('iuran.*') ? 'active' : '' }}" href="{{ route('iuran.index') }}">Daftar Iuran</a>
    <a class="nav-link {{ request()->routeIs('pengeluaran.*') ? 'active' : '' }}" href="{{ route('pengeluaran.index') }}">Pengeluaran Kas</a>
    <a class="nav-link {{ request()->routeIs('konfirmasi-pembayaran.*') ? 'active' : '' }}" href="{{ route('konfirmasi-pembayaran.index') }}">Konfirmasi Pembayaran</a>
    <div class="nav-label">Laporan</div>
    <a class="nav-link {{ request()->routeIs('laporan.arus-kas') ? 'active' : '' }}" href="{{ route('laporan.arus-kas') }}">Arus Kas</a>
    <a class="nav-link {{ request()->routeIs('tunggakan.*') ? 'active' : '' }}" href="{{ route('tunggakan.index') }}">Rekap Tunggakan</a>
    <a class="nav-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}" href="{{ route('tagihan.index') }}">Daftar Tagihan</a>
    <div class="nav-label">Data Warga</div>
    <a class="nav-link {{ request()->routeIs('warga.*') ? 'active' : '' }}" href="{{ route('warga.index') }}">Daftar Warga</a>
    <a class="nav-link {{ request()->routeIs('persetujuan.*') ? 'active' : '' }}" href="{{ route('persetujuan.index') }}">Persetujuan Akun</a>
    <a class="nav-link {{ request()->routeIs('masukan.*') ? 'active' : '' }}" href="{{ route('masukan.index') }}">Saran &amp; Pengaduan</a>
</aside>
