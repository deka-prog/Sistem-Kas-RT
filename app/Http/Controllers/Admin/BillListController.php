<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\BillPayment;
use App\Support\DueBillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillListController extends Controller
{
    public function __invoke(Request $request, DueBillingService $billing): View
    {
        $billing->syncCurrentDues();

        $filters = [
            'status' => in_array($request->query('status'), ['paid', 'unpaid'], true) ? $request->query('status') : '',
            'q' => trim((string) $request->query('q', '')),
        ];
        $search = $filters['q'];

        $payments = BillPayment::query()
            ->with(['bill.due', 'resident'])
            ->when($filters['status'] === 'paid', fn ($query) => $query->where('status', 'paid'))
            ->when($filters['status'] === 'unpaid', fn ($query) => $query->where('status', '!=', 'paid'))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like): void {
                    $query->where('resident_name', 'like', $like)
                        ->orWhereHas('resident', function ($resident) use ($like): void {
                            $resident->where('name', 'like', $like)
                                ->orWhere('nik', 'like', $like)
                                ->orWhere('phone', 'like', $like)
                                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $like));
                        });
                });
            })
            ->join('resident_bills', 'resident_bills.id', '=', 'bill_payments.resident_bill_id')
            ->orderBy('resident_bills.due_date')
            ->orderBy('bill_payments.id')
            ->select('bill_payments.*')
            ->get();

        return view('admin.tagihan.index', [
            'payments' => $payments,
            'filters' => $filters,
        ]);
    }
}
