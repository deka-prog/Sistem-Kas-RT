@extends('admin.layout.main')
@section('title', 'Pengeluaran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Pengeluaran Kas</h1>
            <p class="muted">Catat dan pantau pengeluaran RT. Setiap pengeluaran otomatis mengurangi saldo dan tampil di laporan arus kas dan dashboard.</p>
        </div>
    </div>

    <section class="grid cards dashboard-stat-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))" aria-label="Ringkasan pengeluaran">
        <div class="stat-card stat-danger"><div class="stat-label">Total pengeluaran sesuai filter</div><div class="stat-value">Rp {{ number_format($total, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Pengeluaran bulan ini</div><div class="stat-value">Rp {{ number_format($monthTotal, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-info"><div class="stat-label">Jumlah catatan</div><div class="stat-value">{{ number_format($count, 0, ',', '.') }}</div></div>
    </section>

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('pengeluaran.index') }}">
            <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button button-secondary" href="{{ route('pengeluaran.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Riwayat pengeluaran</h2></div>
        @if ($expenses->isEmpty())
            <div class="empty">Belum ada pengeluaran untuk filter tersebut.</div>
        @else
            <div id="expense-history-slider" aria-live="polite">
                @foreach ($expenses->chunk(8) as $slideIndex => $slide)
                    <div class="expense-history-slide" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                        <div class="table-wrap"><table>
                            <thead><tr><th>No</th><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Dicatat oleh</th><th>Bukti</th><th style="text-align:right">Nominal</th><th>Aksi</th></tr></thead>
                            <tbody>@foreach ($slide as $expense)
                                <tr>
                                    <td>{{ $slideIndex * 8 + $loop->iteration }}</td>
                                    <td>{{ $expense->transaction_date->format('d/m/Y') }}</td>
                                    <td><span class="badge badge-expense">{{ $expense->category }}</span></td>
                                    <td style="white-space:normal;min-width:220px">{{ $expense->description }}</td>
                                    <td>{{ $expense->creator?->name ?? '-' }}</td>
                                    <td>@if ($expense->receipt_path)@php($receiptExtension = strtolower(pathinfo($expense->receipt_path, PATHINFO_EXTENSION)))<button class="receipt-preview-trigger" type="button" data-receipt-preview data-receipt-url="{{ asset('storage/'.ltrim($expense->receipt_path, '/')) }}" data-receipt-kind="{{ in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true) ? 'image' : 'pdf' }}">Lihat bukti</button>@else - @endif</td>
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
                    </div>
                @endforeach
            </div>
            @if ($expenses->count() > 8)
                <div class="expense-history-controls" aria-label="Navigasi riwayat pengeluaran">
                    <button class="expense-history-button" type="button" data-slider-prev aria-label="Halaman sebelumnya">← Sebelumnya</button>
                    <button class="expense-history-button" type="button" data-slider-next aria-label="Halaman berikutnya">Berikutnya →</button>
                </div>
            @endif
        @endif
    </section>
    @include('layouts._receipt-preview')
@endsection

@push('styles')
    <style>
        .expense-history-slide[hidden]{display:none}
        .expense-history-controls{display:flex;align-items:center;justify-content:center;gap:10px;padding:14px 20px;border-top:1px solid #edf1f5}
        .expense-history-button{min-width:38px;min-height:38px;padding:8px 12px;border:1px solid #dce5ec;border-radius:10px;background:#fff;color:#344a5d;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
        .expense-history-button:hover{background:#edf3f7}
        .expense-history-button:disabled{opacity:.45;cursor:not-allowed}
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const slider = document.getElementById('expense-history-slider');
            if (!slider) return;

            const slides = [...slider.querySelectorAll('[data-slide]')];
            const previous = document.querySelector('[data-slider-prev]');
            const next = document.querySelector('[data-slider-next]');
            let current = 0;

            const showSlide = (index) => {
                current = Math.max(0, Math.min(index, slides.length - 1));
                slides.forEach((slide, slideIndex) => slide.hidden = slideIndex !== current);
                if (previous) previous.disabled = current === 0;
                if (next) next.disabled = current === slides.length - 1;
            };

            previous?.addEventListener('click', () => showSlide(current - 1));
            next?.addEventListener('click', () => showSlide(current + 1));
            showSlide(0);
        })();
    </script>
@endpush
