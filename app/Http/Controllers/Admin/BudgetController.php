<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\CashTransaction;
use App\Models\ExpenseBudget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(): View
    {
        $limits = ExpenseBudget::query()->pluck('monthly_limit', 'category');
        $spent = CashTransaction::query()->where('type', 'expense')
            ->whereBetween('transaction_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')
            ->pluck('total', 'category')->map(fn ($value) => (int) $value);

        return view('admin.pengeluaran.budgets', [
            'categories' => ExpenseController::CATEGORIES,
            'limits' => $limits,
            'spent' => $spent,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = collect($request->input('limits', []))
            ->map(function ($value) {
                $value = is_string($value) ? trim($value) : $value;

                if (is_string($value) && preg_match('/^\d{1,3}(?:\.\d{3})+$/D', $value)) {
                    $value = str_replace('.', '', $value);
                }

                return $value === '' ? null : $value;
            })
            ->only(ExpenseController::CATEGORIES)
            ->all();

        validator(['limits' => $input], [
            'limits' => ['array'],
            'limits.*' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
        ], [
            'limits.*.integer' => 'Anggaran harus berupa angka bulat, contoh: 500000 atau 500.000.',
            'limits.*.min' => 'Anggaran minimal Rp 1. Kosongkan kolom untuk menghapus batas.',
        ])->validate();

        foreach (ExpenseController::CATEGORIES as $category) {
            $limit = $input[$category] ?? null;

            if ($limit === null) {
                ExpenseBudget::query()->where('category', $category)->delete();

                continue;
            }

            ExpenseBudget::updateOrCreate(
                ['category' => $category],
                ['monthly_limit' => (int) $limit, 'updated_by' => $request->user()->id],
            );
        }

        return redirect()->route('anggaran.index')->with('success', 'Anggaran bulanan berhasil disimpan.');
    }
}
