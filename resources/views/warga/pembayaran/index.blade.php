@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pembayaran warga</div>
            <h1>Transaksi saya</h1>
            <p class="muted">Iuran yang dibuat admin akan muncul di sini dan statusnya langsung tersinkron di daftar tagihan admin.</p>
        </div>
        <a class="button button-secondary" href="{{ route('pembayaran.export') }}">Ekspor Excel pembayaran warga</a>
    </div>
    @if (session('payment_cash_error'))
        <div class="alert alert-error" role="alert">{{ session('payment_cash_error') }}</div>
    @endif
    <section class="grid cards payment-summary" aria-label="Ringkasan pembayaran">
        <a class="card payment-summary-card {{ $filters['status'] === '' ? 'is-selected' : '' }}" href="{{ route('pembayaran.index') }}">
            <span class="card-label">Semua iuran</span><strong class="card-value">{{ $totalCount }}</strong>
        </a>
        <a class="card payment-summary-card {{ $filters['status'] === 'pending' ? 'is-selected' : '' }}" href="{{ route('pembayaran.index', ['status' => 'pending']) }}">
            <span class="card-label">Belum lunas</span><strong class="card-value negative">{{ $pendingCount }}</strong>
        </a>
        <a class="card payment-summary-card {{ $filters['status'] === 'paid' ? 'is-selected' : '' }}" href="{{ route('pembayaran.index', ['status' => 'paid']) }}">
            <span class="card-label">Sudah lunas</span><strong class="card-value positive">{{ $paidCount }}</strong>
        </a>
    </section>
    <section class="panel">
        @if ($payments->isEmpty())
            <div class="empty">{{ $filters['status'] !== '' ? 'Tidak ada pembayaran dengan status ini.' : 'Belum ada iuran atau tagihan untuk akun Anda.' }}</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Iuran / tagihan</th><th>Nominal</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php
                                $bill = $payment->bill;
                                $attempt = $payment->latestAttempt;
                                $paidAmount = $payment->attempts->sum('amount');
                                $remainingAmount = max(0, $bill->amount - $paidAmount);
                                $isFlexibleDonation = $bill->category === 'Sumbangan/Donasi';
                                $late = $payment->status !== 'paid' && $bill->due_date->lt(today());
                            @endphp
                            <tr class="{{ $late ? 'payment-row-late' : '' }}">
                                <td style="font-weight:650">
                                    {{ $bill->description }}
                                    <div class="muted payment-category">{{ $bill->category }}</div>
                                    @if ($bill->due)
                                        <span class="badge badge-iuran">{{ $bill->due->type === 'monthly' ? 'Bulanan' : 'Sekali bayar' }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($isFlexibleDonation)
                                        Nominal bebas
                                    @else
                                        Rp {{ number_format($bill->amount, 0, ',', '.') }}
                                    @endif
                                    @if ($paidAmount > 0 && $payment->status !== 'paid')
                                        <div class="muted" style="font-size:12px;margin-top:3px">Terbayar Rp {{ number_format($paidAmount, 0, ',', '.') }}</div>
                                        <div class="muted" style="font-size:12px">Sisa Rp {{ number_format($remainingAmount, 0, ',', '.') }}</div>
                                    @endif
                                </td>
                                <td>{{ $bill->due_date->format('d/m/Y') }}</td>
                                <td>
                                    @if ($payment->status === 'paid')
                                        <span class="badge badge-active">Lunas</span>
                                    @elseif ($paidAmount > 0)
                                        @if ($late)
                                            <span class="badge badge-expense">Terlambat</span>
                                        @endif
                                        <span class="badge badge-inactive">Dibayar sebagian</span>
                                    @elseif ($late)
                                        <span class="badge badge-expense">Terlambat</span>
                                    @elseif ($attempt?->status === 'pending')
                                        <span class="badge badge-inactive">Menunggu pembayaran</span>
                                    @elseif ($payment->payment_method === 'transfer')
                                        <span class="badge badge-inactive">Menunggu konfirmasi transfer</span>
                                    @elseif ($payment->payment_method === 'cash')
                                        <span class="badge badge-inactive">Menunggu konfirmasi Cash</span>
                                    @else
                                        <span class="badge badge-inactive">Belum bayar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->status === 'paid')
                                        <a class="button button-secondary button-small" href="{{ route('pembayaran.invoice', $payment) }}">Unduh invoice PDF</a>
                                    @elseif ($payment->payment_method === 'transfer')
                                        @if ($payment->proof_path)
                                            @php($proofUrl = asset('storage/'.ltrim($payment->proof_path, '/')))
                                            <button class="receipt-preview-trigger" type="button" data-receipt-preview data-receipt-url="{{ $proofUrl }}" data-receipt-kind="image">Lihat bukti transfer</button>
                                        @endif
                                    @elseif ($payment->payment_method === 'cash')
                                        <span class="muted" style="font-size:12px">Menunggu konfirmasi admin.</span>
                                    @else
                                        <button class="button button-small" type="button" data-payment-method-trigger data-transfer-action="{{ route('pembayaran.transfer', $payment) }}" data-cash-action="{{ route('pembayaran.cash', $payment) }}" data-remaining="{{ $remainingAmount }}" data-flexible="{{ $isFlexibleDonation ? 'true' : 'false' }}" data-confirmation-id="{{ Illuminate\Support\Str::uuid() }}">Konfirmasi pembayaran</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination"><span>{{ $payments->total() }} transaksi</span>{{ $payments->links() }}</div>
        @endif
    </section>

    <dialog class="approval-dialog" id="payment-method-dialog" aria-labelledby="payment-method-title">
        <div class="approval-dialog-content">
            <div class="approval-dialog-eyebrow">Konfirmasi pembayaran</div>
            <h2 id="payment-method-title">Pilih metode pembayaran</h2>
            <div class="field" style="margin-top:18px">
                <label for="payment-method-select">Metode pembayaran *</label>
                <select id="payment-method-select" data-payment-method-select>
                    <option value="transfer">Transfer</option>
                    <option value="cash">Cash</option>
                </select>
            </div>
            <p class="muted" style="margin-top:12px" data-payment-due></p>
            <form method="POST" action="" enctype="multipart/form-data" data-payment-transfer-form style="margin-top:18px">
                @csrf
                <div class="field">
                    <label for="payment-proof">Bukti transfer *</label>
                    <input id="payment-proof" type="file" name="proof" accept=".jpg,.jpeg,.png" required>
                </div>
                <div class="approval-dialog-actions">
                    <button class="button button-secondary" type="button" data-payment-method-cancel>Kembali</button>
                    <button class="button" type="submit">Kirim bukti transfer</button>
                </div>
            </form>
            <form method="POST" action="" data-payment-cash-form style="margin-top:18px" hidden>
                @csrf
                <input type="hidden" name="confirmation_id" data-payment-confirmation-id>
                <div class="field">
                    <label for="payment-cash-amount">Nominal pembayaran (Rp) *</label>
                    <input id="payment-cash-amount" type="text" name="amount" inputmode="numeric" required>
                </div>
                <div class="alert alert-error" style="margin:8px 0 0" data-payment-cash-error role="alert" hidden></div>
                <div class="approval-dialog-actions">
                    <button class="button button-secondary" type="button" data-payment-method-cancel>Kembali</button>
                    <button class="button" type="submit">Kirim pembayaran Cash</button>
                </div>
            </form>
        </div>
    </dialog>

    @include('layouts._receipt-preview')
