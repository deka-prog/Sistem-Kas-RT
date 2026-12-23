<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function cashFlow(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $reset = $request->boolean('reset');

        $opening = $this->balanceBefore($from);
        $income = $this->totalsByCategory('income', $from, $to);
        $expense = $this->totalsByCategory('expense', $from, $to);

        return view('reports.cash-flow', [
            'from' => $from,
            'to' => $to,
            'filterFrom' => $reset ? '' : $from,
            'filterTo' => $reset ? '' : $to,
            'opening' => $opening,
            'income' => $income,
            'expense' => $expense,
            'totalIncome' => $income->sum(),
            'totalExpense' => $expense->sum(),
            'closing' => $opening + $income->sum() - $expense->sum(),
        ]);
    }

    private function balanceBefore(string $date): int
    {
        $income = CashTransaction::query()->where('type', 'income')->whereDate('transaction_date', '<', $date)->sum('amount');
        $expense = CashTransaction::query()->where('type', 'expense')->whereDate('transaction_date', '<', $date)->sum('amount');

        return (int) ($income - $expense);
    }

    private function totalsByCategory(string $type, string $from, string $to)
    {
        return CashTransaction::query()
            ->where('type', $type)
            ->whereDate('transaction_date', '>=', $from)
            ->whereDate('transaction_date', '<=', $to)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderBy('category')
            ->pluck('total', 'category')
            ->map(fn ($total) => (int) $total);
    }
}
