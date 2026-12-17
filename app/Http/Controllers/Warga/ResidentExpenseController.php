<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;


use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ResidentExpenseController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = Carbon::createFromFormat('Y-m-d', ($validated['month'] ?? now()->format('Y-m')).'-01')->startOfMonth();
        $start = $month->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $query = CashTransaction::query()->where('type', 'expense')
            ->whereBetween('transaction_date', [$start, $end]);

        $total = (int) (clone $query)->sum('amount');
        $byCategory = (clone $query)->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')->orderByDesc('total')->pluck('total', 'category')
            ->map(fn ($value) => (int) $value);

        return view('warga.pengeluaran.index', [
            'month' => $month,
            'monthValue' => $month->format('Y-m'),
            'total' => $total,
            'byCategory' => $byCategory,
            'expenses' => (clone $query)->orderByDesc('transaction_date')->orderByDesc('id')
                ->paginate(15)->withQueryString(),
        ]);
    }
}
