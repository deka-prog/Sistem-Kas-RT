@php($isEdit = $announcement->exists)
@extends('layouts.app')
@section('title', $isEdit ? 'Ubah Pengumuman' : 'Buat Pengumuman')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>{{ $isEdit ? 'Ubah Pengumuman' : 'Buat Pengumuman' }}</h1>
            <p class="muted">Tampil di dashboard dan halaman Pengumuman warga.</p>
        </div>
    </div>
    <section class="panel" style="padding:22px;max-width:640px">
        <form method="POST" action="{{ $isEdit ? route('pengumuman.update', $announcement) : route('pengumuman.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            @php($selectedType = old('type', $announcement->type ?? 'info'))
            <div class="form-grid">
                <div class="field">
                    <label for="announcement-type">Jenis *</label>
                    <select id="announcement-type" name="type" required>
                        @foreach (\App\Models\Announcement::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field" id="announcement-date-field">
                    <label for="announcement-date">Tanggal acara <span id="announcement-date-required-mark" @if ($selectedType !== 'agenda') hidden @endif>*</span></label>
                    <input id="announcement-date" name="event_date" type="date" value="{{ old('event_date', $announcement->event_date?->format('Y-m-d')) }}" @required($selectedType === 'agenda')>
                    <p class="muted" style="font-size:12px">Isi jika pengumuman berkaitan dengan acara mendatang. Tanggal wajib untuk jenis Agenda.</p>
                </div>
                <div class="field field-wide">
                    <label for="announcement-title">Judul *</label>
                    <input id="announcement-title" name="title" value="{{ old('title', $announcement->title) }}" maxlength="255" placeholder="Contoh: Kerja bakti Minggu pagi" required>
                </div>
                <div class="field field-wide">
                    <label for="announcement-body">Isi *</label>
                    <textarea id="announcement-body" name="body" maxlength="5000" required>{{ old('body', $announcement->body) }}</textarea>
                </div>
                <div class="field field-wide">
                    <label for="announcement-photo">Foto pengumuman (JPG atau PNG, maks. 2 MB)</label>
                    <input id="announcement-photo" name="photo" type="file" accept=".jpg,.jpeg,.png">
                    @if ($isEdit && $announcement->photo_path)
                        <div style="margin-top:10px">
                            <img src="{{ asset('storage/'.ltrim($announcement->photo_path, '/')) }}" alt="Foto pengumuman" style="width:180px;height:120px;object-fit:cover;border-radius:10px">
                            <label style="display:block;margin-top:8px;font-weight:500"><input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini</label>
                        </div>
                    @endif
                </div>
                <div class="field field-wide">
                    <label style="font-weight:500"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned))> Sematkan di bagian atas</label>
                </div>
            </div>
            <div class="form-actions">
                <button class="button" type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Terbitkan' }}</button>
                <a class="button button-secondary" href="{{ route('pengumuman.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
@push('scripts')
    <script>
        const typeSelect = document.getElementById('announcement-type');
        const eventDate = document.getElementById('announcement-date');
        const requiredMark = document.getElementById('announcement-date-required-mark');
        const syncEventDate = () => {
            const isAgenda = typeSelect.value === 'agenda';
            eventDate.required = isAgenda;
            requiredMark.hidden = !isAgenda;
        };
        typeSelect.addEventListener('change', syncEventDate);
        syncEventDate();
    </script>
@endpush
