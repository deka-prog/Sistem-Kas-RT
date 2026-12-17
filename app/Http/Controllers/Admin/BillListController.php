<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\BillPayment;
use App\Models\Resident;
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
            'resident' => (int) $request->query('resident', 0),
        ];

        $payments = BillPayment::query()
            ->with(['bill.due', 'resident'])
            ->when($filters['status'] === 'paid', fn ($query) => $query->where('status', 'paid'))
            ->when($filters['status'] === 'unpaid', fn ($query) => $query->where('status', '!=', 'paid'))
            ->when($filters['resident'] > 0, fn ($query) => $query->where('resident_id', $filters['resident']))
            ->join('resident_bills', 'resident_bills.id', '=', 'bill_payments.resident_bill_id')
            ->orderBy('resident_bills.due_date')
            ->orderBy('bill_payments.id')
            ->select('bill_payments.*')
            ->paginate(25)
            ->withQueryString();

        return view('admin.tagihan.index', [
            'payments' => $payments,
            'filters' => $filters,
            'residents' => Resident::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
