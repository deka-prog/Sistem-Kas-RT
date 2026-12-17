<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function transaction(User $admin, string $type, string $category, int $amount, string $date): void
    {
        CashTransaction::create([
            'type' => $type,
            'category' => $category,
            'description' => 'Uji laporan',
            'amount' => $amount,
            'transaction_date' => $date,
            'created_by' => $admin->id,
        ]);
    }

    public function test_guest_cannot_open_reports_and_residents_can_read_cash_flow(): void
    {
        $this->get(route('laporan.arus-kas'))->assertRedirect(route('login'));

        $resident = Resident::create([
            'name' => 'Warga Laporan',
            'address' => 'Jl. Transparan',
            'status' => 'active',
        ]);
        $warga = User::factory()->create(['role' => 'warga', 'resident_id' => $resident->id]);
        $this->actingAs($warga)->get(route('laporan.arus-kas'))->assertOk()
            ->assertSee('Laporan Arus Kas')
            ->assertDontSee('Catat pengeluaran');
    }

    public function test_cash_flow_report_shows_opening_categories_and_closing_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->transaction($admin, 'income', 'Iuran bulanan', 100000, '2026-10-20');
        $this->transaction($admin, 'expense', 'Perbaikan', 20000, '2026-10-25');
        $this->transaction($admin, 'income', 'Kegiatan RT', 70000, '2026-11-05');
        $this->transaction($admin, 'expense', 'Perbaikan', 30000, '2026-11-10');
        $this->transaction($admin, 'income', 'Iuran bulanan', 999000, '2026-12-01');

        $this->actingAs($admin)->get(route('laporan.arus-kas', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Laporan Arus Kas')
            ->assertSee('Cetak Laporan')
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 30.000')
            ->assertSee('Rp 120.000')
            ->assertDontSee('Rp 999.000');
    }

    public function test_cash_flow_rejects_end_date_before_start_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('laporan.arus-kas', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }
}
