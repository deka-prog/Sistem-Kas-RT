@extends('layouts.app')
@section('title', 'Pengeluaran RT')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Transparansi</div>
            <h1>Pengeluaran RT</h1>
            <p class="muted">Lihat ke mana saja dana kas RT digunakan. Data ini sama dengan yang dicatat pengurus.</p>
        </div>
        <a class="button button-secondary" href="{{ route('laporan.arus-kas') }}">Lihat laporan kas</a>
    </div>

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('pengeluaran-rt.index') }}">
            <div class="field"><label for="month">Bulan</label><input id="month" type="month" name="month" value="{{ $monthValue }}"></div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button button-secondary" href="{{ route('pengeluaran-rt.index') }}">Bulan ini</a>
        </form>
    </section>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))" aria-label="Ringkasan pengeluaran">
        <div class="stat-card stat-danger"><div class="stat-label">Total pengeluaran {{ $month->locale('id')->translatedFormat('F Y') }}</div><div class="stat-value">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Jumlah catatan</div><div class="stat-value">{{ number_format($expenses->total(), 0, ',', '.') }}</div></div>
    </section>

    @if ($byCategory->isNotEmpty())
        <section class="panel" style="margin-bottom:18px">
            <div class="panel-head"><h2>Rincian per kategori</h2></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Kategori</th><th style="text-align:right">Total</th><th style="text-align:right">Porsi</th></tr></thead>
                <tbody>@foreach ($byCategory as $name => $amount)
                    <tr>
                        <td style="font-weight:600">{{ $name }}</td>
                        <td class="negative" style="text-align:right;font-weight:650">Rp {{ number_format($amount, 0, ',', '.') }}</td>
                        <td style="text-align:right">{{ $total > 0 ? number_format($amount / $total * 100, 1, ',', '.') : 0 }}%</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif

    <section class="panel">
        <div class="panel-head"><h2>Riwayat pengeluaran</h2></div>
        @if ($expenses->isEmpty())
            <div class="empty">Tidak ada pengeluaran pada bulan ini.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th style="text-align:right">Nominal</th></tr></thead>
                <tbody>@foreach ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->transaction_date->format('d/m/Y') }}</td>
                        <td><span class="badge badge-expense">{{ $expense->category }}</span></td>
                        <td style="white-space:normal;min-width:220px">{{ $expense->description }}</td>
                        <td class="negative" style="text-align:right;font-weight:650">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $expenses->total() }} pengeluaran</span>{{ $expenses->links() }}</div>
        @endif
    </section>
@endsection
