<?php

namespace Tests\Feature;

use App\Models\Due;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DueTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_open_dues(): void
    {
        $this->get(route('iuran.index'))->assertRedirect(route('login'));

        $warga = User::factory()->create(['role' => 'warga']);
        $this->actingAs($warga)->get(route('iuran.index'))->assertForbidden();
        $this->post(route('iuran.store'), ['name' => 'X', 'amount' => 1000, 'type' => 'monthly'])->assertForbidden();
        $this->assertDatabaseCount('dues', 0);
    }

    public function test_admin_can_list_create_and_delete_dues(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('iuran.index'))->assertOk()
            ->assertSee('Daftar Iuran')
            ->assertSee('Belum ada data iuran.');

        $this->post(route('iuran.store'), [
            'name' => 'Iuran Bulanan',
            'amount' => '50.000',
            'type' => 'monthly',
        ])->assertRedirect(route('iuran.index'));

        $due = Due::query()->firstOrFail();
        $this->assertSame(50000, $due->amount);

        $this->get(route('iuran.index'))->assertOk()
            ->assertSee('Iuran Bulanan')
            ->assertSee('Rp 50.000');

        $this->delete(route('iuran.destroy', $due))->assertRedirect(route('iuran.index'));
        $this->assertDatabaseCount('dues', 0);
    }

    public function test_due_requires_valid_name_amount_and_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('iuran.store'), [
            'name' => '',
            'amount' => '0',
            'type' => 'invalid',
        ])->assertSessionHasErrors(['name', 'amount', 'type']);

        $this->assertDatabaseCount('dues', 0);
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

        $this->actingAs($admin)->post(route('iuran.store'), [
            'name' => 'Iuran Keamanan',
            'amount' => '25.000',
            'type' => 'monthly',
        ])->assertRedirect(route('iuran.index'));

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
        $this->post(route('pembayaran.confirm', $payment), [
            'amount' => 25000,
            'confirmation_id' => 'd72161b6-6b3b-4ce0-95ba-f8e52d44e927',
        ])->assertRedirect(route('pembayaran.index'));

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

            $this->actingAs($admin)->post(route('iuran.store'), [
                'name' => 'Iuran Bulanan',
                'amount' => 10000,
                'type' => 'monthly',
            ])->assertRedirect(route('iuran.index'));
            $this->post(route('iuran.store'), [
                'name' => 'Iuran Kegiatan',
                'amount' => 5000,
                'type' => 'one_time',
            ])->assertRedirect(route('iuran.index'));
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
