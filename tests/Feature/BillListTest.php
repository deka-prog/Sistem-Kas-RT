<?php

namespace Tests\Feature;

use App\Models\BillPayment;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_cannot_open_bill_list(): void
    {
        $this->get(route('tagihan.index'))->assertRedirect(route('login'));

        $warga = User::factory()->create(['role' => 'warga']);
        $this->actingAs($warga)->get(route('tagihan.index'))->assertForbidden();
    }

    public function test_admin_can_filter_bills_by_status_and_resident(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siti = Resident::create(['name' => 'Siti Tagihan', 'address' => 'Jl. Melati', 'status' => 'active']);
        $budi = Resident::create(['name' => 'Budi Tagihan', 'address' => 'Jl. Melati', 'status' => 'active']);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran Desember',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        BillPayment::create(['resident_bill_id' => $bill->id, 'resident_id' => $siti->id, 'resident_name' => $siti->name, 'status' => 'paid', 'paid_at' => now()]);
        BillPayment::create(['resident_bill_id' => $bill->id, 'resident_id' => $budi->id, 'resident_name' => $budi->name, 'status' => 'pending']);

        $this->actingAs($admin)->get(route('tagihan.index'))->assertOk()
            ->assertSee('Daftar Tagihan')
            ->assertSee('Siti Tagihan')
            ->assertSee('Budi Tagihan')
            ->assertSee('Rp 50.000');

        $this->get(route('tagihan.index', ['status' => 'paid']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);

        $this->get(route('tagihan.index', ['status' => 'unpaid']))->assertOk()
            ->assertSee('Budi Tagihan<div', false)
            ->assertDontSee('Siti Tagihan<div', false);

        $this->get(route('tagihan.index', ['resident' => $siti->id]))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);
    }
}
