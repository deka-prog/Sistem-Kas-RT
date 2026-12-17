<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;

use App\Models\BillPayment;
use App\Models\CashTransaction;
use App\Support\PaymentSpreadsheetExport;
use App\Support\DueBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResidentPaymentController extends Controller
{
    public function index(Request $request, DueBillingService $billing): View
    {
        $billing->syncCurrentDues();

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,paid'],
        ]);
        $userPayments = BillPayment::query()->where('user_id', $request->user()->id);
        $payments = (clone $userPayments)
            ->with([
                'bill.due',
                'latestAttempt',
                'attempts' => fn ($query) => $query->where('status', 'settlement'),
            ])
            ->when(
                ($filters['status'] ?? null) !== null,
                fn ($query) => $query->where('status', $filters['status']),
            )
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('warga.pembayaran.index', [
            'payments' => $payments,
            'filters' => ['status' => $filters['status'] ?? ''],
            'pendingCount' => (clone $userPayments)->where('status', 'pending')->count(),
            'paidCount' => (clone $userPayments)->where('status', 'paid')->count(),
            'totalCount' => (clone $userPayments)->count(),
        ]);
    }

    public function confirm(Request $request, BillPayment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        $amount = $request->input('amount');
        if (is_string($amount)) {
            $amount = trim($amount);

            if (preg_match('/^\d{1,3}(?:\.\d{3})+$/D', $amount)) {
                $request->merge(['amount' => str_replace('.', '', $amount)]);
            }
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'confirmation_id' => ['required', 'uuid'],
        ], [
            'amount.integer' => 'Nominal harus berupa angka bulat, contoh: 10000 atau 10.000.',
        ]);
        $confirmationId = 'MANUAL-'.$payment->id.'-'.$validated['confirmation_id'];

        return DB::transaction(function () use ($payment, $request, $validated, $confirmationId): RedirectResponse {
            $lockedPayment = BillPayment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($lockedPayment->user_id === $request->user()->id, 404);

            $existingAttempt = $lockedPayment->attempts()->where('order_id', $confirmationId)->first();
            if ($existingAttempt?->status === 'settlement') {
                return redirect()->route('pembayaran.index')
                    ->with('success', 'Konfirmasi pembayaran ini sudah pernah dicatat.');
            }
            abort_unless($lockedPayment->status === 'pending', 404);

            $bill = $lockedPayment->bill()->lockForUpdate()->firstOrFail();
            $paidAmount = $lockedPayment->attempts()->where('status', 'settlement')->sum('amount');
            $paymentAmount = (int) $validated['amount'];
            $amountDue = $bill->amount - $paidAmount;
            if ($paymentAmount < $amountDue) {
                return back()->withErrors(['amount' => 'Uang tidak cukup. Nominal yang harus dibayar tepat Rp '.number_format($amountDue, 0, ',', '.').'.']);
            }
            if ($paymentAmount > $amountDue) {
                return back()->withErrors(['amount' => 'Nominal melebihi tagihan. Nominal yang harus dibayar tepat Rp '.number_format($amountDue, 0, ',', '.').'.']);
            }

            $attempt = $lockedPayment->attempts()->create([
                'order_id' => $confirmationId,
                'amount' => $paymentAmount,
                'status' => 'settlement',
                'payment_type' => 'Konfirmasi manual',
            ]);
            $transaction = CashTransaction::create([
                'type' => 'income',
                'category' => $bill->category,
                'description' => $bill->description.' - '.$lockedPayment->resident_name,
                'amount' => $attempt->amount,
                'transaction_date' => now()->toDateString(),
                'resident_id' => $lockedPayment->resident_id,
                'created_by' => $bill->created_by,
            ]);

            $paidAmount += $attempt->amount;
            $isFullyPaid = $paidAmount >= $bill->amount;
            $lockedPayment->update([
                'status' => $isFullyPaid ? 'paid' : 'pending',
                'paid_at' => $isFullyPaid ? now() : null,
                'payment_type' => 'Konfirmasi manual',
                'cash_transaction_id' => $transaction->id,
            ]);

            return redirect()->route('pembayaran.index')
                ->with('success', 'Pembayaran berhasil dikonfirmasi dan langsung dicatat sebagai pemasukan kas.');
        });
    }

    public function invoice(Request $request, BillPayment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id && $payment->status === 'paid', 404);
        $payment->load([
            'bill',
            'cashTransaction',
            'attempts' => fn ($query) => $query->where('status', 'settlement'),
        ]);

        return Pdf::loadView('warga.pembayaran.invoice', compact('payment'))
            ->setPaper('a4')
            ->download('invoice-kas-rt-'.$payment->id.'.pdf');
    }

    public function export(PaymentSpreadsheetExport $export): StreamedResponse
    {
        return $export->download();
    }
}
