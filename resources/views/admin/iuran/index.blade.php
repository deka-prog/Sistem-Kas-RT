@extends('layouts.app')
@section('title', 'Daftar Iuran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pengaturan tagihan</div>
            <h1>Daftar Iuran</h1>
            <p class="muted">Iuran bulanan dan sekali bayar otomatis dibuat sebagai tagihan warga aktif.</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('tagihan.index') }}">Pantau pembayaran</a>
            <button class="button" type="button" data-open-due-modal>Tambah Iuran</button>
        </div>
    </div>
    <section class="panel">
        @if ($dues->isEmpty())
            <div class="empty">Belum ada data iuran.</div>
        @else
            <div class="table-wrap"><table id="dues-table">
                <thead><tr><th>No</th><th>Nama Iuran</th><th style="text-align:right">Nominal</th><th>Option</th></tr></thead>
                <tbody>@foreach ($dues as $due)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $due->name }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $types[$due->type] ?? $due->type }}</div></td>
                        <td style="text-align:right">Rp {{ number_format($due->amount, 0, ',', '.') }}</td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('iuran.destroy', $due) }}" data-confirmation-form="due-delete" data-confirmation-name="{{ $due->name }}" data-confirmation-detail="Rp {{ number_format($due->amount, 0, ',', '.') }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

    <dialog class="approval-dialog" id="due-create-dialog" aria-labelledby="due-create-title">
        <form method="POST" action="{{ route('iuran.store') }}" class="approval-dialog-content">
            @csrf
            <h2 id="due-create-title" style="font-size:19px;margin-bottom:18px">Tambah Iuran</h2>
            <div class="field" style="margin-bottom:12px"><label for="due-name">Nama Iuran</label><input id="due-name" name="name" value="{{ old('name') }}" placeholder="Nama Iuran" maxlength="120" required></div>
            <div class="field" style="margin-bottom:12px"><label for="due-amount">Nominal Iuran</label><input id="due-amount" name="amount" value="{{ old('amount') }}" inputmode="numeric" placeholder="Nominal Iuran" required></div>
            <div class="field"><label for="due-type">Tipe Iuran</label><select id="due-type" name="type" required><option value="">Pilih Tipe Iuran</option>@foreach ($types as $value => $label)<option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="approval-dialog-actions" style="justify-content:space-between">
                <button class="button button-secondary" type="button" data-close-due-modal>Batal</button>
                <button class="button" type="submit">Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog class="approval-dialog" id="due-delete-dialog" data-confirmation-dialog="due-delete" aria-labelledby="due-delete-title">
        <div class="approval-dialog-content">
            <h2 id="due-delete-title">Hapus iuran?</h2>
            <p class="approval-dialog-copy">Iuran ini akan dihapus dari daftar dan tidak dapat dibatalkan.</p>
            <div class="approval-dialog-person"><span class="approval-person-copy"><strong data-confirmation-name></strong><span data-confirmation-detail></span></span></div>
            <div class="approval-dialog-actions">
                <button class="button button-secondary" type="button" data-confirmation-cancel autofocus>Kembali</button>
                <button class="button button-danger" type="button" data-confirmation-submit>Ya, hapus iuran</button>
            </div>
        </div>
    </dialog>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <style>
        #dues-table_wrapper{padding:12px 16px}
        #dues-table_wrapper .dataTables_filter input,#dues-table_wrapper .dataTables_length select{width:auto;padding:5px 8px;border-radius:4px}
        #dues-table_wrapper table.dataTable thead th{text-transform:none;letter-spacing:0;font-size:13px;color:#212529}
    </style>
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script>
        if (document.getElementById('dues-table')) {
            $('#dues-table').DataTable({columnDefs:[{orderable:false,targets:3}]});
        }
        const dueDialog = document.getElementById('due-create-dialog');
        document.querySelector('[data-open-due-modal]').addEventListener('click', () => dueDialog.showModal());
        document.querySelector('[data-close-due-modal]').addEventListener('click', () => dueDialog.close());
        @if ($errors->any())
            dueDialog.showModal();
        @endif
    </script>
@endpush
