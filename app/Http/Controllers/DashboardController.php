<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BillPayment;
use App\Models\CashTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $start = Carbon::now()->startOfMonth()->toDateString();
        $end = Carbon::now()->endOfMonth()->toDateString();
        $income = CashTransaction::query()->where('type', 'income')->sum('amount');
        $expense = CashTransaction::query()->where('type', 'expense')->sum('amount');
        $monthIncome = CashTransaction::query()->where('type', 'income')->whereBetween('transaction_date', [$start, $end])->sum('amount');
        $monthExpense = CashTransaction::query()->where('type', 'expense')->whereBetween('transaction_date', [$start, $end])->sum('amount');

        $recentTransactions = CashTransaction::query()->whereBetween('transaction_date', [$start, $end])->with('resident')
            ->orderByDesc('transaction_date')->orderByDesc('id');

        $data = [
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'monthIncome' => $monthIncome,
            'monthExpense' => $monthExpense,
            'monthBalance' => $monthIncome - $monthExpense,
            'recentTransactions' => $recentTransactions->get(),
        ];

        if (! $request->user()) {
            return view('welcome', $data + [
                'reportMonth' => Carbon::now()->locale('id')->translatedFormat('F Y'),
                'latestAnnouncements' => Announcement::query()->orderByDesc('is_pinned')->orderByDesc('created_at')->limit(3)->get(),
            ]);
        }

        if (! $request->user()->isAdmin()) {
            $userId = $request->user()->id;
            $trend = collect(range(5, 0))->map(function (int $ago): array {
                $month = Carbon::now()->startOfMonth()->subMonths($ago);
                $range = [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];

                return [
                    'label' => $month->locale('id')->translatedFormat('M Y'),
                    'income' => (int) CashTransaction::query()->where('type', 'income')->whereBetween('transaction_date', $range)->sum('amount'),
                    'expense' => (int) CashTransaction::query()->where('type', 'expense')->whereBetween('transaction_date', $range)->sum('amount'),
                ];
            });

            $data += [
                'trend' => $trend,
                'trendMax' => max(1, (int) $trend->flatMap(fn (array $row) => [$row['income'], $row['expense']])->max()),
                'latestAnnouncements' => Announcement::query()->orderByDesc('is_pinned')->orderByDesc('created_at')->limit(3)->get(),
                'dueReminders' => BillPayment::query()->where('user_id', $userId)->where('status', 'pending')
                    ->with('bill')->get()
                    ->filter(fn (BillPayment $payment) => $payment->bill?->due_date !== null)
                    ->map(function (BillPayment $payment): array {
                        $due = Carbon::parse($payment->bill->due_date)->startOfDay();

                        return [
                            'description' => $payment->bill->description,
                            'due' => $due,
                            'days' => (int) now()->startOfDay()->diffInDays($due, false),
                        ];
                    })
                    ->filter(fn (array $row) => $row['days'] >= 0 && $row['days'] <= 3)
                    ->sortBy('days')->values(),
                'myPendingCount' => BillPayment::query()->where('user_id', $userId)->where('status', 'pending')->count(),
                'myPaidCount' => BillPayment::query()->where('user_id', $userId)->where('status', 'paid')->count(),
                'myPendingPayments' => BillPayment::query()->where('user_id', $userId)->where('status', 'pending')
                    ->with('bill')->orderBy('created_at')->limit(5)->get(),
            ];

            return view('warga.dashboard', $data);
        }

        return view('admin.dashboard', $data);
    }
}
