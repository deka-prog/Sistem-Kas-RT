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
                                    Rp {{ number_format($bill->amount, 0, ',', '.') }}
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
                                    @else
                                        <span class="badge badge-inactive">Belum bayar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->status === 'paid')
                                        <a class="button button-secondary button-small" href="{{ route('pembayaran.invoice', $payment) }}">Unduh invoice PDF</a>
                                    @else
                                        <form method="POST" action="{{ route('pembayaran.confirm', $payment) }}" data-payment-confirmation data-payment-description="{{ $bill->description }}" data-payment-remaining="{{ $remainingAmount }}">
                                            @csrf
                                            <input type="hidden" name="amount" data-payment-submitted-amount>
                                            <input type="hidden" name="confirmation_id" value="{{ Illuminate\Support\Str::uuid() }}">
                                            <button class="button button-small" type="submit">{{ $paidAmount > 0 ? 'Konfirmasi sisa pembayaran' : 'Konfirmasi pembayaran' }}</button>
                                        </form>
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

    <dialog class="approval-dialog" id="payment-amount-dialog" aria-labelledby="payment-amount-title" aria-describedby="payment-amount-description">
        <div class="approval-dialog-content">
            <div class="approval-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M4.5 7.5h15v11h-15zM4.5 10.5h15M8 15h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8 4.5v3m8-3v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="approval-dialog-eyebrow">Konfirmasi pembayaran</div>
            <h2 id="payment-amount-title">Masukkan nominal pembayaran</h2>
            <p class="approval-dialog-copy" id="payment-amount-description">Nominal harus sama persis dengan sisa tagihan. Uang yang kurang atau nominal yang berlebih tidak dapat dikonfirmasi.</p>
            <div class="approval-dialog-person">
                <span class="approval-person-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M4 19.5h16M6.5 16V9.5h3V16m2-10.5h3V16m2-3h3V16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="approval-person-copy">
                    <strong data-payment-description></strong>
                    <span data-payment-remaining></span>
                </span>
            </div>
            <div class="field" style="margin-top:18px">
                <label for="payment-amount-input">Nominal yang harus dibayar (Rp)</label>
                <input id="payment-amount-input" type="text" inputmode="numeric" autocomplete="off" placeholder="Sesuai nominal tagihan" required>
                <span class="muted" style="font-size:12px" data-payment-hint></span>
                <div class="alert alert-error" style="margin:8px 0 0" data-payment-error role="alert" hidden></div>
            </div>
            <div class="approval-dialog-actions">
                <button class="button button-secondary" type="button" data-payment-cancel autofocus>Kembali</button>
                <button class="button" type="button" data-payment-confirm>Saya sudah membayar</button>
            </div>
        </div>
    </dialog>

    <script>
        const paymentAmountDialog = document.getElementById('payment-amount-dialog');

        if (paymentAmountDialog && typeof paymentAmountDialog.showModal === 'function') {
            let activePaymentForm = null;
            let activePaymentSubmitter = null;
            const amountInput = document.getElementById('payment-amount-input');
            const paymentError = paymentAmountDialog.querySelector('[data-payment-error]');

            document.querySelectorAll('[data-payment-confirmation]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.paymentConfirmed === 'true') {
                        delete form.dataset.paymentConfirmed;

                        return;
                    }

                    event.preventDefault();
                    activePaymentForm = form;
                    activePaymentSubmitter = event.submitter || form.querySelector('[type="submit"]');
                    paymentError.hidden = true;
                    amountInput.value = String(Number(form.dataset.paymentRemaining));
                    amountInput.max = form.dataset.paymentRemaining;
                    paymentAmountDialog.querySelector('[data-payment-description]').textContent = form.dataset.paymentDescription;
                    paymentAmountDialog.querySelector('[data-payment-remaining]').textContent = `Sisa transaksi Rp ${new Intl.NumberFormat('id-ID').format(Number(form.dataset.paymentRemaining))}`;
                    paymentAmountDialog.querySelector('[data-payment-hint]').textContent = `Bayar tepat Rp ${new Intl.NumberFormat('id-ID').format(Number(form.dataset.paymentRemaining))}.`;
                    paymentAmountDialog.showModal();
                    amountInput.focus();
                });
            });

            paymentAmountDialog.querySelector('[data-payment-cancel]').addEventListener('click', () => paymentAmountDialog.close());
            paymentAmountDialog.querySelector('[data-payment-confirm]').addEventListener('click', () => {
                if (!activePaymentForm) {
                    return;
                }

                const normalizedAmount = amountInput.value.trim().replace(/\./g, '');
                const amount = Number(normalizedAmount);
                const remainingAmount = Number(activePaymentForm.dataset.paymentRemaining);
                if (!/^\d+$/.test(normalizedAmount) || amount < 1) {
                    paymentError.textContent = 'Masukkan nominal tagihan dalam angka bulat.';
                    paymentError.hidden = false;
                    amountInput.focus();

                    return;
                }

                const formattedAmountDue = new Intl.NumberFormat('id-ID').format(remainingAmount);
                if (amount < remainingAmount) {
                    paymentError.textContent = `Uang tidak cukup. Nominal yang harus dibayar Rp ${formattedAmountDue}.`;
                    paymentError.hidden = false;
                    amountInput.focus();

                    return;
                }

                if (amount > remainingAmount) {
                    paymentError.textContent = `Nominal melebihi tagihan. Bayar tepat Rp ${formattedAmountDue}.`;
                    paymentError.hidden = false;
                    amountInput.focus();

                    return;
                }

                activePaymentForm.querySelector('[data-payment-submitted-amount]').value = normalizedAmount;
                activePaymentForm.dataset.paymentConfirmed = 'true';
                activePaymentForm.requestSubmit();
            });
            paymentAmountDialog.addEventListener('close', () => {
                activePaymentForm = null;
                activePaymentSubmitter?.focus();
                activePaymentSubmitter = null;
            });
            paymentAmountDialog.addEventListener('click', (event) => {
                if (event.target === paymentAmountDialog) {
                    paymentAmountDialog.close();
                }
            });
        }
    </script>
@endsection

@push('styles')
    <style>
        .payment-row-late td:first-child{box-shadow:inset 3px 0 0 #dc3545}
        td .button{white-space:nowrap}
        @media(max-width:560px){.topline{flex-direction:column;align-items:stretch}.topline .button{width:100%}th,td{padding:11px 12px}}
    </style>
@endpush
