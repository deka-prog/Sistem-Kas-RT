@extends('admin.layout.main')
@section('title', 'Transaksi kas')
@section('content')
    <div class="topline">
        <div><h1>Daftar Transaksi</h1><p class="muted">Catat pengeluaran, buat tagihan warga, dan pantau arus kas dalam satu tempat.</p></div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('transaksi.create', ['type' => 'expense']) }}">Catat pengeluaran</a>
            <a class="button" href="{{ route('transaksi.create', ['type' => 'income']) }}">Buat tagihan</a>
        </div>
    </div>
    <section class="panel filter-panel"><form method="GET" action="{{ route('transaksi.index') }}">
        <div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="{{ $filters['from'] }}" aria-describedby="date-filter-help"></div>
        <div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="{{ $filters['to'] }}" aria-describedby="date-filter-help"></div>
        <div class="field"><label for="type">Jenis</label><select id="type" name="type"><option value="">Semua jenis</option><option value="income" @selected($filters['type'] === 'income')>Pemasukan</option><option value="expense" @selected($filters['type'] === 'expense')>Pengeluaran</option></select></div>
        <button class="button" type="submit">Terapkan</button><a class="button button-secondary" href="{{ route('transaksi.index') }}">Reset</a><a class="button button-secondary" href="{{ route('transaksi.export', request()->query()) }}">Ekspor Excel</a>
        <span class="muted" id="date-filter-help" style="font-size:12px">Kosongkan kedua tanggal untuk melihat dan mengekspor semua transaksi lintas bulan.</span>
    </form></section>
    <section class="grid cards" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-top:0">
        <div class="card"><div class="card-label">Total pemasukan sesuai filter</div><div class="card-value positive">Rp {{ number_format($income, 0, ',', '.') }}</div></div>
        <div class="card"><div class="card-label">Total pengeluaran sesuai filter</div><div class="card-value negative">Rp {{ number_format($expense, 0, ',', '.') }}</div></div>
        <div class="card"><div class="card-label">Sisa saldo per {{ \Illuminate\Support\Carbon::parse($balanceDate)->format('d/m/Y') }}</div><div class="card-value {{ $balance < 0 ? 'negative' : 'positive' }}">Rp {{ number_format($balance, 0, ',', '.') }}</div></div>
    </section>
    <section class="panel">
        @if ($transactions->isEmpty())<div class="empty">Tidak ada transaksi untuk filter tersebut.</div>
        @else
            <div id="transaction-list-slider" aria-live="polite">
                @foreach ($transactions->chunk(8) as $slideIndex => $slide)
                    <div class="transaction-list-slide" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                        <div class="table-wrap"><table><thead><tr><th>No</th><th>Tanggal</th><th>Jenis Transaksi</th><th>Keterangan</th><th>Warga</th><th>Bukti</th><th style="text-align:right">Nominal</th></tr></thead>
                            <tbody>@foreach ($slide as $transaction)
                                <tr>
                                    <td>{{ $slideIndex * 8 + $loop->iteration }}</td>
                                    <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                                    <td><span class="badge badge-{{ $transaction->type }}">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                                    <td style="font-weight:600">
                                        {{ $transaction->category }}
                                        <div class="muted" style="font-size:12px;margin-top:3px">
                                            {{ $transaction->description }}
                                            @if ($transaction->billPayment)<div class="muted" style="font-size:11px;margin-top:3px">Pembayaran warga terkonfirmasi</div>@endif
                                        </div>
                                    </td>
                                    <td>{{ $transaction->resident?->name ?? 'Semua warga' }}</td>
                                    <td>@if ($transaction->receipt_path)@php($receiptExtension = strtolower(pathinfo($transaction->receipt_path, PATHINFO_EXTENSION)))<button class="receipt-preview-trigger" type="button" data-receipt-preview data-receipt-url="{{ asset('storage/'.ltrim($transaction->receipt_path, '/')) }}" data-receipt-kind="{{ in_array($receiptExtension, ['jpg', 'jpeg', 'png'], true) ? 'image' : 'pdf' }}">Lihat bukti</button>@else - @endif</td>
                                    <td class="{{ $transaction->type === 'income' ? 'positive' : 'negative' }}" style="text-align:right;font-weight:650">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                    </div>
                @endforeach
            </div>
            @if ($transactions->count() > 8)
                <div class="transaction-list-controls" aria-label="Navigasi daftar transaksi">
                    <button class="transaction-list-button" type="button" data-slider-prev aria-label="Halaman sebelumnya">← Sebelumnya</button>
                    <button class="transaction-list-button" type="button" data-slider-next aria-label="Halaman berikutnya">Berikutnya →</button>
                </div>
            @endif
        @endif
    </section>
    @include('layouts._receipt-preview')

@push('styles')
    <style>
        .transaction-list-slide[hidden]{display:none}
        .transaction-list-controls{display:flex;align-items:center;justify-content:center;gap:10px;padding:14px 20px;border-top:1px solid #edf1f5}
        .transaction-list-button{min-width:38px;min-height:38px;padding:8px 12px;border:1px solid #dce5ec;border-radius:10px;background:#fff;color:#344a5d;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
        .transaction-list-button:hover{background:#edf3f7}
        .transaction-list-button:disabled{opacity:.45;cursor:not-allowed}
    </style>
@endpush
@push('scripts')
    <script>
        (() => {
            const slider = document.getElementById('transaction-list-slider');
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
@endsection
