@extends('layouts.app')
@section('title', 'Laporan Arus Kas')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Transparansi keuangan</div>
            <h1>Laporan Arus Kas</h1>
            <p class="muted">Lihat pemasukan, pengeluaran, dan saldo kas RT berdasarkan periode.</p>
        </div>
    </div>
    <section class="panel filter-panel no-print"><form method="GET" action="{{ route('laporan.arus-kas') }}">
        <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filterFrom }}"></div>
        <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filterTo }}"></div>
        <button class="button" type="submit">Tampilkan</button>
        <a class="button button-secondary" href="{{ route('laporan.arus-kas', ['reset' => 1]) }}">Reset</a>
        <button class="button button-secondary" type="button" onclick="window.print()">Cetak Laporan</button>
    </form></section>
    <section class="panel" style="padding:20px">
        <h2 style="margin:0 0 4px;font-size:17px">Laporan Arus Kas RT</h2>
        <p class="muted" style="margin-bottom:16px">Periode: {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}</p>
        <div class="table-wrap"><table>
            <tbody>
                <tr><td><strong>Saldo awal</strong></td><td style="text-align:right"><strong>Rp {{ number_format($opening, 0, ',', '.') }}</strong></td></tr>
                <tr><td colspan="2" style="background:#fafbfa"><strong>Penerimaan</strong></td></tr>
                @forelse ($income as $category => $total)
                    <tr><td style="padding-left:30px">{{ $category }}</td><td style="text-align:right">Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td style="padding-left:30px" class="muted">Tidak ada penerimaan</td><td style="text-align:right">Rp 0</td></tr>
                @endforelse
                <tr><td><strong>Total penerimaan</strong></td><td style="text-align:right" class="positive"><strong>Rp {{ number_format($totalIncome, 0, ',', '.') }}</strong></td></tr>
                <tr><td colspan="2" style="background:#fafbfa"><strong>Pengeluaran</strong></td></tr>
                @forelse ($expense as $category => $total)
                    <tr><td style="padding-left:30px">{{ $category }}</td><td style="text-align:right">Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td style="padding-left:30px" class="muted">Tidak ada pengeluaran</td><td style="text-align:right">Rp 0</td></tr>
                @endforelse
                <tr><td><strong>Total pengeluaran</strong></td><td style="text-align:right" class="negative"><strong>Rp {{ number_format($totalExpense, 0, ',', '.') }}</strong></td></tr>
                <tr><td><strong>Saldo akhir</strong></td><td style="text-align:right"><strong>Rp {{ number_format($closing, 0, ',', '.') }}</strong></td></tr>
            </tbody>
        </table></div>
    </section>
@endsection

@push('styles')
    <style>
        @media print{.sidebar,.app-topbar,.no-print,.alert{display:none!important}.shell{display:block}main{padding:0}body{background:#fff}.panel{box-shadow:none;border:0}}
    </style>
@endpush
