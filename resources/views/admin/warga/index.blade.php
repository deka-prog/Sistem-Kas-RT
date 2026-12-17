@extends('admin.layout.main')

@section('title', 'Daftar Warga')

@section('content')
    <div class="topline">
        <div>
            <h1>Daftar Warga</h1>
            <p class="muted">Kelola data dan pantau status pembayaran warga dari satu tempat.</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('warga.pembayaran.export') }}">Ekspor Excel pembayaran warga</a>
        </div>
    </div>
    <section class="panel">
        <div class="master-toolbar">
            <form class="master-search" method="GET" action="{{ route('warga.index') }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, NIK, atau telepon" aria-label="Cari data warga">
                <button class="button" type="submit">Cari</button>
                @if ($search !== '')
                    <a class="button button-secondary" href="{{ route('warga.index') }}">Reset</a>
                @endif
            </form>
            <span class="master-count">Menampilkan {{ $residents->firstItem() ?? 0 }}–{{ $residents->lastItem() ?? 0 }} dari {{ $residents->total() }} warga</span>
        </div>
        @if ($residents->isEmpty())<div class="empty">{{ $search !== '' ? 'Tidak ada warga yang cocok dengan pencarian.' : 'Belum ada data warga.' }}</div>
        @else
            <div class="table-wrap"><table class="master-table" id="residents-table">
                <thead><tr><th>No</th><th>Warga</th><th>NIK</th><th>Alamat</th><th>Telepon</th><th>Status warga</th><th>Tagihan terbaru</th><th>Status pembayaran</th><th>Aksi</th></tr></thead>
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
                        @php($payment = $resident->latestBillPayment)
                        @php($paidAmount = $payment?->attempts->sum('amount') ?? 0)
                        <td>{{ $payment?->bill?->description ?? '—' }}</td>
                        <td>
                            @if (! $payment)
                                —
                            @elseif ($payment->status === 'paid')
                                <span class="badge badge-active">Lunas</span>
                            @elseif ($paidAmount > 0)
                                @if ($payment->bill->due_date->lt(today()))
                                    <span class="badge badge-expense">Terlambat</span>
                                @endif
                                <span class="badge badge-inactive">Dibayar sebagian</span>
                            @elseif ($payment->bill->due_date->lt(today()))
                                <span class="badge badge-expense">Terlambat</span>
                            @elseif ($payment->latestAttempt?->status === 'pending')
                                <span class="badge badge-inactive">Menunggu pembayaran</span>
                            @else
                                <span class="badge badge-inactive">Belum bayar</span>
                            @endif
                        </td>
                        <td><div class="actions"><a class="button button-secondary button-small" href="{{ route('warga.edit', $resident) }}">Ubah</a>
                            @if (! $payment)
                                <form class="inline" method="POST" action="{{ route('warga.destroy', $resident) }}" data-confirmation-form="resident-delete" data-confirmation-name="{{ $resident->name }}" data-confirmation-detail="{{ $resident->user?->email ?: 'Belum ada akun' }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                            @endif
                        </div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>Halaman {{ $residents->currentPage() }} dari {{ $residents->lastPage() }}</span><span>{{ $residents->links() }}</span></div>
        @endif
    </section>

    @if ($residents->getCollection()->contains(fn ($resident) => ! $resident->latestBillPayment))
    <dialog class="approval-dialog" id="resident-delete-dialog" data-confirmation-dialog="resident-delete" aria-labelledby="resident-delete-title" aria-describedby="resident-delete-description">
        <div class="approval-dialog-content">
            <div class="approval-dialog-icon confirmation-danger-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M4.5 7h15M9 7V4.8h6V7m2.5 0-.8 12H7.3L6.5 7m3.3 3.2v5.6m4.4-5.6v5.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="approval-dialog-eyebrow confirmation-danger-eyebrow">Periksa sebelum melanjutkan</div>
            <h2 id="resident-delete-title">Hapus data warga?</h2>
            <p class="approval-dialog-copy" id="resident-delete-description">Data warga ini akan dihapus dari daftar. Pastikan Anda sudah memilih orang yang tepat karena tindakan ini tidak dapat dibatalkan.</p>
            <div class="approval-dialog-person">
                <span class="approval-person-avatar confirmation-danger-avatar" aria-hidden="true">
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
                <button class="button button-secondary" type="button" data-confirmation-cancel autofocus>Kembali</button>
                <button class="button button-danger" type="button" data-confirmation-submit>Ya, hapus data</button>
            </div>
        </div>
    </dialog>
    @endif

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <style>
        #residents-table_wrapper{padding:12px 16px}
        #residents-table_wrapper .dataTables_filter input{width:auto;padding:5px 8px;border-radius:4px}
        #residents-table_wrapper table.dataTable thead th{text-transform:none;letter-spacing:0;font-size:13px;color:#212529}
    </style>
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script>
        $('#residents-table').DataTable({paging:false,info:false,order:[],columnDefs:[{orderable:false,targets:[0,8]}]});
    </script>
@endpush
@endsection
