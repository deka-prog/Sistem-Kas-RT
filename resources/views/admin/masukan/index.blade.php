@extends('layouts.app')
@section('title', 'Saran & Pengaduan')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Saran &amp; Pengaduan Warga</h1>
            <p class="muted">Pesan dari warga. Balasan Anda langsung tampil di halaman warga yang bersangkutan.</p>
        </div>
        <div class="registration-count"><span class="registration-count-number">{{ $openCount }}</span><span>menunggu<br>balasan</span></div>
    </div>

    <section class="panel filter-panel">
        <form method="GET" action="{{ route('masukan.index') }}">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\ResidentFeedback::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Terapkan</button>
            <a class="button button-secondary" href="{{ route('masukan.index') }}">Reset</a>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Pesan masuk</h2></div>
        @if ($items->isEmpty())
            <div class="empty">Tidak ada pesan untuk filter tersebut.</div>
        @else
            <div style="padding:6px 22px">
                @foreach ($items as $item)
                    <article style="padding:18px 0;border-bottom:1px solid #edf1f5">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px">
                            <span class="badge {{ $item->status === 'open' ? 'badge-pending' : 'badge-paid' }}">{{ \App\Models\ResidentFeedback::STATUSES[$item->status] ?? $item->status }}</span>
                            <strong style="font-size:13px">{{ $item->user?->name ?? 'Warga' }}</strong>
                            <span class="muted" style="font-size:12px">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <h3 style="margin:0 0 6px;font-size:15px">{{ $item->subject }}</h3>
                        <div class="muted" style="white-space:pre-line">{{ $item->message }}</div>
                        <form method="POST" action="{{ route('masukan.reply', $item) }}" style="margin-top:12px">
                            @csrf
                            <div class="field">
                                <label for="reply-{{ $item->id }}">Balasan</label>
                                <textarea id="reply-{{ $item->id }}" name="admin_reply" maxlength="3000" required>{{ $item->admin_reply }}</textarea>
                            </div>
                            <div class="actions" style="margin-top:10px">
                                <select name="status" style="max-width:170px">
                                    <option value="answered" @selected($item->status !== 'closed')>Dibalas</option>
                                    <option value="closed" @selected($item->status === 'closed')>Selesai</option>
                                </select>
                                <button class="button button-small" type="submit">Kirim balasan</button>
                            </div>
                        </form>
                    </article>
                @endforeach
            </div>
            <div class="pagination"><span>{{ $items->total() }} pesan</span>{{ $items->links() }}</div>
        @endif
    </section>
@endsection
