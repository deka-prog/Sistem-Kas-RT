@extends('layouts.app')
@section('title', 'Kontak & Saran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Informasi warga</div>
            <h1>Kontak Pengurus &amp; Saran</h1>
            <p class="muted">Sampaikan saran, pertanyaan, atau pengaduan kepada pengurus RT. Balasan akan tampil di halaman ini.</p>
        </div>
    </div>

    <section class="grid" style="grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:18px">
        <div class="panel" style="padding:22px">
            <h2 style="font-size:16px;margin:0 0 14px">Kirim pesan</h2>
            <form method="POST" action="{{ route('saran.store') }}">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr">
                    <div class="field">
                        <label for="feedback-subject">Subjek *</label>
                        <input id="feedback-subject" name="subject" value="{{ old('subject') }}" maxlength="255" placeholder="Contoh: Lampu jalan gang 2 mati" required>
                    </div>
                    <div class="field">
                        <label for="feedback-message">Pesan *</label>
                        <textarea id="feedback-message" name="message" maxlength="3000" required>{{ old('message') }}</textarea>
                    </div>
                </div>
                <div class="form-actions"><button class="button" type="submit">Kirim ke pengurus</button></div>
            </form>
        </div>
        <div class="panel" style="padding:22px">
            <h2 style="font-size:16px;margin:0 0 14px">Kontak pengurus</h2>
            @forelse ($admins as $admin)
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
                    <span class="user-avatar user-avatar-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                    <div><strong>{{ $admin->name }}</strong><div class="muted" style="font-size:12px">Pengurus RT</div></div>
                </div>
            @empty
                <p class="muted">Belum ada data pengurus.</p>
            @endforelse
            <p class="muted" style="font-size:12px;margin-top:12px">Gunakan formulir di samping agar pesan Anda tercatat dan dapat dibalas.</p>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Pesan saya</h2></div>
        @if ($items->isEmpty())
            <div class="empty">Anda belum mengirim pesan.</div>
        @else
            <div style="padding:6px 22px">
                @foreach ($items as $item)
                    <article style="padding:16px 0;border-bottom:1px solid #edf1f5">
                        <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
                            <span class="badge {{ $item->status === 'open' ? 'badge-pending' : 'badge-paid' }}">{{ \App\Models\ResidentFeedback::STATUSES[$item->status] ?? $item->status }}</span>
                            <span class="muted" style="font-size:12px">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <h3 style="margin:0 0 6px;font-size:15px">{{ $item->subject }}</h3>
                        <div class="muted" style="white-space:pre-line">{{ $item->message }}</div>
                        @if ($item->admin_reply)
                            <div style="margin-top:10px;padding:12px 14px;border-radius:10px;background:#f0f8fc">
                                <strong style="font-size:12px">Balasan pengurus</strong>
                                <div style="white-space:pre-line;font-size:13px">{{ $item->admin_reply }}</div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="pagination"><span>{{ $items->total() }} pesan</span>{{ $items->links() }}</div>
        @endif
    </section>
@endsection
