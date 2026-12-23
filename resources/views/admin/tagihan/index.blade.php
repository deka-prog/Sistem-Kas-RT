@extends('layouts.app')
@section('title', 'Daftar Tagihan')
@section('content')
    <div class="topline"><div><h1>Daftar Tagihan</h1></div></div>
    <section class="panel filter-panel"><form method="GET" action="{{ route('tagihan.index') }}">
        <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><option value="paid" @selected($filters['status'] === 'paid')>Sudah Bayar</option><option value="unpaid" @selected($filters['status'] === 'unpaid')>Belum Bayar</option></select></div>
        <div class="field"><label for="resident-search">Nama Warga</label><input id="resident-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama, email, NIK, atau telepon" aria-label="Cari nama warga"></div>
        <button class="button" type="submit">Cari</button>
        <a class="button button-secondary" href="{{ route('tagihan.index') }}">Reset</a>
    </form></section>
    <section class="panel">
        @if ($payments->isEmpty())
            <div class="empty">Tidak ada tagihan untuk filter tersebut.</div>
        @else
            <div id="bill-list-slider" aria-live="polite">
                @foreach ($payments->chunk(8) as $slideIndex => $slide)
                    <div class="bill-list-slide" data-slide="{{ $slideIndex }}" @if ($slideIndex > 0) hidden @endif>
                        <div class="table-wrap"><table>
                            <thead><tr><th>No</th><th>Nama</th><th>Tanggal</th><th style="text-align:right">Nominal</th><th>Status Tagihan</th></tr></thead>
                            <tbody>@foreach ($slide as $payment)
                                <tr>
                                    <td>{{ $slideIndex * 8 + $loop->iteration }}</td>
                                    <td>
                                        {{ $payment->resident?->name ?? $payment->resident_name }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $payment->bill->description }}</div>
                                        @if ($payment->bill->due)
                                            <span class="badge badge-iuran">{{ $payment->bill->due->type === 'monthly' ? 'Iuran bulanan' : 'Iuran sekali bayar' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $payment->bill->due_date->format('d/m/Y') }}</td>
                                    <td style="text-align:right">
                                        @if ($payment->bill->category === 'Sumbangan/Donasi')
                                            Nominal bebas
                                        @else
                                            Rp {{ number_format($payment->bill->amount, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td>@if ($payment->status === 'paid')<span class="badge badge-active">Sudah Bayar</span>@else<span class="badge badge-expense">Belum Bayar</span>@endif</td>
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                    </div>
                @endforeach
            </div>
            @if ($payments->count() > 8)
                <div class="bill-list-controls" aria-label="Navigasi daftar tagihan">
                    <button class="bill-list-button" type="button" data-slider-prev aria-label="Halaman sebelumnya">← Sebelumnya</button>
                    <button class="bill-list-button" type="button" data-slider-next aria-label="Halaman berikutnya">Berikutnya →</button>
                </div>
            @endif
        @endif
    </section>
@endsection

@push('styles')
    <style>
        .bill-list-slide[hidden]{display:none}
        .bill-list-controls{display:flex;align-items:center;justify-content:center;gap:10px;padding:14px 20px;border-top:1px solid #edf1f5}
        .bill-list-button{min-width:38px;min-height:38px;padding:8px 12px;border:1px solid #dce5ec;border-radius:10px;background:#fff;color:#344a5d;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
        .bill-list-button:hover{background:#edf3f7}
        .bill-list-button:disabled{opacity:.45;cursor:not-allowed}
    </style>
@endpush
@push('scripts')
    <script>
        (() => {
            const slider = document.getElementById('bill-list-slider');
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
