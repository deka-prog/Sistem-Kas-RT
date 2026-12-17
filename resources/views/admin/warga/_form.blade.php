<form method="POST" action="{{ $resident->exists ? route('warga.update', $resident) : route('warga.store') }}">
    @csrf
    @if ($resident->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label for="name">Nama lengkap *</label><input id="name" name="name" value="{{ old('name', $resident->name) }}" maxlength="255" required></div>
        <div class="field"><label for="nik">NIK</label><input id="nik" name="nik" value="{{ old('nik', $resident->nik) }}" maxlength="32" inputmode="numeric"></div>
        <div class="field field-wide"><label for="address">Alamat *</label><input id="address" name="address" value="{{ old('address', $resident->address) }}" maxlength="255" required></div>
        <div class="field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" value="{{ old('phone', $resident->phone) }}" maxlength="32" type="tel"></div>
        <div class="field"><label for="status">Status *</label><select id="status" name="status" required><option value="active" @selected(old('status', $resident->status ?? 'active') === 'active')>Aktif</option><option value="inactive" @selected(old('status', $resident->status) === 'inactive')>Nonaktif</option></select></div>
    </div>
    <div class="form-actions"><button class="button" type="submit">{{ $resident->exists ? 'Simpan perubahan' : 'Simpan warga' }}</button><a class="button button-secondary" href="{{ route('warga.index') }}">Batal</a></div>
</form>
