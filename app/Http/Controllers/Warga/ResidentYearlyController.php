<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;


use App\Models\BillPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ResidentYearlyController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);
        $year = (int) ($validated['year'] ?? now()->year);

        $payments = BillPayment::query()
            ->where('user_id', $request->user()->id)
            ->with(['bill', 'attempts' => fn ($query) => $query->where('status', 'settlement')])
            ->get()
            ->filter(function (BillPayment $payment) use ($year): bool {
                $date = $payment->bill?->due_date ?? $payment->created_at;

                return $date !== null && Carbon::parse($date)->year === $year;
            });

        $months = collect(range(1, 12))->map(function (int $number) use ($payments, $year): array {
            $items = $payments->filter(function (BillPayment $payment) use ($number): bool {
                $date = $payment->bill?->due_date ?? $payment->created_at;

                return Carbon::parse($date)->month === $number;
            });

            $billed = (int) $items->sum(fn (BillPayment $payment) => $payment->bill?->amount ?? 0);
            $paid = (int) $items->sum(fn (BillPayment $payment) => $payment->attempts->sum('amount'));
            $status = 'none';

            if ($items->isNotEmpty()) {
                $status = $items->every(fn (BillPayment $payment) => $payment->status === 'paid') ? 'paid' : 'pending';
            }

            return [
                'label' => Carbon::create($year, $number, 1)->locale('id')->translatedFormat('F'),
                'count' => $items->count(),
                'billed' => $billed,
                'paid' => $paid,
                'status' => $status,
            ];
        });

        return view('warga.pembayaran.tahunan', [
            'year' => $year,
            'months' => $months,
            'totalBilled' => (int) $months->sum('billed'),
            'totalPaid' => (int) $months->sum('paid'),
            'paidMonths' => $months->where('status', 'paid')->count(),
            'pendingMonths' => $months->where('status', 'pending')->count(),
        ]);
    }
}
