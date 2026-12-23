@php($selectedType = $transaction->type === 'expense' ? 'expense' : 'income')
<form method="POST" action="{{ route('transaksi.store') }}" enctype="multipart/form-data">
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
                    <option value="{{ $category }}" data-one-time="{{ in_array($category, \App\Models\Due::ONE_TIME_CATEGORIES, true) ? 'true' : 'false' }}" @selected(old('category', 'Iuran bulanan') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-wide">
            <label for="entry-description">Keterangan *</label>
            <input id="entry-description" name="description" value="{{ old('description') }}" maxlength="255" placeholder="Contoh: Iuran bulanan November 2026" required>
        </div>
        @if ($selectedType === 'income')
            <div class="field field-wide" data-entry-due-type="dropdown">
                <label for="entry-due-type">Tipe Iuran *</label>
                <select id="entry-due-type" name="due_type" required>
                    @foreach ($dueTypes as $value => $label)
                        <option value="{{ $value }}" @selected(old('due_type', 'monthly') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="field" @if ($selectedType === 'income') data-entry-bill-amount @endif>
            <label for="entry-amount">{{ $selectedType === 'expense' ? 'Jumlah pengeluaran' : 'Jumlah tagihan per warga' }} (Rp) *</label>
            <input id="entry-amount" name="amount" value="{{ old('amount') }}" type="text" inputmode="numeric" maxlength="15" placeholder="Contoh: 50000 atau 50.000" required>
        </div>
        @if ($selectedType === 'income')
            <div class="field field-wide" data-entry-flexible-note hidden>
                <p class="muted" style="font-size:12px">Warga menentukan nominal sendiri untuk Sumbangan/Donasi.</p>
            </div>
        @endif
        <div class="field" data-entry-expense-only @if ($selectedType !== 'expense') hidden @endif>
            <label for="entry-date">Tanggal pengeluaran *</label>
            <input id="entry-date" name="transaction_date" type="date" value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d')) }}" @required($selectedType === 'expense') @disabled($selectedType !== 'expense')>
        </div>
        @if ($selectedType === 'expense')
            <div class="field field-wide">
                <label for="entry-receipt">Foto bukti / nota (JPG, PNG, PDF, maks. 2 MB)</label>
                <input id="entry-receipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf">
            </div>
        @endif
    </div>
    <p class="muted" style="margin-top:16px">
        @if ($selectedType === 'expense')
            Pengeluaran akan langsung dicatat dan mengurangi sisa saldo kas.
        @else
            Iuran bulanan dibuat setiap bulan. Iuran sekali bayar dibuat satu kali dan jatuh tempo 2 hari.
        @endif
    </p>
    <div class="form-actions">
        <button class="button" type="submit">{{ $selectedType === 'expense' ? 'Catat pengeluaran' : 'Buat tagihan untuk semua warga' }}</button>
        <a class="button button-secondary" href="{{ route('transaksi.index') }}">Batal</a>
    </div>
</form>

@if ($selectedType === 'income')
    <script>
        (() => {
            const category = document.getElementById('entry-category');
            const amountField = document.querySelector('[data-entry-bill-amount]');
            const amountInput = document.getElementById('entry-amount');
            const flexibleNote = document.querySelector('[data-entry-flexible-note]');
            let dueTypeField = document.querySelector('[data-entry-due-type="dropdown"]');
            const dueTypeTemplate = dueTypeField?.cloneNode(true);

            if (!category || !amountField || !amountInput || !flexibleNote || !dueTypeField || !dueTypeTemplate) return;

            const updateAmount = () => {
                const flexible = category.value === 'Sumbangan/Donasi';
                amountField.hidden = flexible;
                amountInput.disabled = flexible;
                amountInput.required = !flexible;
                flexibleNote.hidden = !flexible;
            };

            const updateDueType = () => {
                const selectedOption = category.options[category.selectedIndex];
                const oneTime = selectedOption?.dataset.oneTime === 'true';

                if (oneTime) {
                    if (dueTypeField?.dataset.entryDueType === 'static') return;

                    const staticField = document.createElement('div');
                    staticField.className = 'field field-wide';
                    staticField.dataset.entryDueType = 'static';
                    staticField.innerHTML = '<label>Tipe Iuran</label><input type="text" value="Sekali bayar" readonly><input type="hidden" name="due_type" value="one_time">';
                    dueTypeField?.replaceWith(staticField);
                    dueTypeField = staticField;

                    return;
                }

                if (dueTypeField?.dataset.entryDueType !== 'dropdown') {
                    const dropdownField = dueTypeTemplate.cloneNode(true);
                    dueTypeField?.replaceWith(dropdownField);
                    dueTypeField = dropdownField;
                }
            };

            category.addEventListener('change', () => {
                updateAmount();
                updateDueType();
            });
            updateAmount();
            updateDueType();
        })();
    </script>
@endif

