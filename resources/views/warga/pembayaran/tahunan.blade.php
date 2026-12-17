@extends('layouts.app')
@section('title', 'Rekap Iuran Tahunan')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Iuran saya</div>
            <h1>Rekap Iuran {{ $year }}</h1>
            <p class="muted">Status tagihan Anda untuk setiap bulan. Bulan dihitung dari tanggal jatuh tempo tagihan.</p>
        </div>
        <a class="button button-secondary" href="{{ route('pembayaran.index') }}">Iuran &amp; Pembayaran</a>
    </div>

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('pembayaran.tahunan') }}">
            <div class="field"><label for="year">Tahun</label><input id="year" type="number" name="year" min="2000" max="2100" value="{{ $year }}"></div>
            <button class="button" type="submit">Tampilkan</button>
            <a class="button button-secondary" href="{{ route('pembayaran.tahunan', ['year' => $year - 1]) }}">&laquo; {{ $year - 1 }}</a>
            <a class="button button-secondary" href="{{ route('pembayaran.tahunan', ['year' => $year + 1]) }}">{{ $year + 1 }} &raquo;</a>
        </form>
    </section>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(4,minmax(0,1fr))" aria-label="Ringkasan tahunan">
        <div class="stat-card stat-success"><div class="stat-label">Bulan lunas</div><div class="stat-value">{{ $paidMonths }}</div></div>
        <div class="stat-card stat-danger"><div class="stat-label">Bulan belum lunas</div><div class="stat-value">{{ $pendingMonths }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Total ditagihkan</div><div class="stat-value">Rp {{ number_format($totalBilled, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Total dibayar</div><div class="stat-value">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div></div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Per bulan</h2></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Bulan</th><th>Status</th><th style="text-align:right">Ditagihkan</th><th style="text-align:right">Dibayar</th></tr></thead>
            <tbody>@foreach ($months as $month)
                <tr>
                    <td style="font-weight:600">{{ $month['label'] }}</td>
                    <td>
                        @if ($month['status'] === 'paid')<span class="badge badge-paid">Lunas</span>
                        @elseif ($month['status'] === 'pending')<span class="badge badge-expense">Belum lunas</span>
                        @else<span class="badge badge-pending">Tidak ada tagihan</span>@endif
                    </td>
                    <td style="text-align:right">{{ $month['billed'] > 0 ? 'Rp '.number_format($month['billed'], 0, ',', '.') : '-' }}</td>
                    <td style="text-align:right" class="{{ $month['paid'] > 0 ? 'positive' : '' }}">{{ $month['paid'] > 0 ? 'Rp '.number_format($month['paid'], 0, ',', '.') : '-' }}</td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </section>
@endsection
