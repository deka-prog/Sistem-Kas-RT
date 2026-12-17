<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\CashTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public const CATEGORIES = [
        'Sumbangan/Donasi',
        'Kegiatan RT',
        'Sewa Fasilitas',
        'Lain-lain',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $filters = ['from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null];

        $query = $this->query($filters);

        return view('admin.pemasukan.index', [
            'incomes' => (clone $query)->with('creator')->orderByDesc('transaction_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'total' => (int) (clone $query)->sum('amount'),
            'count' => (clone $query)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pemasukan.form', [
            'income' => new CashTransaction(['transaction_date' => now()->toDateString()]),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CashTransaction::create($this->validated($request) + [
            'type' => 'income',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('pemasukan.index')->with('success', 'Pemasukan berhasil dicatat dan langsung menambah saldo kas.');
    }

    public function edit(CashTransaction $income): View
    {
        $this->ensureManual($income);

        return view('admin.pemasukan.form', [
            'income' => $income,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, CashTransaction $income): RedirectResponse
    {
        $this->ensureManual($income);
        $income->update($this->validated($request) + ['updated_by' => $request->user()->id]);

        return redirect()->route('pemasukan.index')->with('success', 'Pemasukan berhasil diperbarui.');
    }

    public function destroy(Request $request, CashTransaction $income): RedirectResponse
    {
        $this->ensureManual($income);
        $income->update(['deleted_by' => $request->user()->id]);
        $income->delete();

        return redirect()->route('pemasukan.index')->with('success', 'Pemasukan dihapus. Saldo kas dihitung ulang.');
    }

    private function ensureManual(CashTransaction $income): void
    {
        abort_unless($income->type === 'income' && ! $income->billPayment()->exists(), 404);
    }

    private function query(array $filters): Builder
    {
        return CashTransaction::query()->where('type', 'income')->whereDoesntHave('billPayment')
            ->when($filters['from'], fn (Builder $q, string $from) => $q->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->whereDate('transaction_date', '<=', $to));
    }

    private function validated(Request $request): array
    {
        $amount = $request->input('amount');

        if (is_string($amount)) {
            $amount = trim($amount);

            if (preg_match('/^\d{1,3}(?:\.\d{3})+$/D', $amount)) {
                $request->merge(['amount' => str_replace('.', '', $amount)]);
            }
        }

        return $request->validate([
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
        ], [
            'amount.integer' => 'Jumlah harus berupa angka bulat, contoh: 10000 atau 10.000.',
        ]);
    }
}
