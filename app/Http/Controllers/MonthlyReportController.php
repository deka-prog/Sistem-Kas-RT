<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MonthlyReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = Carbon::createFromFormat('Y-m-d', ($validated['month'] ?? now()->format('Y-m')).'-01')->startOfMonth();
        $start = $month->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $opening = (int) CashTransaction::query()->where('type', 'income')->whereDate('transaction_date', '<', $start)->sum('amount')
            - (int) CashTransaction::query()->where('type', 'expense')->whereDate('transaction_date', '<', $start)->sum('amount');

        $totals = fn (string $type) => CashTransaction::query()->where('type', $type)
            ->whereBetween('transaction_date', [$start, $end])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderBy('category')
            ->pluck('total', 'category')->map(fn ($value) => (int) $value);

        $income = $totals('income');
        $expense = $totals('expense');
        $transactions = CashTransaction::query()->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')->orderBy('id')->get();

        return Pdf::loadView('reports.monthly-pdf', [
            'month' => $month,
            'from' => $month->copy()->startOfMonth(),
            'to' => $month->copy()->endOfMonth(),
            'opening' => $opening,
            'income' => $income,
            'expense' => $expense,
            'totalIncome' => (int) $income->sum(),
            'totalExpense' => (int) $expense->sum(),
            'closing' => $opening + (int) $income->sum() - (int) $expense->sum(),
            'transactions' => $transactions,
        ])->setPaper('a4')->download('laporan-kas-rt-'.$month->format('Y-m').'.pdf');
    }
}
