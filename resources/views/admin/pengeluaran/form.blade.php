@php($isEdit = $expense->exists)
@extends('admin.layout.main')
@section('title', $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>{{ $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran' }}</h1>
            <p class="muted">Pengeluaran langsung dicatat ke kas dan mengurangi sisa saldo.</p>
        </div>
    </div>
    <section class="panel" style="padding:22px;max-width:560px">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('pengeluaran.update', $expense) : route('pengeluaran.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="field">
                    <label for="expense-category">Kategori *</label>
                    <select id="expense-category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $expense->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="expense-date">Tanggal pengeluaran *</label>
                    <input id="expense-date" name="transaction_date" type="date" value="{{ old('transaction_date', $expense->transaction_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="field field-wide">
                    <label for="expense-description">Keterangan *</label>
                    <input id="expense-description" name="description" value="{{ old('description', $expense->description) }}" maxlength="255" placeholder="Contoh: Beli lampu jalan gang 3" required>
                </div>
                <div class="field field-wide">
                    <label for="expense-amount">Jumlah pengeluaran (Rp) *</label>
                    <input id="expense-amount" name="amount" value="{{ old('amount', $expense->amount) }}" type="text" inputmode="numeric" maxlength="15" placeholder="Contoh: 50000 atau 50.000" required>
                </div>
                <div class="field field-wide">
                    <label for="expense-resident">Warga terkait</label>
                    <select id="expense-resident" name="resident_id">
                        <option value="">Tidak terkait warga tertentu</option>
                        @foreach ($residents as $resident)
                            <option value="{{ $resident->id }}" @selected((string) old('resident_id', $expense->resident_id) === (string) $resident->id)>{{ $resident->name }}{{ $resident->status === 'inactive' ? ' (Nonaktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field-wide">
                    <label for="expense-receipt">Nota / bukti (JPG, PNG, PDF, maks. 2 MB)</label>
                    <input id="expense-receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf">
                    @if ($isEdit && $expense->receipt_path)
                        <p class="muted" style="font-size:12px">Nota saat ini: <a href="{{ asset('storage/'.ltrim($expense->receipt_path, '/')) }}" target="_blank" rel="noopener" style="text-decoration:underline">lihat</a>
                            &nbsp;<label style="font-weight:500"><input type="checkbox" name="remove_receipt" value="1"> Hapus nota</label></p>
                    @endif
                </div>
            </div>
            <div class="form-actions">
                <button class="button" type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Catat pengeluaran' }}</button>
                <a class="button button-secondary" href="{{ route('pengeluaran.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
