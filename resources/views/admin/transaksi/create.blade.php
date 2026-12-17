@extends('admin.layout.main')
@section('title', $transaction->type === 'expense' ? 'Catat Pengeluaran' : 'Buat Tagihan')
@section('content')
    <div class="topline">
        <div>
            <h1>{{ $transaction->type === 'expense' ? 'Catat Pengeluaran' : 'Buat Tagihan' }}</h1>
            <p class="muted">{{ $transaction->type === 'expense' ? 'Pengeluaran langsung dicatat dan mengurangi sisa saldo kas.' : 'Pemasukan dibuat sebagai tagihan untuk semua warga aktif.' }}</p>
        </div>
    </div>
    <section class="panel transaction-form-panel" style="padding:22px;max-width:560px">
        @include('admin.transaksi._entry_form')
    </section>
@endsection
