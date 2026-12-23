<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use App\Models\CashTransaction;
use App\Support\DueBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaymentConfirmationController extends Controller
{
    public function index(DueBillingService $billing): View
    {
        $billing->syncCurrentDues();

        return view('admin.pembayaran-konfirmasi.index', [
            'payments' => BillPayment::query()->where('status', 'pending')
                ->whereNotNull('payment_method')
                ->with(['bill.due', 'resident', 'latestAttempt', 'attempts'])
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function confirm(Request $request, BillPayment $payment): RedirectResponse
    {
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

        $confirmationId = 'ADMIN-'.$payment->id.'-'.$validated['confirmation_id'];

        return DB::transaction(function () use ($payment, $request, $validated, $confirmationId): RedirectResponse {
            $lockedPayment = BillPayment::query()->lockForUpdate()->findOrFail($payment->id);

            $existingAttempt = $lockedPayment->attempts()->where('order_id', $confirmationId)->first();
            if ($existingAttempt?->status === 'settlement') {
                return redirect()->route('konfirmasi-pembayaran.index')
                    ->with('success', 'Konfirmasi pembayaran ini sudah pernah dicatat.');
            }
            abort_unless($lockedPayment->status === 'pending', 404);

            $bill = $lockedPayment->bill()->lockForUpdate()->firstOrFail();
            abort_unless(
                in_array($lockedPayment->payment_method, ['cash', 'transfer'], true)
                    && ($lockedPayment->payment_method !== 'transfer' || $lockedPayment->proof_path),
                404,
            );
            $paidAmount = $lockedPayment->attempts()->where('status', 'settlement')->sum('amount');
            $paymentAmount = (int) $validated['amount'];
            $isFlexibleDonation = $bill->category === 'Sumbangan/Donasi';

            if (! $isFlexibleDonation) {
                $amountDue = $bill->amount - $paidAmount;
                if ($paymentAmount !== $amountDue) {
                    return back()->withErrors([
                        'amount' => 'Nominal harus tepat Rp '.number_format($amountDue, 0, ',', '.').'.',
                    ]);
                }
            }

            if ($lockedPayment->payment_method === 'cash') {
                $attempt = $lockedPayment->attempts()->where('status', 'pending')->latest('id')->firstOrFail();
                if ($attempt->amount !== $paymentAmount) {
                    return back()->withErrors([
                        'amount' => 'Nominal tidak sesuai dengan yang dikirim warga.',
                    ]);
                }
                $attempt->update([
                    'order_id' => $confirmationId,
                    'status' => 'settlement',
                    'payment_type' => 'Konfirmasi admin',
                ]);
            } else {
                $attempt = $lockedPayment->attempts()->create([
                    'order_id' => $confirmationId,
                    'amount' => $paymentAmount,
                    'status' => 'settlement',
                    'payment_type' => 'Konfirmasi admin',
                ]);
            }
            $transaction = CashTransaction::create([
                'type' => 'income',
                'category' => $bill->category,
                'description' => $bill->description.' - '.$lockedPayment->resident_name,
                'amount' => $attempt->amount,
                'transaction_date' => now()->toDateString(),
                'resident_id' => $lockedPayment->resident_id,
                'created_by' => $request->user()->id,
            ]);

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_type' => $lockedPayment->payment_method === 'transfer' ? 'Transfer' : 'Cash',
                'cash_transaction_id' => $transaction->id,
            ]);

            return redirect()->route('konfirmasi-pembayaran.index')
                ->with('success', 'Pembayaran berhasil dikonfirmasi dan dicatat sebagai pemasukan kas.');
        });
    }

    public function reject(BillPayment $payment): RedirectResponse
    {
        abort_unless($payment->status === 'pending' && in_array($payment->payment_method, ['cash', 'transfer'], true), 404);
        $paymentMethod = $payment->payment_method;

        if ($payment->proof_path) {
            Storage::disk('public')->delete($payment->proof_path);
        }
        if ($paymentMethod === 'cash') {
            $payment->attempts()->where('status', 'pending')->delete();
        }

        $payment->update(['payment_method' => null, 'proof_path' => null]);

        $message = $paymentMethod === 'cash'
            ? 'Pembayaran Cash ditolak. Warga dapat mengirim pembayaran Cash baru.'
            : 'Bukti transfer ditolak. Warga dapat mengunggah bukti baru.';

        return redirect()->route('konfirmasi-pembayaran.index')
            ->with('success', $message);
    }
}
