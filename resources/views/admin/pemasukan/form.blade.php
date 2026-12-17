@php($isEdit = $income->exists)
@extends('layouts.app')
@section('title', $isEdit ? 'Ubah Pemasukan' : 'Catat Pemasukan')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>{{ $isEdit ? 'Ubah Pemasukan' : 'Catat Pemasukan' }}</h1>
            <p class="muted">Pemasukan langsung dicatat ke kas dan menambah saldo.</p>
        </div>
    </div>
    <section class="panel" style="padding:22px;max-width:560px">
        <form method="POST" action="{{ $isEdit ? route('pemasukan.update', $income) : route('pemasukan.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <div class="form-grid">
                <div class="field">
                    <label for="income-category">Kategori *</label>
                    <select id="income-category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $income->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="income-date">Tanggal pemasukan *</label>
                    <input id="income-date" name="transaction_date" type="date" value="{{ old('transaction_date', $income->transaction_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="field field-wide">
                    <label for="income-description">Keterangan *</label>
                    <input id="income-description" name="description" value="{{ old('description', $income->description) }}" maxlength="255" placeholder="Contoh: Donasi Bapak Andi untuk kerja bakti" required>
                </div>
                <div class="field field-wide">
                    <label for="income-amount">Jumlah pemasukan (Rp) *</label>
                    <input id="income-amount" name="amount" value="{{ old('amount', $income->amount) }}" type="text" inputmode="numeric" maxlength="15" placeholder="Contoh: 100000 atau 100.000" required>
                </div>
            </div>
            <div class="form-actions">
                <button class="button" type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Catat pemasukan' }}</button>
                <a class="button button-secondary" href="{{ route('pemasukan.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
