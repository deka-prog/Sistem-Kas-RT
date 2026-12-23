<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
            ->assertSee('>Arus Kas</a>', false)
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
            ->assertSee('Reset')
            ->assertSee(route('laporan.arus-kas'), false)
            ->assertSee('Periode: 01/11/2026 s.d. 30/11/2026')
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

    public function test_cash_flow_reset_clears_date_inputs_but_keeps_default_report_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('laporan.arus-kas', ['reset' => 1]))->assertOk()
            ->assertSee('name="from" value=""', false)
            ->assertSee('name="to" value=""', false)
            ->assertSee('Periode: '.now()->startOfMonth()->format('d/m/Y').' s.d. '.now()->format('d/m/Y'));
    }

    public function test_monthly_pdf_period_uses_date_range_text(): void
    {
        $month = Carbon::create(2026, 12, 1);
        $html = view('reports.monthly-pdf', [
            'month' => $month,
            'from' => $month->copy()->startOfMonth(),
            'to' => $month->copy()->endOfMonth(),
            'opening' => 0,
            'income' => collect(),
            'expense' => collect(),
            'totalIncome' => 0,
            'totalExpense' => 0,
            'closing' => 0,
            'transactions' => collect(),
        ])->render();

        $this->assertStringContainsString('Periode: 01/12/2026 s.d. 31/12/2026', $html);
    }
}
