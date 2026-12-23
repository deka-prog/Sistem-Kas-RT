<?php

namespace App\Support;

use App\Models\Due;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DueBillingService
{
    public function syncCurrentDues(): void
    {
        DB::transaction(function (): void {
            $residents = Resident::query()
                ->where('status', 'active')
                ->with('user')
                ->orderBy('id')
                ->get();

            Due::query()->orderBy('id')->lockForUpdate()->get()
                ->each(fn (Due $due) => $this->syncDueForResidents($due, $residents));
        });
    }

    public function syncDue(Due $due): void
    {
        DB::transaction(function () use ($due): void {
            $lockedDue = Due::query()->lockForUpdate()->findOrFail($due->id);
            $residents = Resident::query()
                ->where('status', 'active')
                ->with('user')
                ->orderBy('id')
                ->get();

            $this->syncDueForResidents($lockedDue, $residents);
        });
    }

    private function syncDueForResidents(Due $due, iterable $residents): void
    {
        $isOneTime = $due->isOneTimeCategory() || $due->type === 'one_time';
        $period = ! $isOneTime ? now()->format('Y-m') : 'once';
        $creatorId = $due->created_by ?? User::query()->where('role', 'admin')->value('id');

        if ($creatorId === null) {
            throw new RuntimeException('Tidak ada akun admin untuk mencatat pembuat tagihan iuran.');
        }

        $periodDate = ! $isOneTime
            ? Carbon::createFromFormat('Y-m', $period)
            : null;
        $description = ($due->description ?: $due->name).($periodDate ? ' - '.$periodDate->locale('id')->translatedFormat('F Y') : '');
        $bill = ResidentBill::query()->firstOrCreate(
            ['due_id' => $due->id, 'billing_period' => $period],
            [
                'category' => $due->category ?: ($due->type === 'monthly' ? 'Iuran bulanan' : 'Iuran sekali bayar'),
                'description' => $description,
                'amount' => $due->amount,
                'due_date' => $periodDate?->endOfMonth()->toDateString() ?? today()->addDays(2)->toDateString(),
                'created_by' => $creatorId,
            ],
        );
        $bill->update([
            'category' => $due->category ?: ($due->type === 'monthly' ? 'Iuran bulanan' : 'Iuran sekali bayar'),
            'description' => $description,
            'amount' => $due->amount,
            'due_date' => $periodDate?->endOfMonth()->toDateString() ?? today()->addDays(2)->toDateString(),
            'created_by' => $creatorId,
        ]);

        foreach ($residents as $resident) {
            $payment = $bill->payments()->firstOrCreate(
                ['resident_id' => $resident->id],
                [
                    'user_id' => $resident->user?->id,
                    'resident_name' => $resident->name,
                    'status' => 'pending',
                ],
            );

            if ($payment->user_id === null && $resident->user) {
                $payment->update(['user_id' => $resident->user->id]);
            }
        }
    }
}