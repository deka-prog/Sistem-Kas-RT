@extends('layouts.app')
@section('title', 'Pengumuman RT')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Informasi warga</div>
            <h1>Pengumuman &amp; Agenda RT</h1>
            <p class="muted">Informasi terbaru dari pengurus RT dan jadwal kegiatan yang akan datang.</p>
        </div>
    </div>

    @if ($upcoming->isNotEmpty())
        <section class="panel" style="margin-bottom:18px">
            <div class="panel-head"><h2>Agenda mendatang</h2></div>
            <div style="padding:16px 22px;display:grid;gap:12px">
                @foreach ($upcoming as $item)
                    <div style="display:flex;gap:14px;align-items:flex-start">
                        <div class="badge badge-iuran" style="margin-top:2px;white-space:nowrap">{{ $item->event_date->format('d/m/Y') }}</div>
                        <div><strong>{{ $item->title }}</strong><div class="muted" style="font-size:13px;white-space:pre-line">{{ $item->body }}</div></div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="panel">
        <div class="panel-head"><h2>Semua pengumuman</h2></div>
        @if ($announcements->isEmpty())
            <div class="empty">Belum ada pengumuman dari pengurus.</div>
        @else
            <div style="padding:6px 22px">
                @foreach ($announcements as $item)
                    <article style="padding:16px 0;border-bottom:1px solid #edf1f5">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px">
                            <span class="badge {{ $item->type === 'agenda' ? 'badge-iuran' : 'badge-income' }}">{{ \App\Models\Announcement::TYPES[$item->type] ?? $item->type }}</span>
                            @if ($item->is_pinned)<span class="badge badge-pending">Disematkan</span>@endif
                            @if ($item->event_date)<span class="muted" style="font-size:12px">Acara: {{ $item->event_date->format('d/m/Y') }}</span>@endif
                            <span class="muted" style="font-size:12px">Diposting {{ $item->created_at->format('d/m/Y') }}</span>
                        </div>
                        <h3 style="margin:0 0 6px;font-size:16px">{{ $item->title }}</h3>
                        <div class="muted" style="white-space:pre-line">{{ $item->body }}</div>
                        @if ($item->photo_path)
                            <img src="{{ asset('storage/'.ltrim($item->photo_path, '/')) }}" alt="Foto {{ $item->title }}" style="display:block;width:min(100%,520px);max-height:360px;margin-top:12px;border-radius:12px;object-fit:cover">
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="pagination"><span>{{ $announcements->total() }} pengumuman</span>{{ $announcements->links() }}</div>
        @endif
    </section>
@endsection
