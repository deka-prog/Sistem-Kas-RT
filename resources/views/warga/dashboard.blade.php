@extends('warga.layout.main')

@section('title', 'Informasi kas')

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
            <div class="master-eyebrow">Informasi warga</div>
            <h1>Ringkasan kas RT</h1>
            <p class="muted">Lihat kondisi kas dan aktivitas terbaru lingkungan Anda.</p>
        </div>
        <a class="button button-secondary" href="{{ route('laporan.arus-kas') }}">Lihat laporan kas</a>
    </div>
    <section class="grid cards dashboard-stat-grid" aria-label="Ringkasan kas">
        <div class="stat-card stat-info"><div class="stat-label">Total kas</div><div class="stat-value">Rp {{ number_format($balance, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-success"><div class="stat-label">Saldo bulan ini</div><div class="stat-value">Rp {{ number_format($monthBalance, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-warning"><div class="stat-label">Penerimaan bulan ini</div><div class="stat-value">Rp {{ number_format($monthIncome, 0, ',', '.') }}</div></div>
        <div class="stat-card stat-danger"><div class="stat-label">Pengeluaran bulan ini</div><div class="stat-value">Rp {{ number_format($monthExpense, 0, ',', '.') }}</div></div>
    </section>
    @foreach ($dueReminders as $reminder)
        <div class="alert alert-success" role="status" style="background:#fff8e9;border-color:#f3e2b3;color:#8a5a00">
            <strong>{{ $reminder['description'] }}</strong>:
            @if ($reminder['days'] === 0) jatuh tempo hari ini.
            @else jatuh tempo {{ $reminder['days'] }} hari lagi ({{ $reminder['due']->format('d/m/Y') }}).
            @endif
            <a href="{{ route('pembayaran.index') }}" style="font-weight:700;text-decoration:underline">Bayar</a>
        </div>
    @endforeach

    <section class="grid" style="grid-template-columns:1fr;margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><h2>Pengumuman terbaru</h2><a class="button button-secondary button-small" href="{{ route('info-rt.index') }}">Semua</a></div>
            @if ($latestAnnouncements->isEmpty())
                <div class="empty">Belum ada pengumuman dari pengurus.</div>
            @else
                <div style="padding:6px 22px">
                    @foreach ($latestAnnouncements as $item)
                        <div style="padding:12px 0;border-bottom:1px solid #edf1f5">
                            <strong style="font-size:14px">{{ $item->title }}</strong>@if ($item->is_pinned) <span class="badge badge-pending">Disematkan</span>@endif
                            @if ($item->event_date)<div class="muted" style="font-size:12px">Tanggal acara: {{ $item->event_date->format('d/m/Y') }}</div>@endif
                            <div class="muted" style="font-size:12px">{{ \Illuminate\Support\Str::limit($item->body, 100) }}</div>
                            @if ($item->photo_path)
                                <img src="{{ asset('storage/'.ltrim($item->photo_path, '/')) }}" alt="Foto {{ $item->title }}" style="display:block;width:120px;height:80px;margin-top:8px;border-radius:9px;object-fit:cover">
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="grid" style="grid-template-columns:1fr;margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><h2>Tagihan saya</h2><a class="button button-secondary button-small" href="{{ route('pembayaran.index') }}">Lihat semua</a></div>
            <div style="padding:18px 22px">
                <div style="display:flex;gap:28px;margin-bottom:14px">
                    <div><div class="card-label">Belum dibayar</div><div class="card-value {{ $myPendingCount > 0 ? 'negative' : 'positive' }}" style="margin-top:4px">{{ $myPendingCount }}</div></div>
                    <div><div class="card-label">Sudah lunas</div><div class="card-value positive" style="margin-top:4px">{{ $myPaidCount }}</div></div>
                </div>
                @if ($myPendingPayments->isEmpty())
                    <p class="muted">Tidak ada tagihan tertunda. Terima kasih sudah membayar tepat waktu.</p>
                @else
                    <div class="table-wrap"><table>
                        <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th style="text-align:right">Nominal</th></tr></thead>
                        <tbody>@foreach ($myPendingPayments as $payment)
                            <tr>
                                <td style="white-space:normal">{{ $payment->bill?->description }}</td>
                                <td>{{ $payment->bill?->due_date ? \Illuminate\Support\Carbon::parse($payment->bill->due_date)->format('d/m/Y') : '-' }}</td>
                                <td class="negative" style="text-align:right;font-weight:650">
                                    @if ($payment->bill?->category === 'Sumbangan/Donasi')
                                        Nominal bebas
                                    @else
                                        Rp {{ number_format($payment->bill?->amount ?? 0, 0, ',', '.') }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                @endif
            </div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:18px">
        <div class="panel-head"><h2>Tren kas 6 bulan terakhir</h2><span class="muted" style="font-size:12px"><span style="color:#16845b">â– </span> Pemasukan &nbsp; <span style="color:#d34f58">â– </span> Pengeluaran</span></div>
        <div style="padding:20px 22px;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;align-items:end">
            @foreach ($trend as $row)
                <div style="text-align:center">
                    <div style="height:130px;display:flex;align-items:flex-end;justify-content:center;gap:5px">
                        <div title="Pemasukan Rp {{ number_format($row['income'], 0, ',', '.') }}" style="width:40%;max-width:28px;height:{{ max(2, round($row['income'] / $trendMax * 100)) }}%;background:#16845b;border-radius:5px 5px 0 0"></div>
                        <div title="Pengeluaran Rp {{ number_format($row['expense'], 0, ',', '.') }}" style="width:40%;max-width:28px;height:{{ max(2, round($row['expense'] / $trendMax * 100)) }}%;background:#d34f58;border-radius:5px 5px 0 0"></div>
                    </div>
                    <div class="muted" style="font-size:11px;margin-top:8px">{{ $row['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Aktivitas kas · {{ now()->locale('id')->translatedFormat('F Y') }}</h2></div>
        @if ($recentTransactions->isEmpty())
            <div class="empty">Belum ada transaksi yang dapat ditampilkan.</div>
        @else
            <div id="resident-transaction-slider" aria-live="polite">
                @foreach ($recentTransactions->chunk(8) as $slideIndex => $slide)
                    <div class="transaction-slider" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                        <div class="table-wrap"><table>
                            <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Jenis</th><th>Bukti</th><th style="text-align:right">Jumlah</th></tr></thead>
                            <tbody>@foreach ($slide as $transaction)
                                <tr><td>{{ $transaction->transaction_date->format('d/m/Y') }}</td><td>{{ $transaction->category }}</td><td>{{ $transaction->description }}</td><td><span class="badge badge-{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span></td><td>@if ($transaction->receipt_path)@php($receiptExtension = strtolower(pathinfo($transaction->receipt_path, PATHINFO_EXTENSION)))<button class="receipt-preview-trigger" type="button" data-receipt-preview data-receipt-url="{{ asset('storage/'.ltrim($transaction->receipt_path, '/')) }}" data-receipt-kind="{{ in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true) ? 'image' : 'pdf' }}">Lihat bukti</button>@else - @endif</td><td style="text-align:right;font-weight:650" class="{{ $transaction->type === 'income' ? 'positive' : 'negative' }}">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td></tr>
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
            const slider = document.getElementById('resident-transaction-slider');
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
