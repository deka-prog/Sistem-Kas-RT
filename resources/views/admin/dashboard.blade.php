@extends('admin.layout.main')

@section('title', 'Dashboard')

@push('styles')
    <style>
        .transaction-slider[hidden]{display:none}
        .transaction-slider-controls{display:flex;align-items:center;justify-content:center;gap:10px;padding:14px 20px;border-top:1px solid #edf1f5}
        .transaction-slider-button,.transaction-slider-indicator{min-width:38px;min-height:38px;padding:8px 12px;border:1px solid #dce5ec;border-radius:10px;background:#fff;color:#344a5d;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
        .transaction-slider-button:hover,.transaction-slider-indicator:hover{background:#edf3f7}
        .transaction-slider-button:disabled{opacity:.45;cursor:not-allowed}
    </style>
@endpush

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
            <div id="admin-transaction-slider" aria-live="polite">
                @foreach ($recentTransactions->chunk(8) as $slideIndex => $slide)
                    <div class="transaction-slider" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                        <div class="table-wrap"><table>
                            <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Warga</th><th>Jenis</th><th>Bukti</th><th style="text-align:right">Jumlah</th></tr></thead>
                            <tbody>@foreach ($slide as $transaction)
                                <tr><td>{{ $transaction->transaction_date->format('d/m/Y') }}</td><td>{{ $transaction->description }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $transaction->category }}</div></td><td>{{ $transaction->resident?->name ?? 'Semua warga' }}</td><td><span class="badge badge-{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span></td><td>@if ($transaction->receipt_path)@php($receiptExtension = strtolower(pathinfo($transaction->receipt_path, PATHINFO_EXTENSION)))<button class="receipt-preview-trigger" type="button" data-receipt-preview data-receipt-url="{{ asset('storage/'.ltrim($transaction->receipt_path, '/')) }}" data-receipt-kind="{{ in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true) ? 'image' : 'pdf' }}">Lihat bukti</button>@else - @endif</td><td style="text-align:right;font-weight:650" class="{{ $transaction->type === 'income' ? 'positive' : 'negative' }}">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td></tr>
                            @endforeach</tbody>
                        </table></div>
                    </div>
                @endforeach
            </div>
            @if ($recentTransactions->count() > 8)
                <div class="transaction-slider-controls" aria-label="Navigasi aktivitas kas">
                    <button class="transaction-slider-button" type="button" data-slider-prev aria-label="Halaman sebelumnya">← Sebelumnya</button>
                    <button class="transaction-slider-button" type="button" data-slider-next aria-label="Halaman berikutnya">Berikutnya →</button>
                </div>
            @endif
        @endif
    </section>
    @include('layouts._receipt-preview')
@endsection

@push('scripts')
    <script>
        (() => {
            const slider = document.getElementById('admin-transaction-slider');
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
