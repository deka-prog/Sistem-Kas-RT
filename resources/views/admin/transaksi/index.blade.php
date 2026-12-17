@extends('admin.layout.main')
@section('title', 'Transaksi kas')
@section('content')
    <div class="topline">
        <div><h1>Daftar Transaksi</h1><p class="muted">Catat pengeluaran, buat tagihan warga, dan pantau arus kas dalam satu tempat.</p></div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('transaksi.create', ['type' => 'expense']) }}">Catat pengeluaran</a>
            <a class="button" href="{{ route('transaksi.create', ['type' => 'income']) }}">Buat tagihan</a>
        </div>
    </div>
    <section class="panel filter-panel"><form method="GET" action="{{ route('transaksi.index') }}">
        <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filters['from'] }}" aria-describedby="date-filter-help"></div>
        <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filters['to'] }}" aria-describedby="date-filter-help"></div>
        <div class="field"><label for="type">Jenis</label><select id="type" name="type"><option value="">Semua jenis</option><option value="income" @selected($filters['type'] === 'income')>Pemasukan</option><option value="expense" @selected($filters['type'] === 'expense')>Pengeluaran</option></select></div>
        <button class="button" type="submit">Terapkan</button><a class="button button-secondary" href="{{ route('transaksi.index') }}">Reset</a><a class="button button-secondary" href="{{ route('transaksi.export', request()->query()) }}">Ekspor Excel</a>
        <span class="muted" id="date-filter-help" style="font-size:12px">Kosongkan kedua tanggal untuk melihat dan mengekspor semua transaksi lintas bulan.</span>
    </form></section>
    <section class="grid cards" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-top:0">
        <div class="card"><div class="card-label">Total pemasukan sesuai filter</div><div class="card-value positive">Rp {{ number_format($income, 0, ',', '.') }}</div></div>
        <div class="card"><div class="card-label">Total pengeluaran sesuai filter</div><div class="card-value negative">Rp {{ number_format($expense, 0, ',', '.') }}</div></div>
        <div class="card"><div class="card-label">Sisa saldo per {{ \Illuminate\Support\Carbon::parse($balanceDate)->format('d/m/Y') }}</div><div class="card-value {{ $balance < 0 ? 'negative' : 'positive' }}">Rp {{ number_format($balance, 0, ',', '.') }}</div></div>
    </section>
    <section class="panel">
        @if ($transactions->isEmpty())<div class="empty">Tidak ada transaksi untuk filter tersebut.</div>
        @else
            <div class="table-wrap"><table id="transactions-table"><thead><tr><th>No</th><th>Tanggal</th><th>Jenis Transaksi</th><th>Keterangan</th><th>Warga</th><th style="text-align:right">Nominal</th></tr></thead>
                <tbody>@foreach ($transactions as $transaction)
                    <tr>
                        <td>{{ $transactions->firstItem() + $loop->index }}</td>
                        <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                        <td><span class="badge badge-{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                        <td style="font-weight:600">
                            {{ $transaction->category }}
                            <div class="muted" style="font-size:12px;margin-top:3px">
                                {{ $transaction->description }}
                                @if ($transaction->billPayment)<div class="muted" style="font-size:11px;margin-top:3px">Pembayaran warga terkonfirmasi</div>@endif
                            </div>
                        </td>
                        <td>{{ $transaction->resident?->name ?? 'Semua warga' }}</td>
                        <td class="{{ $transaction->type === 'income' ? 'positive' : 'negative' }}" style="text-align:right;font-weight:650">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $transactions->total() }} transaksi</span>{{ $transactions->links() }}</div>
        @endif
    </section>

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <style>
        #transactions-table_wrapper{padding:12px 16px}
        #transactions-table_wrapper .dataTables_filter input{width:auto;padding:5px 8px;border-radius:4px}
        #transactions-table_wrapper table.dataTable thead th{text-transform:none;letter-spacing:0;font-size:13px;color:#212529}
    </style>
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script>
        $('#transactions-table').DataTable({paging:false,info:false,order:[],columnDefs:[{orderable:false,targets:0}]});
    </script>
@endpush
@endsection
