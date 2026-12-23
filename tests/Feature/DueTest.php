<?php

namespace Tests\Feature;

use App\Models\Due;
use App\Models\CashTransaction;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use App\Support\DueBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DueTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_open_dues(): void
    {
        $this->get(route('iuran.index'))->assertRedirect(route('login'));

        $warga = User::factory()->create(['role' => 'warga']);
        $this->actingAs($warga)->get(route('iuran.index'))->assertForbidden();
        $this->assertDatabaseCount('dues', 0);
    }

    public function test_admin_can_list_dues_and_open_payment_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Due::create([
            'name' => 'Iuran Bulanan',
            'amount' => 50000,
            'type' => 'monthly',
            'created_by' => $admin->id,
        ]);
        $expense = CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Perbaikan jalan',
            'amount' => 10000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('iuran.index'))->assertOk()
            ->assertSee('Daftar Iuran')
            ->assertSee('Iuran Bulanan')
            ->assertSee('Rp 50.000')
            ->assertSee('Pantau pembayaran')
            ->assertSee('Ubah')
            ->assertSee('Hapus')
            ->assertDontSee('Daftar Pengeluaran')
            ->assertDontSee('Perbaikan jalan')
            ->assertDontSee(route('pengeluaran.edit', $expense), false)
            ->assertDontSee(route('pengeluaran.destroy', $expense), false)
            ->assertDontSee('id="dues-table_wrapper"', false)
            ->assertDontSee('Search')
            ->assertDontSee('Tambah Iuran');

        $this->assertFalse(Route::has('iuran.store'));
        $this->assertTrue(Route::has('iuran.edit'));
        $this->assertTrue(Route::has('iuran.update'));
        $this->assertTrue(Route::has('iuran.destroy'));
    }

    public function test_admin_can_update_and_delete_due(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $due = Due::create([
            'name' => 'Iuran Lama',
            'amount' => 50000,
            'type' => 'monthly',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('iuran.edit', $due))->assertOk()
            ->assertSee('Ubah Iuran')
            ->assertSee('Iuran Lama');
        $this->put(route('iuran.update', $due), [
            'name' => 'Iuran Baru',
            'amount' => '75.000',
            'type' => 'one_time',
        ])->assertRedirect(route('iuran.index'));
        $this->assertDatabaseHas('dues', [
            'id' => $due->id,
            'name' => 'Iuran Baru',
            'description' => 'Iuran Baru',
            'amount' => 75000,
            'type' => 'one_time',
        ]);
        $this->assertDatabaseHas('resident_bills', [
            'due_id' => $due->id,
            'description' => 'Iuran Baru',
            'amount' => 75000,
        ]);

        $this->delete(route('iuran.destroy', $due))->assertRedirect(route('iuran.index'));
        $this->assertDatabaseMissing('dues', ['id' => $due->id]);
    }

    public function test_special_category_due_edit_forces_one_time_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $due = Due::create([
            'name' => 'Kegiatan RT',
            'category' => 'Kegiatan RT',
            'amount' => 50000,
            'type' => 'monthly',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('iuran.edit', $due))->assertOk()
            ->assertDontSee('id="due-type"', false)
            ->assertSee('name="type" value="one_time"', false);

        $this->actingAs($admin)->put(route('iuran.update', $due), [
            'name' => 'Kegiatan RT diperbarui',
            'amount' => '75.000',
            'type' => 'monthly',
        ])->assertRedirect(route('iuran.index'));

        $this->assertDatabaseHas('dues', [
            'id' => $due->id,
            'category' => 'Kegiatan RT',
            'type' => 'one_time',
        ]);
    }

    public function test_admin_due_is_created_for_residents_and_payment_syncs_back_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Iuran',
            'address' => 'Jl. Kas RT',
            'status' => 'active',
        ]);
        $warga = User::factory()->create([
            'name' => 'Warga Iuran',
            'resident_id' => $resident->id,
        ]);

        $due = Due::create([
            'name' => 'Iuran Keamanan',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran Keamanan',
            'amount' => 25000,
            'type' => 'monthly',
            'created_by' => $admin->id,
        ]);
        app(DueBillingService::class)->syncDue($due);

        $bill = ResidentBill::query()->whereNotNull('due_id')->firstOrFail();
        $this->assertDatabaseHas('bill_payments', [
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $warga->id,
            'status' => 'pending',
        ]);

        $this->actingAs($warga)->get(route('pembayaran.index'))
            ->assertOk()
            ->assertSee('Transaksi saya')
            ->assertSee('Iuran Keamanan')
            ->assertSee('Rp 25.000')
            ->assertSee('Bulanan');

        $payment = $bill->payments()->firstOrFail();
        $this->actingAs($warga)->post(route('pembayaran.cash', $payment), [
            'amount' => '25.000',
            'confirmation_id' => 'c743e512-c337-4972-8a4c-92b7d449a840',
        ])->assertRedirect(route('pembayaran.index'));
        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.confirm', $payment), [
            'amount' => 25000,
            'confirmation_id' => 'd72161b6-6b3b-4ce0-95ba-f8e52d44e927',
        ])->assertRedirect(route('konfirmasi-pembayaran.index'));

        $this->assertDatabaseHas('bill_payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'amount' => 25000,
            'resident_id' => $resident->id,
        ]);

        $this->actingAs($admin)->get(route('tagihan.index'))
            ->assertOk()
            ->assertSee('Iuran Keamanan')
            ->assertSee('Sudah Bayar');
    }

    public function test_monthly_due_repeats_by_month_but_one_time_due_does_not(): void
    {
        Carbon::setTestNow('2026-11-24 12:00:00');

        try {
            $admin = User::factory()->create(['role' => 'admin']);
            $resident = Resident::create([
                'name' => 'Warga Periode',
                'address' => 'Jl. Periode',
                'status' => 'active',
            ]);
            $warga = User::factory()->create(['resident_id' => $resident->id]);
            $billing = app(DueBillingService::class);

            $monthly = Due::create([
                'name' => 'Iuran Bulanan',
                'amount' => 10000,
                'type' => 'monthly',
                'created_by' => $admin->id,
            ]);
            $oneTime = Due::create([
                'name' => 'Iuran Kegiatan',
                'amount' => 5000,
                'type' => 'one_time',
                'created_by' => $admin->id,
            ]);
            $billing->syncDue($monthly);
            $billing->syncDue($oneTime);
            $this->assertDatabaseCount('resident_bills', 2);

            Carbon::setTestNow('2026-12-01 12:00:00');
            $this->actingAs($warga)->get(route('pembayaran.index'))->assertOk();

            $this->assertDatabaseCount('resident_bills', 3);
            $this->assertDatabaseHas('resident_bills', [
                'description' => 'Iuran Bulanan - Desember 2026',
                'billing_period' => '2026-12',
            ]);
            $this->assertDatabaseCount('bill_payments', 3);
        } finally {
            Carbon::setTestNow();
        }
    }
}