@endsection

@push('styles')
    <style>
        .payment-row-late td:first-child{box-shadow:inset 3px 0 0 #dc3545}
        td .button{white-space:nowrap}
        @media(max-width:560px){.topline{flex-direction:column;align-items:stretch}.topline .button{width:100%}th,td{padding:11px 12px}}
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('payment-method-dialog');
            if (!dialog) return;

            const select = dialog.querySelector('[data-payment-method-select]');
            const transferForm = dialog.querySelector('[data-payment-transfer-form]');
            const cashForm = dialog.querySelector('[data-payment-cash-form]');
            const amountInput = dialog.querySelector('#payment-cash-amount');
            const confirmationId = dialog.querySelector('[data-payment-confirmation-id]');
            const paymentDue = dialog.querySelector('[data-payment-due]');
            const paymentCashError = dialog.querySelector('[data-payment-cash-error]');

            const showMethod = () => {
                const isTransfer = select.value === 'transfer';
                transferForm.hidden = !isTransfer;
                cashForm.hidden = isTransfer;
            };

            document.querySelectorAll('[data-payment-method-trigger]').forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    transferForm.action = trigger.dataset.transferAction;
                    cashForm.action = trigger.dataset.cashAction;
                    confirmationId.value = trigger.dataset.confirmationId;
                    amountInput.value = trigger.dataset.flexible === 'true' ? '' : trigger.dataset.remaining;
                    cashForm.dataset.remaining = trigger.dataset.remaining;
                    cashForm.dataset.flexible = trigger.dataset.flexible;
                    paymentCashError.hidden = true;
                    paymentDue.textContent = trigger.dataset.flexible === 'true'
                        ? 'Nominal bebas sesuai kemampuan.'
                        : `Nominal yang harus dibayar Rp ${new Intl.NumberFormat('id-ID').format(Number(trigger.dataset.remaining))}.`;
                    select.value = 'transfer';
                    showMethod();
                    dialog.showModal();
                });
            });

            select.addEventListener('change', showMethod);
            cashForm.addEventListener('submit', (event) => {
                if (cashForm.dataset.paymentConfirmed === 'true') {
                    delete cashForm.dataset.paymentConfirmed;

                    return;
                }

                event.preventDefault();
                const normalizedAmount = amountInput.value.trim().replace(/\./g, '');
                const amount = Number(normalizedAmount);
                const remainingAmount = Number(cashForm.dataset.remaining);
                const flexible = cashForm.dataset.flexible === 'true';

                if (!/^\d+$/.test(normalizedAmount) || amount < 1) {
                    paymentCashError.textContent = 'Masukkan nominal tagihan dalam angka bulat.';
                    paymentCashError.hidden = false;
                    amountInput.focus();

                    return;
                }

                if (!flexible) {
                    const formattedAmountDue = new Intl.NumberFormat('id-ID').format(remainingAmount);
                    if (amount < remainingAmount) {
                        paymentCashError.textContent = `Uang tidak cukup. Nominal yang harus dibayar tepat Rp ${formattedAmountDue}.`;
                        paymentCashError.hidden = false;
                        amountInput.focus();

                        return;
                    }
                    if (amount > remainingAmount) {
                        paymentCashError.textContent = `Nominal melebihi tagihan. Nominal yang harus dibayar tepat Rp ${formattedAmountDue}.`;
                        paymentCashError.hidden = false;
                        amountInput.focus();

                        return;
                    }
                }

                amountInput.value = normalizedAmount;
                cashForm.dataset.paymentConfirmed = 'true';
                cashForm.requestSubmit();
            });
            dialog.querySelectorAll('[data-payment-method-cancel]').forEach((button) => {
                button.addEventListener('click', () => dialog.close());
            });
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
@endpush
