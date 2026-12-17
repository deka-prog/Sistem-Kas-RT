@extends('layouts.app')
@section('title', 'Daftar Tagihan')
@section('content')
    <div class="topline"><div><h1>Daftar Tagihan</h1></div></div>
    <section class="panel filter-panel"><form method="GET" action="{{ route('tagihan.index') }}">
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><option value="paid" @selected($filters['status'] === 'paid')>Sudah Bayar</option><option value="unpaid" @selected($filters['status'] === 'unpaid')>Belum Bayar</option></select></div>
        <div class="field"><label for="resident">Nama Warga</label><select id="resident" name="resident"><option value="">All</option>@foreach ($residents as $resident)<option value="{{ $resident->id }}" @selected($filters['resident'] === $resident->id)>{{ $resident->name }}</option>@endforeach</select></div>
        <button class="button" type="submit">Terapkan</button>
        <a class="button button-secondary" href="{{ route('tagihan.index') }}">Reset</a>
    </form></section>
    <section class="panel">
        @if ($payments->isEmpty())
            <div class="empty">Tidak ada tagihan untuk filter tersebut.</div>
        @else
            <div class="table-wrap"><table id="bills-table">
                <thead><tr><th>No</th><th>Nama</th><th>Tanggal</th><th style="text-align:right">Nominal</th><th>Status Tagihan</th></tr></thead>
                <tbody>@foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payments->firstItem() + $loop->index }}</td>
                        <td>
                            {{ $payment->resident?->name ?? $payment->resident_name }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $payment->bill->description }}</div>
                            @if ($payment->bill->due)
                                <span class="badge badge-iuran">{{ $payment->bill->due->type === 'monthly' ? 'Iuran bulanan' : 'Iuran sekali bayar' }}</span>
                            @endif
                        </td>
                        <td>{{ $payment->bill->due_date->format('d/m/Y') }}</td>
                        <td style="text-align:right">Rp {{ number_format($payment->bill->amount, 0, ',', '.') }}</td>
                        <td>@if ($payment->status === 'paid')<span class="badge badge-active">Sudah Bayar</span>@else<span class="badge badge-expense">Belum Bayar</span>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $payments->total() }} tagihan</span>{{ $payments->links() }}</div>
        @endif
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <style>
        #bills-table_wrapper{padding:12px 16px}
        #bills-table_wrapper .dataTables_filter input{width:auto;padding:5px 8px;border-radius:4px}
        #bills-table_wrapper table.dataTable thead th{text-transform:none;letter-spacing:0;font-size:13px;color:#212529}
    </style>
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script>
        if (document.getElementById('bills-table')) {
            $('#bills-table').DataTable({paging:false,info:false,order:[],columnDefs:[{orderable:false,targets:0}]});
        }
    </script>
@endpush
