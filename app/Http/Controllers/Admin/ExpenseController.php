<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\CashTransaction;
use App\Models\ExpenseBudget;
use App\Models\Resident;
use App\Support\SpreadsheetXml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public const CATEGORIES = [
        'Kegiatan RT',
        'Perbaikan',
        'Kebersihan',
        'Keamanan',
        'Sosial',
        'Operasional',
        'Lain-lain',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $total = (clone $query)->sum('amount');
        $count = (clone $query)->count();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $monthSpent = CashTransaction::query()->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')
            ->pluck('total', 'category')->map(fn ($value) => (int) $value);
        $byCategory = (clone $query)->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')->orderByDesc('total')->pluck('total', 'category')
            ->map(fn ($value) => (int) $value);
        $budgets = ExpenseBudget::query()->orderBy('category')->get()->map(fn (ExpenseBudget $budget) => [
            'category' => $budget->category,
            'limit' => $budget->monthly_limit,
            'spent' => (int) ($monthSpent[$budget->category] ?? 0),
        ]);

        return view('admin.pengeluaran.index', [
            'expenses' => (clone $query)->with(['resident', 'creator'])
                ->orderByDesc('transaction_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'total' => (int) $total,
            'count' => $count,
            'monthTotal' => (int) $monthSpent->sum(),
            'byCategory' => $byCategory,
            'categories' => self::CATEGORIES,
            'budgets' => $budgets,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->query($filters)->with(['resident', 'creator'])->orderBy('transaction_date')->orderBy('id');
        $filename = 'pengeluaran-kas-rt-'.($filters['from'] ?? 'awal').'-'.($filters['to'] ?? 'sekarang').'.xls';

        return Response::streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '<?xml version="1.0" encoding="UTF-8"?>');
            fwrite($output, '<?mso-application progid="Excel.Sheet"?>');
            fwrite($output, '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Pengeluaran"><Table>');
            fwrite($output, '<Row>');

            foreach (['Tanggal', 'Kategori', 'Keterangan', 'Warga terkait', 'Dicatat oleh', 'Jumlah (Rp)'] as $heading) {
                fwrite($output, SpreadsheetXml::cell($heading));
            }

            fwrite($output, '</Row>');

            $query->chunk(500, function ($expenses) use ($output): void {
                foreach ($expenses as $expense) {
                    fwrite($output, '<Row>');
                    fwrite($output, SpreadsheetXml::cell($expense->transaction_date->format('Y-m-d')));
                    fwrite($output, SpreadsheetXml::cell($expense->category));
                    fwrite($output, SpreadsheetXml::cell($expense->description));
                    fwrite($output, SpreadsheetXml::cell($expense->resident?->name ?? '-'));
                    fwrite($output, SpreadsheetXml::cell($expense->creator?->name ?? '-'));
                    fwrite($output, SpreadsheetXml::cell((string) $expense->amount, 'Number'));
                    fwrite($output, '</Row>');
                }
            });

            fwrite($output, '</Table></Worksheet></Workbook>');
            fclose($output);
        }, $filename, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    public function create(): View
    {
        return view('admin.pengeluaran.form', [
            'expense' => new CashTransaction(['transaction_date' => now()->toDateString()]),
            'categories' => self::CATEGORIES,
            'residents' => Resident::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $receipt = $request->file('receipt');
        unset($validated['receipt']);

        if ($receipt) {
            $validated['receipt_path'] = $receipt->store('receipts', 'public');
        }

        $expense = CashTransaction::create($validated + [
            'type' => 'expense',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('pengeluaran.index')
            ->with('success', 'Pengeluaran berhasil dicatat dan langsung mengurangi saldo kas.'.$this->budgetWarning($expense));
    }

    public function edit(CashTransaction $expense): View
    {
        abort_unless($expense->type === 'expense', 404);

        return view('admin.pengeluaran.form', [
            'expense' => $expense,
            'categories' => self::CATEGORIES,
            'residents' => Resident::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, CashTransaction $expense): RedirectResponse
    {
        abort_unless($expense->type === 'expense', 404);

        $validated = $this->validated($request);
        $receipt = $request->file('receipt');
        $removeReceipt = $request->boolean('remove_receipt');
        unset($validated['receipt']);

        if ($receipt) {
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $validated['receipt_path'] = $receipt->store('receipts', 'public');
        } elseif ($removeReceipt && $expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
            $validated['receipt_path'] = null;
        }

        $expense->update($validated + ['updated_by' => $request->user()->id]);

        return redirect()->route('pengeluaran.index')
            ->with('success', 'Pengeluaran berhasil diperbarui.'.$this->budgetWarning($expense));
    }

    public function destroy(Request $request, CashTransaction $expense): RedirectResponse
    {
        abort_unless($expense->type === 'expense', 404);

        $expense->update(['deleted_by' => $request->user()->id]);
        $expense->delete();

        return redirect()->route('pengeluaran.index')
            ->with('success', 'Pengeluaran dihapus. Saldo kas dihitung ulang tanpa pengeluaran ini.');
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        return [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'category' => $validated['category'] ?? null,
        ];
    }

    private function query(array $filters): Builder
    {
        return CashTransaction::query()->where('type', 'expense')
            ->when($filters['from'], fn (Builder $q, string $from) => $q->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->whereDate('transaction_date', '<=', $to))
            ->when($filters['category'], fn (Builder $q, string $category) => $q->where('category', $category));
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
            'resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'amount.integer' => 'Jumlah harus berupa angka bulat, contoh: 10000 atau 10.000.',
            'receipt.mimes' => 'Nota harus berupa file JPG, PNG, atau PDF.',
            'receipt.max' => 'Ukuran nota maksimal 2 MB.',
        ]);
    }

    private function budgetWarning(CashTransaction $expense): string
    {
        $budget = ExpenseBudget::query()->where('category', $expense->category)->first();

        if (! $budget) {
            return '';
        }

        $spent = (int) CashTransaction::query()->where('type', 'expense')
            ->where('category', $expense->category)
            ->whereBetween('transaction_date', [
                $expense->transaction_date->copy()->startOfMonth()->toDateString(),
                $expense->transaction_date->copy()->endOfMonth()->toDateString(),
            ])->sum('amount');

        if ($spent <= $budget->monthly_limit) {
            return '';
        }

        return ' Peringatan: pengeluaran kategori '.$expense->category.' bulan itu (Rp '.number_format($spent, 0, ',', '.')
            .') melebihi anggaran Rp '.number_format($budget->monthly_limit, 0, ',', '.').'.';
    }
}
