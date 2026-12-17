<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use Illuminate\View\View;

class ArrearsController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->toDateString();

        $payments = BillPayment::query()
            ->where('status', 'pending')
            ->with([
                'bill',
                'resident',
                'attempts' => fn ($query) => $query->where('status', 'settlement'),
            ])
            ->get();

        $rows = $payments->groupBy(fn (BillPayment $payment) => $payment->resident_id ?? 'x'.$payment->resident_name)
            ->map(function ($group) use ($today): array {
                $first = $group->first();
                $items = $group->map(function (BillPayment $payment) use ($today): array {
                    $due = $payment->bill?->due_date ? \Illuminate\Support\Carbon::parse($payment->bill->due_date)->toDateString() : null;
                    $outstanding = max(0, (int) ($payment->bill?->amount ?? 0) - (int) $payment->attempts->sum('amount'));

                    return [
                        'description' => $payment->bill?->description ?? '-',
                        'due_date' => $due,
                        'outstanding' => $outstanding,
                        'overdue' => $due !== null && $due < $today,
                    ];
                })->sortBy('due_date')->values();

                return [
                    'name' => $first->resident?->name ?? $first->resident_name,
                    'address' => $first->resident?->address,
                    'count' => $items->count(),
                    'overdue_count' => $items->where('overdue', true)->count(),
                    'total' => (int) $items->sum('outstanding'),
                    'items' => $items,
                ];
            })
            ->sortByDesc('total')
            ->values();

        return view('admin.tunggakan.index', [
            'rows' => $rows,
            'grandTotal' => (int) $rows->sum('total'),
            'residentCount' => $rows->count(),
            'overdueCount' => (int) $rows->sum('overdue_count'),
        ]);
    }
}
