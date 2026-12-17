@php($selectedType = $transaction->type === 'expense' ? 'expense' : 'income')
<form method="POST" action="{{ route('transaksi.store') }}">
    @csrf
    <div class="form-grid">
        <div class="field">
            <label for="entry-type-display">Jenis transaksi</label>
            <input id="entry-type-display" type="text" value="{{ $selectedType === 'income' ? 'Pemasukan — tagihan warga' : 'Pengeluaran kas' }}" readonly>
            <input type="hidden" name="type" value="{{ $selectedType }}">
        </div>
        <div class="field">
            <label for="entry-category">Kategori *</label>
            <select id="entry-category" name="category" required>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category', 'Iuran bulanan') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-wide">
            <label for="entry-description">Keterangan *</label>
            <input id="entry-description" name="description" value="{{ old('description') }}" maxlength="255" placeholder="Contoh: Iuran bulanan November 2026" required>
        </div>
        <div class="field">
            <label for="entry-amount">{{ $selectedType === 'expense' ? 'Jumlah pengeluaran' : 'Jumlah tagihan per warga' }} (Rp) *</label>
            <input id="entry-amount" name="amount" value="{{ old('amount') }}" type="text" inputmode="numeric" maxlength="15" placeholder="Contoh: 50000 atau 50.000" required>
        </div>
        <div class="field" data-entry-expense-only @if ($selectedType !== 'expense') hidden @endif>
            <label for="entry-date">Tanggal pengeluaran *</label>
            <input id="entry-date" name="transaction_date" type="date" value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d')) }}" @required($selectedType === 'expense') @disabled($selectedType !== 'expense')>
        </div>
        <div class="field field-wide" data-entry-expense-only @if ($selectedType !== 'expense') hidden @endif>
            <label for="entry-resident">Warga terkait</label>
            <select id="entry-resident" name="resident_id" @disabled($selectedType !== 'expense')>
                <option value="">Tidak terkait warga tertentu</option>
                @foreach ($residents as $resident)
                    <option value="{{ $resident->id }}" @selected((string) old('resident_id') === (string) $resident->id)>{{ $resident->name }}{{ $resident->status === 'inactive' ? ' (Nonaktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted" style="margin-top:16px">
        @if ($selectedType === 'expense')
            Pengeluaran akan langsung dicatat dan mengurangi sisa saldo kas.
        @else
            Tagihan dibuat untuk {{ $residentCount }} warga aktif, jatuh tempo 2 hari, dan masuk sebagai pemasukan setelah pembayaran terkonfirmasi.
        @endif
    </p>
    <div class="form-actions">
        <button class="button" type="submit">{{ $selectedType === 'expense' ? 'Catat pengeluaran' : 'Buat tagihan untuk semua warga' }}</button>
        <a class="button button-secondary" href="{{ route('transaksi.index') }}">Batal</a>
    </div>
</form>

