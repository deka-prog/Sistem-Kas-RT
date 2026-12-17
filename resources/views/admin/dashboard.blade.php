@extends('admin.layout.main')

@section('title', 'Dashboard')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Ringkasan kas RT</div>
            <h1>Dashboard admin</h1>
            <p class="muted">Pantau saldo dan aktivitas kas RT bulan ini.</p>
        </div>
    </div>
    <section class="grid cards dashboard-stat-grid" aria-label="Ringkasan kas">
        <div class="stat-card stat-info"><div class="stat-label">Total kas</div><div class="stat-value">Rp {{ number_format($balance, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-success"><div class="stat-label">Saldo bulan ini</div><div class="stat-value">Rp {{ number_format($monthBalance, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Penerimaan bulan ini</div><div class="stat-value">Rp {{ number_format($monthIncome, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-danger"><div class="stat-label">Pengeluaran bulan ini</div><div class="stat-value">Rp {{ number_format($monthExpense, 0, ',', '.') }}</div></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Aktivitas kas · {{ now()->locale('id')->translatedFormat('F Y') }}</h2><a class="button button-secondary button-small" href="{{ route('transaksi.index') }}">Lihat semua</a></div>
        @if ($recentTransactions->isEmpty())
            <div class="empty">Belum ada transaksi kas pada bulan ini.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Warga</th><th>Jenis</th><th style="text-align:right">Jumlah</th></tr></thead>
                <tbody>@foreach ($recentTransactions as $transaction)
                    <tr><td>{{ $transaction->transaction_date->format('d/m/Y') }}</td><td>{{ $transaction->description }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $transaction->category }}</div></td><td>{{ $transaction->resident?->name ?? 'Semua warga' }}</td><td><span class="badge badge-{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span></td><td style="text-align:right;font-weight:650" class="{{ $transaction->type === 'income' ? 'positive' : 'negative' }}">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
@endsection
