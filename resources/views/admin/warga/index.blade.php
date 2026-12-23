@extends('admin.layout.main')

@section('title', 'Daftar Warga')

@section('content')
    <div class="topline">
        <div>
            <h1>Daftar Warga</h1>
            <p class="muted">Kelola dan ubah data warga dari satu tempat.</p>
        </div>
    </div>
    <section class="panel">
        <div class="master-toolbar">
            <form class="master-search" method="GET" action="{{ route('warga.index') }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, NIK, atau telepon" aria-label="Cari data warga">
                <select name="status" aria-label="Status warga" style="width:auto">
                    <option value="">Semua status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
                <button class="button" type="submit">Cari</button>
                @if ($search !== '' || $status !== '')
                    <a class="button button-secondary" href="{{ route('warga.index') }}">Reset</a>
                @endif
            </form>
            <span class="master-count">Menampilkan {{ $residents->firstItem() ?? 0 }}–{{ $residents->lastItem() ?? 0 }} dari {{ $residents->total() }} warga</span>
        </div>
        @if ($residents->isEmpty())<div class="empty">{{ $search !== '' || $status !== '' ? 'Tidak ada warga yang cocok dengan pencarian.' : 'Belum ada data warga.' }}</div>
        @else
            <div class="table-wrap"><table class="master-table">
                <thead><tr><th>No</th><th>Warga</th><th>NIK</th><th>Alamat</th><th>Telepon</th><th>Status warga</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($residents as $resident)
                    <tr>
                        <td>{{ $residents->firstItem() + $loop->index }}</td>
                        <td><div class="master-person">
                            @if ($resident->user?->profile_photo_path)
                                <img class="master-person-avatar" data-profile-photo src="{{ asset('storage/'.ltrim($resident->user->profile_photo_path, '/')) }}" alt="">
                                <span class="master-person-avatar" data-profile-fallback aria-hidden="true" hidden>{{ mb_strtoupper(mb_substr($resident->name, 0, 1)) }}</span>
                            @else
                                <span class="master-person-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($resident->name, 0, 1)) }}</span>
                            @endif
                            <span class="master-person-copy"><strong>{{ $resident->name }}</strong><span>{{ $resident->user?->email ?: 'Belum terhubung ke akun' }}</span></span>
                        </div></td>
                        <td>{{ $resident->nik ?: '—' }}</td><td>{{ $resident->address }}</td><td>{{ $resident->phone ?: '—' }}</td>
                        <td><span class="badge badge-{{ $resident->status }}">{{ $resident->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><div class="actions"><a class="button button-secondary button-small" href="{{ route('warga.edit', $resident) }}">Ubah</a></div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>Halaman {{ $residents->currentPage() }} dari {{ $residents->lastPage() }}</span><span>{{ $residents->links() }}</span></div>
        @endif
    </section>

@endsection
