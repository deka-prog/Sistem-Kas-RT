@extends('admin.layout.main')
@section('title', 'Pengeluaran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Pengeluaran Kas</h1>
            <p class="muted">Catat dan pantau pengeluaran RT. Setiap pengeluaran otomatis mengurangi saldo dan tampil di laporan arus kas dan dashboard.</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('anggaran.index') }}">Anggaran</a>
            <a class="button button-secondary" href="{{ route('pengeluaran.export', request()->query()) }}">Ekspor Excel</a>
            <a class="button" href="{{ route('pengeluaran.create') }}">Catat pengeluaran</a>
        </div>
    </div>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))" aria-label="Ringkasan pengeluaran">
        <div class="stat-card stat-danger"><div class="stat-label">Total pengeluaran sesuai filter</div><div class="stat-value">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Pengeluaran bulan ini</div><div class="stat-value">Rp {{ number_format($monthTotal, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Jumlah catatan</div><div class="stat-value">{{ number_format($count, 0, ',', '.') }}</div></div>
    </section>

    @if ($budgets->isNotEmpty())
        <section class="panel" style="margin-bottom:18px">
            <div class="panel-head"><h2>Anggaran bulan ini</h2><a class="button button-secondary button-small" href="{{ route('anggaran.index') }}">Atur anggaran</a></div>
            <div style="padding:18px 22px;display:grid;gap:14px">
                @foreach ($budgets as $budget)
                    @php($percent = $budget['limit'] > 0 ? round($budget['spent'] / $budget['limit'] * 100) : 0)
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px">
                            <span style="font-weight:600">{{ $budget['category'] }}</span>
                            <span class="{{ $budget['spent'] > $budget['limit'] ? 'negative' : 'muted' }}">Rp {{ number_format($budget['spent'], 0, ',', '.') }} / Rp {{ number_format($budget['limit'], 0, ',', '.') }} ({{ $percent }}%)</span>
                        </div>
                        <div style="height:8px;border-radius:99px;background:#edf1f5;overflow:hidden"><div style="height:100%;width:{{ min(100, $percent) }}%;background:{{ $percent > 100 ? '#d34f58' : ($percent >= 80 ? '#e0a21a' : '#16845b') }}"></div></div>
                        @if ($budget['spent'] > $budget['limit'])<div class="negative" style="font-size:12px;margin-top:4px">Melebihi anggaran Rp {{ number_format($budget['spent'] - $budget['limit'], 0, ',', '.') }}</div>@endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('pengeluaran.index') }}">
            <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            <div class="field">
                <label for="category">Kategori</label>
                <select id="category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button button-secondary" href="{{ route('pengeluaran.index') }}">Reset</a>
        </form>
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
            <div class="empty">Belum ada pengeluaran untuk filter tersebut.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>No</th><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Warga terkait</th><th>Dicatat oleh</th><th>Nota</th><th style="text-align:right">Nominal</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($expenses as $expense)
                    <tr>
                        <td>{{ $expenses->firstItem() + $loop->index }}</td>
                        <td>{{ $expense->transaction_date->format('d/m/Y') }}</td>
                        <td><span class="badge badge-expense">{{ $expense->category }}</span></td>
                        <td style="white-space:normal;min-width:220px">{{ $expense->description }}</td>
                        <td>{{ $expense->resident?->name ?? '-' }}</td>
                        <td>{{ $expense->creator?->name ?? '-' }}</td>
                        <td>@if ($expense->receipt_path)<a href="{{ asset('storage/'.ltrim($expense->receipt_path, '/')) }}" target="_blank" rel="noopener" style="text-decoration:underline">Lihat</a>@else - @endif</td>
                        <td class="negative" style="text-align:right;font-weight:650">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary button-small" href="{{ route('pengeluaran.edit', $expense) }}">Ubah</a>
                                <form class="inline" method="POST" action="{{ route('pengeluaran.destroy', $expense) }}" onsubmit="return confirm('Hapus pengeluaran ini? Saldo kas akan dihitung ulang.')">
                                    @csrf @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $expenses->total() }} pengeluaran</span>{{ $expenses->links() }}</div>
        @endif
    </section>
@endsection
