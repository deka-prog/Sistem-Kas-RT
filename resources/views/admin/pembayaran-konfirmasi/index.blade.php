@extends('admin.layout.main')

@section('title', 'Konfirmasi Pembayaran')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Konfirmasi Pembayaran</h1>
            <p class="muted">Konfirmasi pembayaran warga yang masih menunggu.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>Pembayaran menunggu konfirmasi</h2></div>
        @if ($payments->isEmpty())
            <div class="empty">Tidak ada pembayaran yang menunggu konfirmasi.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Warga</th><th>Tagihan</th><th>Jatuh tempo</th><th style="text-align:right">Nominal</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($payments as $payment)
                    @php
                        $paidAmount = $payment->attempts->where('status', 'settlement')->sum('amount');
                        $remainingAmount = max(0, $payment->bill->amount - $paidAmount);
                        $isFlexibleDonation = $payment->bill->category === 'Sumbangan/Donasi';
                        $isTransfer = $payment->payment_method === 'transfer';
                        $hasSubmittedAmount = $payment->latestAttempt?->status === 'pending';
                        $submittedAmount = $hasSubmittedAmount ? $payment->latestAttempt->amount : $remainingAmount;
                    @endphp
                    <tr>
                        <td>{{ $payment->resident?->name ?? $payment->resident_name }}</td>
                        <td style="white-space:normal;min-width:220px">{{ $payment->bill->description }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $payment->bill->category }}</div></td>
                        <td>{{ $payment->bill->due_date->format('d/m/Y') }}</td>
                        <td style="text-align:right;font-weight:650">
                            @if ($isFlexibleDonation && $hasSubmittedAmount)
                                Rp {{ number_format($submittedAmount, 0, ',', '.') }}
                            @elseif ($isFlexibleDonation)
                                Nominal bebas
                            @else
                                Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                            @endif
                        </td>
                        <td>
                            <button class="button button-small" type="button"
                                data-payment-confirmation-trigger
                                data-confirm-action="{{ route('konfirmasi-pembayaran.confirm', $payment) }}"
                                data-reject-action="{{ route('konfirmasi-pembayaran.reject', $payment) }}"
                                data-amount="{{ $submittedAmount }}"
                                data-flexible="{{ $isFlexibleDonation ? 'true' : 'false' }}"
                                data-proof-url="{{ $isTransfer ? asset('storage/'.ltrim($payment->proof_path, '/')) : '' }}"
                                data-confirmation-id="{{ Illuminate\Support\Str::uuid() }}">Konfirmasi</button>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

    <dialog class="approval-dialog" id="admin-payment-confirmation-dialog" aria-labelledby="admin-payment-confirmation-title" aria-describedby="admin-payment-confirmation-description">
        <div class="approval-dialog-content">
            <div class="approval-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M4.5 7.5h15v11h-15zM4.5 10.5h15M8 15h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8 4.5v3m8-3v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="approval-dialog-eyebrow">Konfirmasi admin</div>
            <h2 id="admin-payment-confirmation-title">Konfirmasi pembayaran?</h2>
            <p class="approval-dialog-copy" id="admin-payment-confirmation-description">Periksa bukti transfer dan nominal, lalu pilih apakah pembayaran sudah lunas.</p>
            <button class="receipt-preview-trigger" type="button" data-admin-proof-preview data-receipt-preview hidden>Lihat bukti transfer</button>
            <form id="admin-payment-confirm-form" method="POST" action="" data-admin-payment-confirm-form style="margin-top:18px">
                @csrf
                <input type="hidden" name="confirmation_id" data-admin-confirmation-id>
                <div class="field">
                    <label for="admin-payment-amount">Nominal pembayaran (Rp) *</label>
                    <input id="admin-payment-amount" type="text" name="amount" inputmode="numeric" required>
                </div>
            </form>
            <div class="approval-dialog-actions">
                <button class="button button-secondary" type="button" data-admin-payment-back>Kembali</button>
                <form method="POST" action="" data-admin-payment-reject-form>
                    @csrf
                    <button class="button button-danger" type="submit">Tolak</button>
                </form>
                <button class="button" type="submit" form="admin-payment-confirm-form">Lunas</button>
            </div>
        </div>
    </dialog>

    @include('layouts._receipt-preview')
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('admin-payment-confirmation-dialog');
            if (!dialog) return;

            const confirmForm = dialog.querySelector('[data-admin-payment-confirm-form]');
            const rejectForm = dialog.querySelector('[data-admin-payment-reject-form]');
            const amountInput = dialog.querySelector('#admin-payment-amount');
            const confirmationId = dialog.querySelector('[data-admin-confirmation-id]');
            const proofButton = dialog.querySelector('[data-admin-proof-preview]');

            document.querySelectorAll('[data-payment-confirmation-trigger]').forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    confirmForm.action = trigger.dataset.confirmAction;
                    rejectForm.action = trigger.dataset.rejectAction;
                    confirmationId.value = trigger.dataset.confirmationId;
                    amountInput.value = trigger.dataset.amount;
                    amountInput.readOnly = false;

                    if (trigger.dataset.proofUrl) {
                        proofButton.hidden = false;
                        proofButton.dataset.receiptUrl = trigger.dataset.proofUrl;
                        proofButton.dataset.receiptKind = 'image';
                    } else {
                        proofButton.hidden = true;
                        delete proofButton.dataset.receiptUrl;
                    }

                    dialog.showModal();
                });
            });

            dialog.querySelectorAll('[data-admin-payment-reject-form] button').forEach((button) => {
                button.addEventListener('click', () => dialog.close());
            });
            dialog.querySelector('[data-admin-payment-back]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
@endpush
