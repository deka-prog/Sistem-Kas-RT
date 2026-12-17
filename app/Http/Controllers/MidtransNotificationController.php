<?php

namespace App\Http\Controllers;

use App\Models\BillPayment;
use App\Models\BillPaymentAttempt;
use App\Models\CashTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $serverKey = config('services.midtrans.server_key');
        abort_if(! is_string($serverKey) || trim($serverKey) === '', 503, 'Payment gateway is not configured.');

        $payload = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status_code' => ['required', 'string', 'max:10'],
            'gross_amount' => ['required', 'numeric', 'min:1'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_status' => ['required', 'string', 'max:30'],
            'fraud_status' => ['nullable', 'string', 'max:30'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'payment_type' => ['nullable', 'string', 'max:50'],
        ]);

        $grossAmount = (string) $payload['gross_amount'];
        $expectedSignature = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$grossAmount.$serverKey,
        );
        abort_unless(hash_equals($expectedSignature, $payload['signature_key']), 403, 'Invalid payment signature.');
        abort_unless(! str_starts_with($payload['order_id'], 'MANUAL-'), 422, 'Manual confirmations are not gateway payments.');

        $attempt = BillPaymentAttempt::query()->where('order_id', $payload['order_id'])->firstOrFail();
        abort_unless($this->amountMatches($grossAmount, $attempt->amount), 422, 'Payment amount does not match.');

        DB::transaction(function () use ($attempt, $payload): void {
            $attempt = BillPaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $payment = BillPayment::query()->lockForUpdate()->findOrFail($attempt->bill_payment_id);

            $wasSettled = $attempt->status === 'settlement';
            $gatewayStatus = $payload['transaction_status'];
            $isPaid = $payload['status_code'] === '200'
                && ($gatewayStatus === 'settlement'
                    || ($gatewayStatus === 'capture' && ($payload['fraud_status'] ?? null) === 'accept'));

            $attempt->update([
                'status' => $isPaid ? 'settlement' : Str::limit($gatewayStatus, 30, ''),
                'gateway_transaction_id' => $payload['transaction_id'] ?? $attempt->gateway_transaction_id,
                'payment_type' => $payload['payment_type'] ?? $attempt->payment_type,
            ]);

            if (! $isPaid || $payment->status === 'paid' || $wasSettled) {
                return;
            }

            $payment->load('bill');
            $transaction = CashTransaction::create([
                'type' => 'income',
                'category' => $payment->bill->category,
                'description' => Str::limit(
                    $payment->bill->description.' - '.$payment->resident_name,
                    255,
                    '',
                ),
                'amount' => $attempt->amount,
                'transaction_date' => now()->toDateString(),
                'resident_id' => $payment->resident_id,
                'created_by' => $payment->bill->created_by,
            ]);
            $paidAmount = $payment->attempts()->where('status', 'settlement')->sum('amount');
            $isFullyPaid = $paidAmount >= $payment->bill->amount;

            $payment->update([
                'status' => $isFullyPaid ? 'paid' : 'pending',
                'paid_at' => $isFullyPaid ? now() : null,
                'gateway_transaction_id' => $attempt->gateway_transaction_id,
                'payment_type' => $attempt->payment_type,
                'cash_transaction_id' => $transaction->id,
            ]);
        });

        return response()->json(['status' => 'ok']);
    }

    private function amountMatches(string $grossAmount, int $amount): bool
    {
        if (! preg_match('/^(\d+)(?:\.0{1,2})?$/D', $grossAmount, $matches)) {
            return false;
        }

        return (ltrim($matches[1], '0') ?: '0') === (string) $amount;
    }
}
