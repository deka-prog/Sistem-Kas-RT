@extends('admin.layout.main')
@section('title', 'Ubah Iuran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pengaturan tagihan</div>
            <h1>Ubah Iuran</h1>
            <p class="muted">Perubahan iuran akan disinkronkan ke tagihan warga yang sesuai.</p>
        </div>
    </div>
    <section class="panel" style="padding:22px;max-width:560px">
        <form method="POST" action="{{ route('iuran.update', $due) }}">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="due-name">Nama Iuran *</label>
                    <input id="due-name" name="name" value="{{ old('name', $due->name) }}" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="due-amount">Nominal Iuran (Rp) *</label>
                    <input id="due-amount" name="amount" value="{{ old('amount', $due->amount) }}" inputmode="numeric" required>
                </div>
                @if ($due->isOneTimeCategory())
                    <div class="field">
                        <label>Tipe Iuran</label>
                        <input type="text" value="Sekali bayar" readonly>
                        <input type="hidden" name="type" value="one_time">
                    </div>
                @else
                    <div class="field">
                        <label for="due-type">Tipe Iuran *</label>
                        <select id="due-type" name="type" required>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $due->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="form-actions">
                <button class="button" type="submit">Simpan perubahan</button>
                <a class="button button-secondary" href="{{ route('iuran.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
