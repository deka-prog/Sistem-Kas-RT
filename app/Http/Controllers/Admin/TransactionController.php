<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\CashTransaction;
use App\Models\Due;
use App\Support\DueBillingService;
use App\Support\SpreadsheetXml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    private const CATEGORIES = [
        'Iuran bulanan',
        'Kegiatan RT',
        'Sumbangan/Donasi',
        'Perbaikan',
    ];

    private const EXPENSE_CATEGORIES = [
        'Kegiatan RT',
        'Sumbangan/Donasi',
        'Perbaikan',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $transactions = $this->query($filters);
        $income = (clone $transactions)->where('type', 'income')->sum('amount');
        $expense = (clone $transactions)->where('type', 'expense')->sum('amount');
        $balanceDate = $filters['to'] ?? now()->toDateString();
        $balanceIncome = CashTransaction::query()->where('type', 'income')
            ->whereDate('transaction_date', '<=', $balanceDate)->sum('amount');
        $balanceExpense = CashTransaction::query()->where('type', 'expense')
            ->whereDate('transaction_date', '<=', $balanceDate)->sum('amount');

        return view('admin.transaksi.index', [
            'transactions' => (clone $transactions)->with(['resident', 'billPayment'])->orderByDesc('transaction_date')
                ->orderByDesc('id')->get(),
            'filters' => $filters,
            'income' => $income,
            'expense' => $expense,
            'balance' => $balanceIncome - $balanceExpense,
            'balanceDate' => $balanceDate,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->query($filters)->with('resident')->orderBy('transaction_date')->orderBy('id');
        $filename = 'transaksi-kas-rt-'.($filters['from'] ?? 'awal').'-'.($filters['to'] ?? 'sekarang').'.xls';

        return Response::streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '<?xml version="1.0" encoding="UTF-8"?>');
            fwrite($output, '<?mso-application progid="Excel.Sheet"?>');
            fwrite($output, '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Transaksi"><Table>');
            fwrite($output, '<Row>');

            foreach (['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Warga', 'Jumlah (Rp)'] as $heading) {
                fwrite($output, SpreadsheetXml::cell($heading));
            }

            fwrite($output, '</Row>');

            $query->chunk(500, function ($transactions) use ($output): void {
                foreach ($transactions as $transaction) {
                    fwrite($output, '<Row>');
                    fwrite($output, SpreadsheetXml::cell($transaction->transaction_date->format('Y-m-d')));
                    fwrite($output, SpreadsheetXml::cell($transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran'));
                    fwrite($output, SpreadsheetXml::cell($transaction->category));
                    fwrite($output, SpreadsheetXml::cell($transaction->description));
                    fwrite($output, SpreadsheetXml::cell($transaction->resident?->name ?? 'Semua warga'));
                    fwrite($output, SpreadsheetXml::cell((string) $transaction->amount, 'Number'));
                    fwrite($output, '</Row>');
                }
            });

            fwrite($output, '</Table></Worksheet></Workbook>');
            fclose($output);
        }, $filename, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    public function create(Request $request): View
    {
        return view('admin.transaksi.create', [
            'transaction' => new CashTransaction([
                'transaction_date' => now()->toDateString(),
                'type' => $request->query('type') === 'expense' ? 'expense' : 'income',
            ]),
            'categories' => $request->query('type') === 'expense' ? self::EXPENSE_CATEGORIES : self::CATEGORIES,
            'dueTypes' => Due::TYPES,
        ]);
    }

    public function store(Request $request, DueBillingService $billing): RedirectResponse
    {
        $type = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
        ])['type'];

        if ($type === 'expense') {
            $validated = $this->validated($request);
            $receipt = $request->file('receipt');
            unset($validated['receipt']);

            if ($receipt) {
                $validated['receipt_path'] = $receipt->store('receipts', 'public');
            }

            CashTransaction::create($validated + ['created_by' => $request->user()->id]);

            return redirect()->route('transaksi.index')->with('success', 'Pengeluaran berhasil dicatat.');
        }

        $validated = $this->validatedBill($request);

        DB::transaction(function () use ($validated, $request, $billing): void {
            $due = Due::create([
                'name' => $validated['description'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'type' => $validated['due_type'],
                'created_by' => $request->user()->id,
            ]);
            $billing->syncDue($due);
        });

        return redirect()->route('transaksi.index')->with('success', 'Tagihan dibuat untuk seluruh warga aktif. Pemasukan dicatat setelah pembayaran terkonfirmasi.');
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
        ]);

        return [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'type' => $validated['type'] ?? null,
        ];
    }

    private function query(array $filters): Builder
    {
        return CashTransaction::query()
            ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('transaction_date', '<=', $to))
            ->when($filters['type'], fn (Builder $query, string $type) => $query->where('type', $type));
    }

    private function validated(Request $request): array
    {
        $this->normalizeAmount($request);
        $categories = $request->input('type') === 'expense' ? self::EXPENSE_CATEGORIES : self::CATEGORIES;

        return $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category' => ['required', Rule::in($categories)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'amount.integer' => 'Jumlah harus berupa angka bulat, contoh: 10000 atau 10.000.',
        ]);
    }

    private function validatedBill(Request $request): array
    {
        $this->normalizeAmount($request);
        $isFlexibleDonation = $request->input('category') === 'Sumbangan/Donasi';
        $isOneTimeCategory = in_array($request->input('category'), Due::ONE_TIME_CATEGORIES, true);

        if ($isFlexibleDonation) {
            $request->merge(['amount' => 0]);
        }
        if ($isOneTimeCategory) {
            $request->merge(['due_type' => 'one_time']);
        }

        return $request->validate([
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => $isFlexibleDonation
                ? ['required', 'integer', 'min:0', 'max:999999999999']
                : ['required', 'integer', 'min:1', 'max:999999999999'],
            'due_type' => ['required', Rule::in(array_keys(Due::TYPES))],
        ], [
            'amount.integer' => 'Jumlah harus berupa angka bulat, contoh: 10000 atau 10.000.',
        ]);
    }

    private function normalizeAmount(Request $request): void
    {
        $amount = $request->input('amount');

        if (is_string($amount)) {
            $amount = trim($amount);

            if (preg_match('/^\d{1,3}(?:\.\d{3})+$/D', $amount)) {
                $request->merge(['amount' => str_replace('.', '', $amount)]);
            }
        }
    }

}
