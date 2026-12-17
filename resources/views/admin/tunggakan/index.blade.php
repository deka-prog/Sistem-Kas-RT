@extends('layouts.app')
@section('title', 'Rekap Tunggakan')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Rekap Tunggakan</h1>
            <p class="muted">Daftar warga yang masih memiliki tagihan belum lunas, diurutkan dari total tunggakan terbesar. Warga juga melihat pengingat di dashboard dan sidebar mereka.</p>
        </div>
        <a class="button button-secondary" href="{{ route('tagihan.index') }}">Daftar tagihan</a>
    </div>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))" aria-label="Ringkasan tunggakan">
        <div class="stat-card stat-danger"><div class="stat-label">Total tunggakan</div><div class="stat-value">Rp {{ number_format($grandTotal, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Warga menunggak</div><div class="stat-value">{{ number_format($residentCount, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Tagihan lewat jatuh tempo</div><div class="stat-value">{{ number_format($overdueCount, 0, ',', '.') }}</div></div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Warga dengan tunggakan</h2></div>
        @if ($rows->isEmpty())
            <div class="empty">Tidak ada tunggakan. Semua tagihan sudah lunas.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>No</th><th>Warga</th><th>Alamat</th><th>Rincian tagihan</th><th style="text-align:right">Jumlah</th><th style="text-align:right">Total tunggakan</th></tr></thead>
                <tbody>@foreach ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="font-weight:600">{{ $row['name'] }}</td>
                        <td>{{ $row['address'] ?? '-' }}</td>
                        <td style="white-space:normal;min-width:260px">
                            @foreach ($row['items'] as $item)
                                <div style="font-size:12px;margin-bottom:3px">
                                    {{ $item['description'] }}
                                    <span class="muted">&middot; jatuh tempo {{ $item['due_date'] ? \Illuminate\Support\Carbon::parse($item['due_date'])->format('d/m/Y') : '-' }}</span>
                                    @if ($item['overdue'])<span class="badge badge-expense">Terlambat</span>@endif
                                </div>
                            @endforeach
                        </td>
                        <td style="text-align:right">{{ $row['count'] }} tagihan</td>
                        <td class="negative" style="text-align:right;font-weight:650">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
@endsection
