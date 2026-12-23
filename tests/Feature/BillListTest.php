<?php

namespace Tests\Feature;

use App\Models\BillPayment;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $siti = Resident::create([
            'name' => 'Siti Tagihan',
            'nik' => '3201234567890001',
            'phone' => '081234567890',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        User::factory()->create(['resident_id' => $siti->id, 'email' => 'siti@example.test']);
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
            ->assertSee('placeholder="Cari nama, email, NIK, atau telepon"', false)
            ->assertSee('name="q"', false)
            ->assertDontSee('name="resident"', false)
            ->assertDontSee('Search:', false)
            ->assertDontSee('id="bills-table_wrapper"', false)
            ->assertSee('Siti Tagihan')
            ->assertSee('Budi Tagihan')
            ->assertSee('Rp 50.000');

        $this->get(route('tagihan.index', ['status' => 'paid']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);

        $this->get(route('tagihan.index', ['status' => 'unpaid']))->assertOk()
            ->assertSee('Budi Tagihan<div', false)
            ->assertDontSee('Siti Tagihan<div', false);

        $this->get(route('tagihan.index', ['q' => 'Siti']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);
        $this->get(route('tagihan.index', ['q' => '3201234567890001']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);
        $this->get(route('tagihan.index', ['q' => '081234567890']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);
        $this->get(route('tagihan.index', ['q' => 'siti@example.test']))->assertOk()
            ->assertSee('Siti Tagihan<div', false)
            ->assertDontSee('Budi Tagihan<div', false);
    }

    public function test_bill_list_uses_slider_in_groups_of_eight(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran slider',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);

        foreach (range(1, 9) as $number) {
            $resident = Resident::create([
                'name' => 'Warga slider '.$number,
                'address' => 'Jl. Slider',
                'status' => 'active',
            ]);
            BillPayment::create([
                'resident_bill_id' => $bill->id,
                'resident_id' => $resident->id,
                'resident_name' => $resident->name,
                'status' => 'pending',
            ]);
        }

        $this->actingAs($admin)->get(route('tagihan.index'))->assertOk()
            ->assertSee('Warga slider 1')
            ->assertSee('Warga slider 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('aria-label="Pagination Navigation"', false)
            ->assertDontSee('Search:', false);
    }

    public function test_admin_can_confirm_pending_payment_from_confirmation_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Konfirmasi',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran konfirmasi',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'resident_name' => $resident->name,
            'status' => 'pending',
            'payment_method' => 'cash',
        ]);
        $payment->attempts()->create([
            'order_id' => 'CASH-PENDING',
            'amount' => 50000,
            'status' => 'pending',
            'payment_type' => 'Cash',
        ]);

        $this->actingAs($admin)->get(route('konfirmasi-pembayaran.index'))->assertOk()
            ->assertSee('Konfirmasi Pembayaran')
            ->assertSee('Warga Konfirmasi')
            ->assertSee('Iuran konfirmasi')
            ->assertSee('data-payment-confirmation-trigger', false)
            ->assertSee('data-admin-payment-confirm-form', false)
            ->assertSee('data-admin-payment-reject-form', false)
            ->assertSee('Kembali')
            ->assertSee('Tolak')
            ->assertSee('Lunas')
            ->assertSee('>Konfirmasi Pembayaran</a>', false);

        $this->assertDatabaseCount('cash_transactions', 0);
        $this->post(route('konfirmasi-pembayaran.confirm', $payment), [
            'amount' => '50.000',
            'confirmation_id' => 'abf173ba-6004-4d80-bc8e-8c394948c616',
        ])->assertRedirect(route('konfirmasi-pembayaran.index'));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'amount' => 50000,
            'resident_id' => $resident->id,
        ]);
        $this->assertDatabaseCount('cash_transactions', 1);
    }

    public function test_transfer_payment_requires_proof_and_admin_can_reject(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Transfer',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran transfer',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post(route('pembayaran.transfer', $payment), [
            'proof' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertRedirect(route('pembayaran.index'));

        $payment->refresh();
        $this->assertSame('transfer', $payment->payment_method);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('public')->assertExists($payment->proof_path);

        $this->actingAs($admin)->get(route('konfirmasi-pembayaran.index'))->assertOk()
            ->assertSee('data-admin-proof-preview', false)
            ->assertSee('data-receipt-preview', false)
            ->assertSee('Konfirmasi');

        $this->post(route('konfirmasi-pembayaran.reject', $payment))->assertRedirect(route('konfirmasi-pembayaran.index'));
        $payment->refresh();
        $this->assertNull($payment->payment_method);
        $this->assertNull($payment->proof_path);
        $this->assertSame('pending', $payment->status);
    }

    public function test_cash_rejection_has_cash_specific_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Cash Ditolak',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran cash ditolak',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post(route('pembayaran.cash', $payment), [
            'amount' => '50.000',
            'confirmation_id' => 'a8d6bb80-0111-4df2-a6a3-08a8c8926b76',
        ])->assertRedirect(route('pembayaran.index'));

        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.reject', $payment))
            ->assertRedirect(route('konfirmasi-pembayaran.index'))
            ->assertSessionHas(
                'success',
                'Pembayaran Cash ditolak. Warga dapat mengirim pembayaran Cash baru.',
            );

        $payment->refresh();
        $this->assertNull($payment->payment_method);
        $this->assertDatabaseCount('bill_payment_attempts', 0);
    }
}
