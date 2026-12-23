<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;

use App\Models\BillPayment;
use App\Support\PaymentSpreadsheetExport;
use App\Support\DueBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

    public function selectCash(Request $request, BillPayment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        abort_unless($payment->status === 'pending', 404);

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

        if ($payment->proof_path) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $bill = $payment->bill()->firstOrFail();
        $paidAmount = $payment->attempts()->where('status', 'settlement')->sum('amount');
        $paymentAmount = (int) $validated['amount'];
        if ($bill->category !== 'Sumbangan/Donasi') {
            $amountDue = $bill->amount - $paidAmount;
            $formattedAmountDue = number_format($amountDue, 0, ',', '.');
            if ($paymentAmount < $amountDue) {
                return redirect()->route('pembayaran.index')->with(
                    'payment_cash_error',
                    'Uang tidak cukup. Nominal yang harus dibayar tepat Rp '.$formattedAmountDue.'.',
                );
            }
            if ($paymentAmount > $amountDue) {
                return redirect()->route('pembayaran.index')->with(
                    'payment_cash_error',
                    'Nominal melebihi tagihan. Nominal yang harus dibayar tepat Rp '.$formattedAmountDue.'.',
                );
            }
        }

        $payment->attempts()->where('status', 'pending')->delete();
        $payment->attempts()->create([
            'order_id' => 'CASH-'.$payment->id.'-'.$validated['confirmation_id'],
            'amount' => $paymentAmount,
            'status' => 'pending',
            'payment_type' => 'Cash',
        ]);
        $payment->update(['payment_method' => 'cash', 'proof_path' => null]);

        return redirect()->route('pembayaran.index')
            ->with('success', 'Nominal Cash dikirim. Admin akan memeriksa dan mengonfirmasi pembayaran.');
    }

    public function submitTransfer(Request $request, BillPayment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        abort_unless($payment->status === 'pending', 404);

        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'proof.mimes' => 'Bukti transfer harus berupa file JPG atau PNG.',
            'proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        if ($payment->proof_path) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $proofPath = $validated['proof']->store('payment-proofs', 'public');
        $payment->update(['payment_method' => 'transfer', 'proof_path' => $proofPath]);

        return redirect()->route('pembayaran.index')
            ->with('success', 'Bukti transfer dikirim. Admin akan memeriksa dan mengonfirmasi pembayaran.');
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
