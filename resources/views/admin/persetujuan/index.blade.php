@extends('layouts.app')

@section('title', 'Persetujuan akun')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Data Master · Verifikasi warga</div>
            <h1>Persetujuan akun</h1>
            <p class="muted">Tinjau data pendaftar sebelum mengaktifkan akun dan menambahkannya sebagai warga.</p>
        </div>
        <div class="registration-count" aria-label="{{ $registrations->total() }} pendaftaran menunggu">
            <span class="registration-count-number">{{ $registrations->total() }}</span>
            <span>akun<br>menunggu</span>
        </div>
    </div>

    <section class="panel registration-panel" aria-label="Daftar pendaftaran menunggu">
        <div class="master-toolbar">
            <form class="master-search" method="GET" action="{{ route('persetujuan.index') }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, NIK, alamat" aria-label="Cari pendaftaran">
                <button class="button" type="submit">Cari</button>
                @if ($search !== '')
                    <a class="button button-secondary" href="{{ route('persetujuan.index') }}">Reset</a>
                @endif
            </form>
            <span class="master-count">{{ $registrations->total() }} pendaftaran menunggu</span>
        </div>
        @if ($registrations->isEmpty())
            <div class="approval-empty">
                <div class="registration-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="m7 12.5 3.2 3.2L17.5 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/></svg>
                </div>
                <h2>{{ $search !== '' ? 'Tidak ada pendaftar yang cocok' : 'Semua pendaftaran sudah ditinjau' }}</h2>
                <p class="muted">{{ $search !== '' ? 'Coba gunakan kata kunci yang berbeda.' : 'Pendaftaran baru akan muncul di sini untuk diperiksa.' }}</p>
            </div>
        @else
            <div class="table-wrap approval-table-wrap">
                <table class="master-table approval-table">
                    <thead><tr><th>Pendaftar</th><th>NIK</th><th>Alamat</th><th>Telepon</th><th>Tanggal daftar</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($registrations as $user)
                        <tr>
                            <td>
                                <div class="master-person">
                                    @if ($user->profile_photo_path)
                                        <img class="master-person-avatar" data-profile-photo src="{{ asset('storage/'.ltrim($user->profile_photo_path, '/')) }}" alt="">
                                        <span class="approval-initial" data-profile-fallback aria-hidden="true" hidden>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    @else
                                        <span class="approval-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    @endif
                                    <span class="master-person-copy"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></span>
                                </div>
                            </td>
                            <td>{{ $user->registrationRequest?->nik ?: '—' }}</td>
                            <td>{{ $user->registrationRequest?->address ?: '—' }}</td>
                            <td>{{ $user->registrationRequest?->phone ?: '—' }}</td>
                            <td>{{ $user->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <form method="POST" action="{{ route('persetujuan.approve', $user) }}" data-confirmation-form="approval" data-confirmation-name="{{ $user->name }}" data-confirmation-detail="{{ $user->email }}">
                                    @csrf
                                    <button class="button registration-approve" type="submit">
                                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 10.2 3.1 3.1L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        Setujui akun
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">
                <span>Menampilkan {{ $registrations->firstItem() }}–{{ $registrations->lastItem() }} dari {{ $registrations->total() }} pendaftar</span>
                {{ $registrations->links() }}
            </div>
        @endif
    </section>

    <dialog class="approval-dialog" id="approval-dialog" data-confirmation-dialog="approval" aria-labelledby="approval-dialog-title" aria-describedby="approval-dialog-description">
        <div class="approval-dialog-content">
            <div class="approval-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="m8 12.5 2.5 2.5L16.5 9" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 3.5 19 6v5.3c0 4.1-2.7 7.4-7 9.2-4.3-1.8-7-5.1-7-9.2V6l7-2.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="approval-dialog-eyebrow">Konfirmasi admin</div>
            <h2 id="approval-dialog-title">Setujui pendaftaran?</h2>
            <p class="approval-dialog-copy" id="approval-dialog-description">Akun ini akan diaktifkan dan data pendaftar akan ditambahkan ke Data warga.</p>
            <div class="approval-dialog-person">
                <span class="approval-person-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="8" r="3.3" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M5.5 20c.5-3.2 2.8-5 6.5-5s6 1.8 6.5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="approval-person-copy">
                    <strong data-confirmation-name></strong>
                    <span data-confirmation-detail></span>
                </span>
            </div>
            <div class="approval-dialog-actions">
                <button class="button button-secondary" type="button" data-confirmation-cancel autofocus>Periksa kembali</button>
                <button class="button" type="button" data-confirmation-submit>Ya, setujui akun</button>
            </div>
        </div>
    </dialog>
@endsection
