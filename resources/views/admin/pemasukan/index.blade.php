@extends('layouts.app')
@section('title', 'Pemasukan Manual')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Pemasukan Manual</h1>
            <p class="muted">Catat donasi, sumbangan, atau uang masuk lain yang diterima langsung. Pemasukan dari tagihan warga tidak muncul di sini karena dicatat otomatis saat pembayaran dikonfirmasi.</p>
        </div>
        <a class="button" href="{{ route('pemasukan.create') }}">Catat pemasukan</a>
    </div>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))" aria-label="Ringkasan pemasukan manual">
        <div class="stat-card stat-success"><div class="stat-label">Total pemasukan manual sesuai filter</div><div class="stat-value">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Jumlah catatan</div><div class="stat-value">{{ number_format($count, 0, ',', '.') }}</div></div>
    </section>

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('pemasukan.index') }}">
            <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button button-secondary" href="{{ route('pemasukan.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Riwayat pemasukan manual</h2></div>
        @if ($incomes->isEmpty())
            <div class="empty">Belum ada pemasukan manual untuk filter tersebut.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>No</th><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Dicatat oleh</th><th style="text-align:right">Nominal</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($incomes as $income)
                    <tr>
                        <td>{{ $incomes->firstItem() + $loop->index }}</td>
                        <td>{{ $income->transaction_date->format('d/m/Y') }}</td>
                        <td><span class="badge badge-income">{{ $income->category }}</span></td>
                        <td style="white-space:normal;min-width:220px">{{ $income->description }}</td>
                        <td>{{ $income->creator?->name ?? '-' }}</td>
                        <td class="positive" style="text-align:right;font-weight:650">Rp {{ number_format($income->amount, 0, ',', '.') }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary button-small" href="{{ route('pemasukan.edit', $income) }}">Ubah</a>
                                <form class="inline" method="POST" action="{{ route('pemasukan.destroy', $income) }}" onsubmit="return confirm('Hapus pemasukan ini? Saldo kas akan dihitung ulang.')">
                                    @csrf @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $incomes->total() }} pemasukan</span>{{ $incomes->links() }}</div>
        @endif
    </section>
@endsection
