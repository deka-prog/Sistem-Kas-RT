@extends('layouts.app')
@section('title', 'Pengumuman & Agenda')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Pengumuman &amp; Agenda RT</h1>
            <p class="muted">Informasi yang dibuat di sini tampil di dashboard dan halaman Pengumuman warga. Pengumuman yang disematkan selalu berada di paling atas.</p>
        </div>
        <a class="button" href="{{ route('pengumuman.create') }}">Buat pengumuman</a>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>Semua pengumuman</h2></div>
        @if ($announcements->isEmpty())
            <div class="empty">Belum ada pengumuman. Buat yang pertama agar dashboard warga tidak sepi.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Jenis</th><th>Judul</th><th>Tanggal acara</th><th>Dibuat</th><th>Oleh</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($announcements as $announcement)
                    <tr>
                        <td>
                            <span class="badge {{ $announcement->type === 'agenda' ? 'badge-iuran' : 'badge-income' }}">{{ \App\Models\Announcement::TYPES[$announcement->type] ?? $announcement->type }}</span>
                            @if ($announcement->is_pinned)<span class="badge badge-pending">Disematkan</span>@endif
                        </td>
                        <td style="white-space:normal;min-width:240px"><strong>{{ $announcement->title }}</strong><div class="muted" style="font-size:12px;margin-top:3px">{{ \Illuminate\Support\Str::limit($announcement->body, 90) }}</div></td>
                        <td>{{ $announcement->event_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $announcement->created_at->format('d/m/Y') }}</td>
                        <td>{{ $announcement->creator?->name ?? '-' }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary button-small" href="{{ route('pengumuman.edit', $announcement) }}">Ubah</a>
                                <form class="inline" method="POST" action="{{ route('pengumuman.destroy', $announcement) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                                    @csrf @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination"><span>{{ $announcements->total() }} pengumuman</span>{{ $announcements->links() }}</div>
        @endif
    </section>
@endsection
