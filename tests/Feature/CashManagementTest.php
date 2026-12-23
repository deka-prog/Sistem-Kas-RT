<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\BillPayment;
use App\Models\BillPaymentAttempt;
use App\Models\Due;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CashManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_login_and_displays_cash_totals(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => 'Kas bulanan',
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $user->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Kebersihan',
            'description' => 'Alat kebersihan',
            'amount' => 25000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $user->id,
            'receipt_path' => 'receipts/bukti-pengeluaran.jpg',
        ]);
        Storage::disk('public')->put('receipts/bukti-pengeluaran.jpg', 'test');

        $this->get('/')->assertOk()
            ->assertSee('Kas lingkungan, transparan dan mudah dipantau')
            ->assertSee('Pemasukan')
            ->assertSee('Pengeluaran')
            ->assertSee('Ekspor Excel transaksi bulan ini')
            ->assertSee('Iuran')
            ->assertSee('Kebersihan')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 25.000')
            ->assertSee('Kas bulanan')
            ->assertSee('Alat kebersihan')
            ->assertSee('transaction-receipt-image', false)
            ->assertSee('/storage/receipts/bukti-pengeluaran.jpg', false)
            ->assertSee('alt="Bukti transaksi Kebersihan"', false)
            ->assertSee('data-receipt-preview', false)
            ->assertSee('data-receipt-kind="image"', false)
            ->assertSee('<strong>Bukti</strong>', false)
            ->assertDontSee('Pratinjau bukti transaksi')
            ->assertDontSee('target="_blank"', false);
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Lihat bukti')
            ->assertSee('data-receipt-preview', false)
            ->assertDontSee('target="_blank"', false)
            ->assertSee('>Dashboard</a>', false)
            ->assertDontSee('>Akun saya</a>', false)
            ->assertSee('>Transaksi</a>', false)
            ->assertSee('>Lihat semua</a>', false)
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 25.000');
        $warga = User::factory()->create(['role' => 'warga']);
        $this->actingAs($warga)->get('/')->assertOk()
            ->assertSee('Lihat bukti')
            ->assertSee('data-receipt-preview', false)
            ->assertDontSee('target="_blank"', false);
    }

    public function test_admin_and_resident_logout_redirect_to_the_public_homepage(): void
    {
        foreach (['admin', 'warga'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('logout'))
                ->assertRedirect(route('dashboard'));

            $this->assertGuest();
            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Kas lingkungan, transparan dan mudah dipantau');
        }
    }

    public function test_dashboard_balance_subtracts_all_expenses_from_all_income(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Pemasukan bulan ini',
            'amount' => 700000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Kegiatan RT',
            'description' => 'Pemasukan bulan lalu',
            'amount' => 100000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Pengeluaran bulan ini',
            'amount' => 250000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('Rp 700.000')->assertSee('Rp 450.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 550.000')
            ->assertSee('Pemasukan bulan ini')
            ->assertDontSee('Pemasukan bulan lalu');
    }

    public function test_public_dashboard_slides_all_current_month_transactions_in_groups_of_eight(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 9) as $number) {
            CashTransaction::create([
                'type' => 'income',
                'category' => 'Kategori '.$number,
                'description' => 'Transaksi '.$number,
                'amount' => $number * 1000,
                'transaction_date' => now()->startOfMonth()->addDays($number - 1)->toDateString(),
                'created_by' => $admin->id,
            ]);
        }
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Kategori bulan lalu',
            'description' => 'Transaksi bulan lalu',
            'amount' => 1000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Kategori 1')
            ->assertSee('Kategori 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('Kategori bulan lalu');

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('Kategori 1')
            ->assertSee('Kategori 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('Kategori bulan lalu');

        $warga = User::factory()->create(['role' => 'warga']);
        $this->actingAs($warga)->get(route('dashboard'))->assertOk()
            ->assertSee('Kategori 1')
            ->assertSee('Kategori 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('Kategori bulan lalu');
    }

    public function test_admin_creates_one_two_day_bill_for_each_active_resident_from_transaction_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Terdaftar',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        User::factory()->create(['resident_id' => $resident->id]);
        Resident::create([
            'name' => 'Warga Belum Punya Akun',
            'address' => 'Jl. Kenanga',
            'status' => 'active',
        ]);
        Resident::create([
            'name' => 'Warga Nonaktif',
            'address' => 'Jl. Mawar',
            'status' => 'inactive',
        ]);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran November',
            'amount' => '50.000',
            'due_type' => 'one_time',
        ])->assertRedirect(route('transaksi.index'));

        $bill = ResidentBill::query()->latest('id')->firstOrFail();
        $this->assertSame(now()->addDays(2)->toDateString(), $bill->due_date->toDateString());
        $this->assertDatabaseCount('bill_payments', 2);
        $this->assertDatabaseHas('bill_payments', [
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $resident->user->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_special_categories_are_forced_to_one_time_bills(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Resident::create([
            'name' => 'Warga Kegiatan',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);

        foreach (['Kegiatan RT', 'Sumbangan/Donasi', 'Perbaikan'] as $category) {
            $this->actingAs($admin)->post(route('transaksi.store'), [
                'type' => 'income',
                'category' => $category,
                'description' => 'Tagihan '.$category,
                'amount' => $category === 'Sumbangan/Donasi' ? null : '25.000',
                'due_type' => 'monthly',
            ])->assertRedirect(route('transaksi.index'));

            $due = Due::query()->where('description', 'Tagihan '.$category)->firstOrFail();
            $this->assertSame('one_time', $due->type);
            $this->assertSame($category === 'Sumbangan/Donasi' ? 0 : 25000, $due->amount);
        }
    }

    public function test_monthly_iuran_keeps_monthly_due_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran bulanan',
            'amount' => '50.000',
            'due_type' => 'monthly',
        ])->assertRedirect(route('transaksi.index'));

        $due = Due::query()->where('description', 'Iuran bulanan')->firstOrFail();
        $this->assertSame('monthly', $due->type);
        $this->assertSame(50000, $due->amount);
    }

    public function test_donation_bill_uses_flexible_amount_for_each_resident(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Donatur',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'income',
            'category' => 'Sumbangan/Donasi',
            'description' => 'Donasi pembangunan',
            'due_type' => 'one_time',
        ])->assertRedirect(route('transaksi.index'));

        $bill = ResidentBill::query()->latest('id')->firstOrFail();
        $payment = BillPayment::query()->where('resident_bill_id', $bill->id)->firstOrFail();
        $this->assertSame(0, $bill->amount);

        $this->actingAs($user)->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Nominal bebas')
            ->assertSee('Konfirmasi pembayaran')
            ->assertSee('Metode pembayaran')
            ->assertSee('data-payment-due')
            ->assertSee('Nominal yang harus dibayar')
            ->assertSee('Uang tidak cukup. Nominal yang harus dibayar tepat')
            ->assertSee('Nominal melebihi tagihan. Nominal yang harus dibayar tepat')
            ->assertSee('Transfer')
            ->assertSee('Cash');

        $this->actingAs($user)->post(route('pembayaran.cash', $payment), [
            'amount' => '75.000',
            'confirmation_id' => '0bf31af6-31dc-4b16-9bd8-4ab011bd473a',
        ])->assertRedirect(route('pembayaran.index'));
        $this->actingAs($admin)->get(route('konfirmasi-pembayaran.index'))->assertOk()
            ->assertSee('Rp 75.000')
            ->assertSee('data-amount="75000"', false);
        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.confirm', $payment), [
            'amount' => '75.000',
            'confirmation_id' => '8d8b7dd1-bf59-4a40-9088-5f5c2cad92dd',
        ])->assertRedirect(route('konfirmasi-pembayaran.index'));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'income',
            'category' => 'Sumbangan/Donasi',
            'amount' => 75000,
        ]);
    }

    public function test_cash_mismatch_shows_specific_message_without_creating_pending_payment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Cash',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran cash',
            'amount' => 20000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
        ]);

        $this->actingAs($user)->post(route('pembayaran.cash', $payment), [
            'amount' => '10.000',
            'confirmation_id' => '5ac42e10-b801-4f63-86dc-abb8fa1ab882',
        ])->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas('payment_cash_error', 'Uang tidak cukup. Nominal yang harus dibayar tepat Rp 20.000.');

        $this->assertDatabaseCount('bill_payment_attempts', 0);
        $this->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Uang tidak cukup. Nominal yang harus dibayar tepat Rp 20.000.')
            ->assertDontSee('Periksa kembali data yang dimasukkan.');
    }

    public function test_manual_confirmation_adds_income_once_and_user_can_download_invoice_and_excel(): void
    {
        $resident = Resident::create([
            'name' => 'Warga Pembayar',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran November',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => ($admin = User::factory()->create(['role' => 'admin']))->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
        ]);

        $confirmation = [
            'amount' => '50.000',
            'confirmation_id' => '7f1bc233-dde4-4f4b-8a4c-9f8cf0957948',
        ];
        $this->actingAs($user)->post(route('pembayaran.cash', $payment), [
            'amount' => '50.000',
            'confirmation_id' => '064e0358-cbe3-48fd-9473-43572f55e4d4',
        ])->assertRedirect(route('pembayaran.index'));
        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.confirm', $payment), $confirmation)
            ->assertRedirect(route('konfirmasi-pembayaran.index'))
            ->assertSessionHas('success', 'Pembayaran berhasil dikonfirmasi dan dicatat sebagai pemasukan kas.');
        $attempt = BillPaymentAttempt::query()->firstOrFail();
        $this->assertSame('settlement', $attempt->status);
        $this->assertSame(50000, $attempt->amount);
        $this->post(route('konfirmasi-pembayaran.confirm', $payment), $confirmation)
            ->assertSessionHas('success', 'Konfirmasi pembayaran ini sudah pernah dicatat.');

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertNull($payment->gateway_transaction_id);
        $this->assertSame('Cash', $payment->payment_type);
        $this->assertDatabaseCount('cash_transactions', 1);
        $this->assertDatabaseHas('cash_transactions', [
            'id' => $payment->cash_transaction_id,
            'type' => 'income',
            'amount' => 50000,
            'resident_id' => $resident->id,
        ]);

        $invoice = $this->actingAs($user)->get(route('pembayaran.invoice', $payment));
        $invoice->assertOk()
            ->assertDownload('invoice-kas-rt-'.$payment->id.'.pdf');
        $this->assertStringStartsWith('%PDF-', $invoice->getContent());
        $this->view('warga.pembayaran.invoice', ['payment' => $payment])
            ->assertDontSee('Metode pembayaran')
            ->assertDontSee('Referensi pembayaran')
            ->assertDontSee('ID transaksi kas terakhir');
        $excel = $this->get(route('pembayaran.export'))->assertOk()
            ->assertDownload('pembayaran-seluruh-warga-kas-rt.xls')
            ->streamedContent();
        $this->assertStringContainsString('Iuran November', $excel);
        $this->assertStringContainsString('50000', $excel);
        $this->assertStringContainsString('Warga Pembayar', $excel);
        $this->assertTrue((new \DOMDocument())->loadXML($excel));

        $admin = User::query()->findOrFail($bill->created_by);
        $this->actingAs($admin)->get(route('warga.index'))->assertOk()
            ->assertDontSee('Iuran November')
            ->assertSee('Warga Pembayar')
            ->assertDontSee('Riwayat')
            ->assertDontSee('Lunas')
            ->assertDontSee('Hapus');

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('warga.destroy'));
    }

    public function test_admin_and_resident_exports_contain_the_same_confirmed_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran November warga',
            'amount' => 10000,
            'due_date' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $firstResident = Resident::create([
            'name' => 'Siti Pembayar',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $firstUser = User::factory()->create([
            'role' => 'warga',
            'resident_id' => $firstResident->id,
        ]);
        $firstPayment = $bill->payments()->create([
            'resident_id' => $firstResident->id,
            'user_id' => $firstUser->id,
            'resident_name' => $firstResident->name,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $firstPayment->attempts()->create([
            'order_id' => 'KASRT-EXPORT-SITI',
            'amount' => 10000,
            'status' => 'settlement',
        ]);

        $secondResident = Resident::create([
            'name' => 'Budi Pembayar',
            'address' => 'Jl. Kenanga',
            'status' => 'active',
        ]);
        $secondUser = User::factory()->create([
            'role' => 'warga',
            'resident_id' => $secondResident->id,
        ]);
        $secondBill = ResidentBill::create([
            'category' => 'Kegiatan RT',
            'description' => 'Iuran khusus Budi',
            'amount' => 10000,
            'due_date' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
        ]);
        $secondPayment = $secondBill->payments()->create([
            'resident_id' => $secondResident->id,
            'user_id' => $secondUser->id,
            'resident_name' => $secondResident->name,
        ]);
        $secondPayment->attempts()->create([
            'order_id' => 'KASRT-EXPORT-BUDI',
            'amount' => 4000,
            'status' => 'settlement',
        ]);

        $unpaidResident = Resident::create([
            'name' => 'Warga Belum Bayar',
            'address' => 'Jl. Mawar',
            'status' => 'active',
        ]);
        $unpaidPayment = $bill->payments()->create([
            'resident_id' => $unpaidResident->id,
            'resident_name' => $unpaidResident->name,
        ]);
        $unpaidPayment->attempts()->create([
            'order_id' => 'KASRT-EXPORT-UNPAID',
            'amount' => 10000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('warga.index'))->assertOk()
            ->assertDontSee('Ekspor Excel pembayaran warga')
            ->assertDontSee('Hapus tagihan');
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('transaksi.bill.destroy'));
        $adminExcel = $this->get(route('warga.pembayaran.export'))->assertOk()
            ->assertDownload('pembayaran-seluruh-warga-kas-rt.xls')
            ->streamedContent();
        $this->assertStringContainsString('Siti Pembayar', $adminExcel);
        $this->assertStringContainsString('Budi Pembayar', $adminExcel);
        $this->assertStringContainsString('Dibayar sebagian', $adminExcel);
        $this->assertStringNotContainsString('Warga Belum Bayar', $adminExcel);

        $this->actingAs($firstUser)->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Ekspor Excel pembayaran warga');
        $residentExcel = $this->get(route('pembayaran.export'))->assertOk()
            ->assertDownload('pembayaran-seluruh-warga-kas-rt.xls')
            ->streamedContent();
        $this->assertStringContainsString('Iuran November warga', $residentExcel);
        $this->assertStringContainsString('Siti Pembayar', $residentExcel);
        $this->assertStringContainsString('Iuran khusus Budi', $residentExcel);
        $this->assertStringContainsString('Budi Pembayar', $residentExcel);
        $this->assertStringNotContainsString('Warga Belum Bayar', $residentExcel);
        $this->assertSame($adminExcel, $residentExcel);

        $this->actingAs($secondUser)->get(route('warga.pembayaran.export'))->assertForbidden();
    }

    public function test_resident_must_pay_the_exact_remaining_amount_and_alert_stays_until_paid(): void
    {
        config(['services.midtrans.server_key' => null]);
        $resident = Resident::create([
            'name' => 'Warga Cicil',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran dua hari',
            'amount' => 10000,
            'due_date' => now()->subDay()->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
        ]);
        $payment->attempts()->create([
            'order_id' => 'KASRT-ALREADY-PAID-PART',
            'amount' => 4000,
            'status' => 'settlement',
        ]);
        $partialTransaction = CashTransaction::create([
            'type' => 'income',
            'category' => $bill->category,
            'description' => $bill->description.' - '.$resident->name,
            'amount' => 4000,
            'transaction_date' => now()->toDateString(),
            'resident_id' => $resident->id,
            'created_by' => $admin->id,
        ]);
        $payment->update([
            'cash_transaction_id' => $partialTransaction->id,
            'payment_type' => 'Konfirmasi manual',
        ]);

        $this->actingAs($user)->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Transaksi saya')
            ->assertSee('Transfer')
            ->assertSee('Cash')
            ->assertDontSee('MIDTRANS_SERVER_KEY')
            ->assertDontSee('Bayar melalui Midtrans')
            ->assertSee('Peringatan muncul segera setelah tagihan dibuat');
        $this->actingAs($user)->post(route('pembayaran.cash', $payment), [
            'amount' => '6.000',
            'confirmation_id' => 'fa79b459-4892-4cf1-a41d-e5e10138b7a1',
        ])->assertRedirect(route('pembayaran.index'));
        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.confirm', $payment), [
            'amount' => 15000,
            'confirmation_id' => '95b341e5-2ecc-4c77-9b83-c2310f379fe3',
        ])
            ->assertSessionHasErrors([
                'amount' => 'Nominal harus tepat Rp 6.000.',
            ]);
        $this->post(route('konfirmasi-pembayaran.confirm', $payment), [
            'amount' => 4000,
            'confirmation_id' => '08ca4a7c-5f6e-4e8d-92be-8c51952bf167',
        ])->assertSessionHasErrors([
            'amount' => 'Nominal harus tepat Rp 6.000.',
        ]);
        $this->assertDatabaseCount('bill_payment_attempts', 2);
        $this->assertDatabaseCount('cash_transactions', 1);

        $payment->refresh();
        $this->assertSame('pending', $payment->status);
        $this->actingAs($user)->get(route('akun.edit'))->assertOk()
            ->assertSee('Peringatan muncul segera setelah tagihan dibuat');
        $this->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Dibayar sebagian')
            ->assertSee('Sisa Rp 6.000');

        $finalConfirmation = [
            'amount' => 6000,
            'confirmation_id' => '6f53774d-46bc-414f-b284-526914df170e',
        ];
        $this->actingAs($admin)->post(route('konfirmasi-pembayaran.confirm', $payment), $finalConfirmation)
            ->assertRedirect(route('konfirmasi-pembayaran.index'))
            ->assertSessionHas('success', 'Pembayaran berhasil dikonfirmasi dan dicatat sebagai pemasukan kas.');
        $finalAttempt = BillPaymentAttempt::query()->latest('id')->firstOrFail();
        $this->assertSame(6000, $finalAttempt->amount);
        $this->assertSame('settlement', $finalAttempt->status);
        $this->post(route('konfirmasi-pembayaran.confirm', $payment), $finalConfirmation)
            ->assertSessionHas('success', 'Konfirmasi pembayaran ini sudah pernah dicatat.');

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame(10000, CashTransaction::query()->sum('amount'));
        $this->assertDatabaseCount('cash_transactions', 2);
        $this->get(route('akun.edit'))->assertOk()
            ->assertDontSee('Peringatan muncul segera setelah tagihan dibuat');
    }

    public function test_invalid_midtrans_signature_cannot_record_cash_income(): void
    {
        config(['services.midtrans.server_key' => 'test-server-key']);
        $admin = User::factory()->create(['role' => 'admin']);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran November',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_name' => 'Warga Tanpa Akun',
        ]);
        $attempt = $payment->attempts()->create([
            'order_id' => 'KASRT-INVALID-SIGNATURE',
            'amount' => 50000,
        ]);

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => str_repeat('0', 128),
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $mismatchedAmount = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50001.00',
            'transaction_status' => 'settlement',
        ];
        $mismatchedAmount['signature_key'] = hash(
            'sha512',
            $mismatchedAmount['order_id'].$mismatchedAmount['status_code'].$mismatchedAmount['gross_amount'].'test-server-key',
        );
        $this->postJson(route('midtrans.notification'), $mismatchedAmount)->assertStatus(422);

        $this->assertDatabaseCount('cash_transactions', 0);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_resident_dashboard_alerts_immediately_for_unpaid_bill_before_due_date(): void
    {
        $resident = Resident::create([
            'name' => 'Warga Terlambat',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['resident_id' => $resident->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran jatuh tempo',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => User::factory()->create(['role' => 'admin'])->id,
        ]);
        BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'user_id' => $user->id,
            'resident_name' => $resident->name,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('belum lunas')
            ->assertSee('Peringatan muncul segera setelah tagihan dibuat')
            ->assertDontSee('melewati jatuh tempo')
            ->assertSee(route('pembayaran.index'));
        $this->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Belum bayar')
            ->assertSee('Transfer')
            ->assertSee('Cash');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('warga.index'))->assertOk()
            ->assertDontSee('Iuran jatuh tempo')
            ->assertDontSee('Belum bayar');
    }

    public function test_resident_cannot_open_another_residents_invoice_or_confirm_payment(): void
    {
        $residentOne = Resident::create([
            'name' => 'Warga Pertama',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $residentTwo = Resident::create([
            'name' => 'Warga Kedua',
            'address' => 'Jl. Kenanga',
            'status' => 'active',
        ]);
        $owner = User::factory()->create(['resident_id' => $residentOne->id]);
        $otherUser = User::factory()->create(['resident_id' => $residentTwo->id]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Tagihan privat',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => User::factory()->create(['role' => 'admin'])->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $residentOne->id,
            'user_id' => $owner->id,
            'resident_name' => $residentOne->name,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($otherUser)->get(route('pembayaran.invoice', $payment))->assertNotFound();
        $this->post(route('pembayaran.cash', $payment))->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('pembayaran.checkout'));
        $this->get(route('pembayaran.index'))->assertOk()
            ->assertDontSee('Tagihan privat');
    }

    public function test_admin_can_create_an_expense_transaction_without_a_resident(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Biaya perbaikan',
            'amount' => 50000,
            'transaction_date' => now()->toDateString(),
            'receipt' => UploadedFile::fake()->image('bukti-pengeluaran.jpg'),
        ])->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('cash_transactions', [
            'resident_id' => null,
            'created_by' => $user->id,
            'amount' => 50000,
            'type' => 'expense',
        ]);
        $expense = CashTransaction::query()->where('description', 'Biaya perbaikan')->firstOrFail();
        Storage::disk('public')->assertExists($expense->receipt_path);
        $this->actingAs($user)->get(route('transaksi.index'))->assertOk()
            ->assertSee('Lihat bukti')
            ->assertSee(asset('storage/'.ltrim($expense->receipt_path, '/')), false)
            ->assertSee('data-receipt-preview', false)
            ->assertDontSee('target="_blank"', false);
    }

    public function test_admin_can_record_monthly_dues_for_all_residents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Resident::create(['name' => 'Warga Pertama', 'address' => 'Jl. Melati', 'status' => 'active']);
        Resident::create(['name' => 'Warga Kedua', 'address' => 'Jl. Kenanga', 'status' => 'active']);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran bulanan warga',
            'amount' => 100000,
            'due_type' => 'monthly',
        ])->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('resident_bills', [
            'category' => 'Iuran bulanan',
            'description' => 'Iuran bulanan warga - '.now()->locale('id')->translatedFormat('F Y'),
            'amount' => 100000,
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('bill_payments', 2);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_transaction_amount_accepts_indonesian_thousand_separators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Iuran warga',
            'amount' => '10.000',
            'transaction_date' => now()->toDateString(),
            'resident_id' => '',
        ])->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('cash_transactions', [
            'description' => 'Iuran warga',
            'amount' => 10000,
        ]);
    }

    public function test_transaction_category_must_be_a_predefined_option(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Lainnya',
            'description' => 'Biaya tambahan',
            'amount' => 10000,
            'transaction_date' => now()->toDateString(),
            'resident_id' => '',
        ])->assertSessionHasErrors('category');

        $this->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran warga',
            'amount' => 10000,
            'transaction_date' => now()->toDateString(),
            'resident_id' => '',
        ])->assertSessionHasErrors('category');

        $this->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Kegiatan RT',
            'description' => 'Konsumsi rapat RT',
            'amount' => 10000,
            'transaction_date' => now()->toDateString(),
            'resident_id' => '',
        ])->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('cash_transactions', [
            'category' => 'Kegiatan RT',
            'resident_id' => null,
            'created_by' => $admin->id,
        ]);
    }

    public function test_transaction_amount_must_be_positive(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post(route('transaksi.store'), [
            'type' => 'expense',
            'category' => 'Operasional',
            'description' => 'Pengeluaran tidak valid',
            'amount' => 0,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_report_filters_transactions_and_calculates_period_totals(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $today = now()->toDateString();
        $thisMonth = now()->startOfMonth()->toDateString();

        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => 'Iuran warga',
            'amount' => 70000,
            'transaction_date' => $today,
            'created_by' => $user->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Operasional',
            'description' => 'Biaya kebersihan',
            'amount' => 30000,
            'transaction_date' => $today,
            'created_by' => $user->id,
        ]);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => 'Transaksi periode lain',
            'amount' => 90000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('transaksi.index', [
            'from' => $thisMonth,
            'to' => $today,
            'type' => 'income',
        ]))->assertOk()
            ->assertSee('Rp 70.000')
            ->assertSee('Iuran warga')
            ->assertDontSee('Biaya kebersihan')
            ->assertDontSee('Transaksi periode lain');
    }

    public function test_admin_cannot_edit_or_delete_transactions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => 'Iuran tetap tercatat',
            'amount' => 50000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('transaksi.index'))->assertOk()
            ->assertSee('Iuran tetap tercatat')
            ->assertDontSee('>Ubah</a>', false)
            ->assertDontSee('>Hapus</button>', false)
            ->assertDontSee('Hapus transaksi?')
            ->assertDontSee('>Aksi</th>', false);

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('transaksi.edit'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('transaksi.update'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('transaksi.destroy'));
        $this->assertDatabaseHas('cash_transactions', [
            'description' => 'Iuran tetap tercatat',
            'amount' => 50000,
        ]);
    }

    public function test_admin_transaction_list_totals_match_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([
            ['income', 70000, 'Pemasukan terpilih'],
            ['expense', 20000, 'Pengeluaran terpilih'],
            ['income', 90000, 'Pemasukan periode lain'],
        ] as [$type, $amount, $description]) {
            CashTransaction::create([
                'type' => $type,
                'category' => 'Kas',
                'description' => $description,
                'amount' => $amount,
                'transaction_date' => str_contains($description, 'periode lain')
                    ? now()->subMonthNoOverflow()->toDateString()
                    : now()->toDateString(),
                'created_by' => $admin->id,
            ]);
        }

        $this->assertSame(160000, CashTransaction::query()->where('type', 'income')
            ->whereDate('transaction_date', '<=', now()->toDateString())->sum('amount'));
        $this->assertSame(20000, CashTransaction::query()->where('type', 'expense')
            ->whereDate('transaction_date', '<=', now()->toDateString())->sum('amount'));

        $this->actingAs($admin)->get(route('transaksi.index', [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]))->assertOk()
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Sisa saldo per')
            ->assertSee('Rp 140.000')
            ->assertDontSee('Pemasukan periode lain');
    }

    public function test_admin_can_open_merged_transactions_page_without_date_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('transaksi.index'))->assertOk()
            ->assertSee('Semua jenis')
            ->assertSee('Daftar Transaksi')
            ->assertSee('Ekspor Excel')
            ->assertSee('Kosongkan kedua tanggal')
            ->assertDontSee('Hapus transaksi?')
            ->assertDontSee('Ya, hapus transaksi')
            ->assertDontSee('onsubmit=');
    }

    public function test_admin_transaction_list_uses_slider_in_groups_of_eight(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 9) as $number) {
            CashTransaction::create([
                'type' => 'income',
                'category' => 'Iuran',
                'description' => 'Transaksi daftar '.$number,
                'amount' => $number * 1000,
                'transaction_date' => now()->startOfMonth()->addDays($number - 1)->toDateString(),
                'created_by' => $admin->id,
            ]);
        }

        $this->actingAs($admin)->get(route('transaksi.index'))->assertOk()
            ->assertSee('Transaksi daftar 1')
            ->assertSee('Transaksi daftar 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('aria-label="Pagination Navigation"', false);
    }

    public function test_admin_can_export_all_transactions_across_months_as_excel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => '=HYPERLINK("https://example.test")',
            'amount' => 50000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Pengeluaran bulan lalu',
            'amount' => 20000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('transaksi.export'));

        $response->assertOk()->assertDownload('transaksi-kas-rt-awal-sekarang.xls');
        $excel = $response->streamedContent();
        $this->assertStringContainsString('<Workbook', $excel);
        $this->assertStringContainsString('&apos;=HYPERLINK', $excel);
        $this->assertStringContainsString('Pengeluaran bulan lalu', $excel);
        $this->assertTrue((new \DOMDocument())->loadXML($excel));
    }

    public function test_public_can_export_current_month_cash_transactions_without_personal_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran',
            'description' => 'Iuran bulan ini - Nama Warga',
            'amount' => 50000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Pengeluaran bulan lalu',
            'amount' => 20000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('laporan.transaksi.export'));

        $response->assertOk()->assertDownload('transaksi-kas-rt-bulan-ini.xls');
        $excel = $response->streamedContent();
        $this->assertStringContainsString('Pemasukan', $excel);
        $this->assertStringNotContainsString('Pengeluaran', $excel);
        $this->assertStringNotContainsString('Perbaikan', $excel);
        $this->assertStringContainsString('50000', $excel);
        $this->assertStringNotContainsString('20000', $excel);
        $this->assertStringNotContainsString('Nama Warga', $excel);
        $this->assertStringNotContainsString('Pengeluaran bulan lalu', $excel);
        $this->assertTrue((new \DOMDocument())->loadXML($excel));
    }

    public function test_warga_cannot_access_admin_transactions_or_exports(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get(route('transaksi.index'))->assertForbidden();
        $this->get(route('transaksi.export'))->assertForbidden();
        $this->get(route('transaksi.create'))->assertForbidden();
        $this->get(route('pembayaran.index'))->assertForbidden();
    }

    public function test_admin_can_sign_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);

        $this->get(route('login'))->assertOk()->assertSee('Email atau Nama Lengkap');
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Ganti Password')
            ->assertSee('Keluar')
            ->assertDontSee('sidebar-account');
    }

    public function test_user_can_sign_in_with_a_unique_full_name(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.test',
        ]);

        $this->post(route('login.store'), [
            'email' => 'Siti Aminah',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_must_use_email_when_full_name_is_not_unique(): void
    {
        User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.one@example.test',
        ]);
        User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.two@example.test',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'Siti Aminah',
            'password' => 'password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Nama lengkap digunakan oleh beberapa akun. Silakan masuk menggunakan email.']);

        $this->assertGuest();
    }

    public function test_admin_can_open_resident_and_transaction_forms(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Resident::create([
            'name' => 'Warga Nonaktif',
            'address' => 'Jl. Kenanga',
            'status' => 'inactive',
        ]);

        $this->actingAs($user)->get(route('warga.create'))->assertOk()
            ->assertSee('Nama lengkap')
            ->assertDontSee('Iuran bulanan (Rp)');
        $this->get(route('transaksi.create'))->assertOk()
            ->assertSee('Buat Tagihan')
            ->assertSee('Jenis transaksi')
            ->assertSee('Iuran bulanan')
            ->assertSee('Kegiatan RT')
            ->assertSee('Sumbangan/Donasi')
            ->assertSee('Perbaikan')
            ->assertSee('Tipe Iuran')
            ->assertSee('Bulanan')
            ->assertSee('Sekali bayar')
            ->assertSee('value="income"', false)
            ->assertSee('value="Pemasukan — tagihan warga" readonly', false)
            ->assertDontSee('<select id="entry-type"', false)
            ->assertSee('data-entry-due-type')
            ->assertSee('data-one-time="true"', false)
            ->assertSee('value="Sekali bayar"', false)
            ->assertSee('dueTypeField?.replaceWith(staticField)', false)
            ->assertSee('name="description"', false)
            ->assertSee('Keterangan *')
            ->assertDontSee('Warga Nonaktif')
            ->assertSee('data-entry-flexible-note')
            ->assertSee('Warga menentukan nominal sendiri untuk Sumbangan/Donasi.')
            ->assertSee('Buat tagihan untuk semua warga')
            ->assertSee('jatuh tempo 2 hari')
            ->assertDontSee('Tagihan ke semua warga')
            ->assertDontSee('Iuran kebersihan')
            ->assertDontSee('Iuran keamanan')
            ->assertDontSee('Kebersihan')
            ->assertDontSee('Keamanan');

        $this->get(route('transaksi.create', ['type' => 'expense']))->assertOk()
            ->assertSee('Catat Pengeluaran')
            ->assertSee('Tanggal pengeluaran')
            ->assertSee('Catat pengeluaran')
            ->assertSee('value="expense"', false)
            ->assertSee('value="Pengeluaran kas" readonly', false)
            ->assertDontSee('<select id="entry-type"', false)
            ->assertDontSee('Warga terkait')
            ->assertDontSee('name="resident_id"', false)
            ->assertSee('name="receipt" type="file"', false)
            ->assertSee('accept=".jpg,.jpeg,.png,.pdf"', false)
            ->assertDontSee('<option value="Iuran bulanan"', false)
            ->assertSee('<option value="Kegiatan RT"', false);
    }

    public function test_admin_can_create_a_resident_without_optional_nik(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post(route('warga.store'), [
            'name' => 'Siti Aminah',
            'nik' => '',
            'address' => 'Jl. Kenanga',
            'phone' => '',
            'status' => 'active',
        ])->assertRedirect(route('warga.index'));

        $this->assertDatabaseHas('residents', [
            'name' => 'Siti Aminah',
            'nik' => null,
        ]);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('residents', 'monthly_fee'));
    }

    public function test_admin_can_search_residents_and_pending_registrations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([
            ['name' => 'Siti Warga', 'email' => 'siti@example.test'],
            ['name' => 'Budi Warga', 'email' => 'budi@example.test'],
        ] as $residentData) {
            $resident = Resident::create([
                'name' => $residentData['name'],
                'address' => 'Jl. Melati',
                'status' => 'active',
            ]);
            User::factory()->create($residentData + ['resident_id' => $resident->id]);
        }

        $this->actingAs($admin)->get(route('warga.index', ['q' => 'Siti']))
            ->assertOk()
            ->assertSee('Siti Warga')
            ->assertDontSee('Budi Warga');

        foreach ([
            ['name' => 'Ayu Mendaftar', 'email' => 'ayu@example.test', 'nik' => '1111111111111111'],
            ['name' => 'Doni Mendaftar', 'email' => 'doni@example.test', 'nik' => '2222222222222222'],
        ] as $registrationData) {
            $user = User::factory()->create([
                'name' => $registrationData['name'],
                'email' => $registrationData['email'],
                'role' => 'warga',
                'account_status' => 'pending',
            ]);
            $user->registrationRequest()->create([
                'nik' => $registrationData['nik'],
                'address' => 'Jl. Kenanga',
            ]);
        }

        $this->get(route('persetujuan.index', ['q' => '1111111111111111']))
            ->assertOk()
            ->assertSee('Ayu Mendaftar')
            ->assertDontSee('Doni Mendaftar');
    }

    public function test_resident_list_shows_account_email_without_manual_add_button(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Terdaftar',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $user = User::factory()->create([
            'name' => $resident->name,
            'email' => 'warga@example.test',
            'resident_id' => $resident->id,
            'profile_photo_path' => 'profile-photos/warga.png',
        ]);
        Storage::disk('public')->put($user->profile_photo_path, 'test image');
        Resident::create([
            'name' => 'Warga Nonaktif',
            'address' => 'Jl. Kenanga',
            'status' => 'inactive',
        ]);

        $this->actingAs($admin)->get(route('warga.index'))->assertOk()
            ->assertSee('Warga')
            ->assertSee('warga@example.test')
            ->assertSee(Storage::disk('public')->url($user->profile_photo_path))
            ->assertSee('name="status"', false)
            ->assertSee('value="active"', false)
            ->assertSee('value="inactive"', false)
            ->assertSee('Ubah')
            ->assertDontSee('Ekspor Excel pembayaran warga')
            ->assertDontSee('Tagihan terbaru')
            ->assertDontSee('Status pembayaran')
            ->assertDontSee('Hapus')
            ->assertDontSee('Search:', false)
            ->assertDontSee('residents-table_wrapper', false)
            ->assertDontSee('onsubmit=')
            ->assertDontSee('Tambah warga');

        $this->get(route('warga.index', ['status' => 'active']))->assertOk()
            ->assertSee('Warga Terdaftar')
            ->assertDontSee('Warga Nonaktif');
        $this->get(route('warga.index', ['status' => 'inactive']))->assertOk()
            ->assertSee('Warga Nonaktif')
            ->assertDontSee('Warga Terdaftar');
    }

    public function test_database_seeder_creates_only_admin_without_demo_data(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'admin@kasrt.test', 'role' => 'admin']);
        $this->assertDatabaseCount('residents', 0);
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_registration_waits_for_admin_approval_before_account_can_be_used(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSee('Buat akun')
            ->assertSee('Alamat');

        $this->post(route('register.store'), [
            'name' => 'Warga Baru',
            'email' => 'warga@example.test',
            'nik' => '1234567890123456',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'warga@example.test')->firstOrFail();
        $this->assertGuest();
        $this->assertSame('warga', $user->role);
        $this->assertSame('pending', $user->account_status);
        $this->assertNull($user->resident_id);
        $this->assertDatabaseHas('resident_registration_requests', [
            'user_id' => $user->id,
            'nik' => '1234567890123456',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
        ]);
        $this->assertDatabaseCount('residents', 0);

        $this->get(route('login'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda masih menunggu persetujuan admin.']);

        $this->assertGuest();
    }

    public function test_registration_photo_is_shown_in_approval_and_resident_lists(): void
    {
        Storage::fake('public');
        $this->get(route('register'))->assertOk()
            ->assertSee('Foto profil (opsional)')
            ->assertSee('multipart/form-data')
            ->assertDontSee('Maksimal 2 MB');

        $this->post(route('register.store'), [
            'name' => 'Warga Foto Daftar',
            'email' => 'foto-daftar@example.test',
            'address' => 'Jl. Melati',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'profile_photo' => UploadedFile::fake()->image('foto-daftar.png', 100, 100)->size(2500),
        ])->assertRedirect(route('login'));

        $user = User::query()->where('email', 'foto-daftar@example.test')->firstOrFail();
        $this->assertNotNull($user->profile_photo_path);
        $this->assertSame('Jl. Melati', $user->address);
        Storage::disk('public')->assertExists($user->profile_photo_path);

        $admin = User::factory()->create(['role' => 'admin']);
        $photoUrl = Storage::disk('public')->url($user->profile_photo_path);
        $this->actingAs($admin)->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Warga Foto Daftar')
            ->assertSee($photoUrl);

        $this->post(route('persetujuan.approve', $user))
            ->assertRedirect(route('persetujuan.index'));
        $this->get(route('warga.index'))
            ->assertOk()
            ->assertSee('Warga Foto Daftar')
            ->assertSee('/storage/'.$user->profile_photo_path);
    }

    public function test_admin_approval_creates_resident_and_activates_the_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'name' => 'Warga Menunggu',
            'role' => 'warga',
            'account_status' => 'pending',
        ]);
        $registration = $user->registrationRequest()->create([
            'nik' => '1234567890123456',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
        ]);

        $this->actingAs($admin)->get(route('persetujuan.index'))->assertOk()
            ->assertSee('Warga Menunggu')
            ->assertSee('Jl. Melati')
            ->assertSee('Setujui pendaftaran?')
            ->assertSee('Ya, setujui akun')
            ->assertDontSee('onsubmit=');

        $this->post(route('persetujuan.approve', $user))
            ->assertRedirect(route('persetujuan.index'));

        $user->refresh();
        $this->assertSame('active', $user->account_status);
        $this->assertNotNull($user->resident_id);
        $this->assertDatabaseHas('residents', [
            'id' => $user->resident_id,
            'name' => 'Warga Menunggu',
            'nik' => '1234567890123456',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('resident_registration_requests', [
            'id' => $registration->id,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'address' => 'Jl. Melati',
        ]);

        $this->post(route('logout'));
        $this->get(route('login'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_approving_existing_resident_nik_links_account_to_existing_unpaid_bill(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Nama Lama',
            'nik' => '1234567890123456',
            'address' => 'Alamat Lama',
            'status' => 'active',
        ]);
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran bulan ini',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        $payment = BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $resident->id,
            'resident_name' => $resident->name,
        ]);
        $user = User::factory()->create([
            'name' => 'Nama Warga',
            'role' => 'warga',
            'account_status' => 'pending',
        ]);
        $user->registrationRequest()->create([
            'nik' => $resident->nik,
            'address' => 'Alamat Baru',
            'phone' => '08123456789',
        ]);

        $this->actingAs($admin)->post(route('persetujuan.approve', $user))
            ->assertRedirect(route('persetujuan.index'));

        $this->assertSame($resident->id, $user->fresh()->resident_id);
        $this->assertDatabaseCount('residents', 1);
        $this->assertDatabaseHas('bill_payments', [
            'id' => $payment->id,
            'user_id' => $user->id,
            'resident_id' => $resident->id,
        ]);
        $this->assertDatabaseHas('residents', [
            'id' => $resident->id,
            'name' => 'Nama Warga',
            'address' => 'Alamat Baru',
        ]);
    }

    public function test_non_admin_cannot_review_registration_requests(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get(route('persetujuan.index'))->assertForbidden();
    }

    public function test_warga_can_change_their_password_from_account_settings(): void
    {
        $resident = Resident::create([
            'name' => 'Warga Profil',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['role' => 'warga', 'resident_id' => $resident->id]);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee('>Dashboard</a>', false)
            ->assertSee('>Iuran &amp; Pembayaran</a>', false)
            ->assertSee('Profil Saya')
            ->assertSee('Ganti Password')
            ->assertSee('Keluar')
            ->assertDontSee('sidebar-account')
            ->assertDontSee('>Akun saya</a>', false)
            ->assertDontSee('>Edit profil</a>', false);
        $this->actingAs($user)->get(route('akun.edit'))->assertOk()
            ->assertSee('Ganti kata sandi')
            ->assertSee('Alamat')
            ->assertSee('Nomor telepon')
            ->assertSee('08123456789');
        $this->put(route('akun.password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('akun.edit'));

        $this->assertTrue(password_verify('password-baru-123', $user->fresh()->password));
    }

    public function test_admin_and_resident_can_upload_and_replace_profile_photos(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $resident = Resident::create([
            'name' => 'Warga Foto',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);
        $warga = User::factory()->create([
            'name' => 'Warga Foto',
            'role' => 'warga',
            'resident_id' => $resident->id,
        ]);

        foreach ([$admin, $warga] as $user) {
            $this->actingAs($user)->get(route('akun.edit'))->assertOk()
                ->assertSee('Gambar')
                ->assertSee('Alamat')
                ->assertSee('Klik untuk Ubah Profil')
                ->assertSee('profile_photo')
                ->assertSee('multipart/form-data');

            $this->put(route('akun.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $user->isAdmin() ? '' : 'Jl. Melati',
                'phone' => $user->isAdmin() ? null : '08123456789',
                'profile_photo' => UploadedFile::fake()->image('foto-profil.png', 120, 120)->size($user->isAdmin() ? 2500 : 150),
            ])->assertRedirect(route('akun.edit'));

            $user->refresh();
            $this->assertNotNull($user->profile_photo_path);
            Storage::disk('public')->assertExists($user->profile_photo_path);
            $this->get(route('akun.edit'))
                ->assertSee(Storage::disk('public')->url($user->profile_photo_path));

            if ($user->isAdmin()) {
                $previousPhotoPath = $user->profile_photo_path;
                $this->put(route('akun.update'), [
                    'name' => $user->name,
                    'email' => $user->email,
                    'address' => '',
                    'profile_photo' => UploadedFile::fake()->image('foto-baru.jpg', 120, 120)->size(150),
                ])->assertRedirect(route('akun.edit'));

                $this->assertNotSame($previousPhotoPath, $user->fresh()->profile_photo_path);
                Storage::disk('public')->assertMissing($previousPhotoPath);
            }
        }

        $currentPhotoPath = $warga->fresh()->profile_photo_path;
        $this->put(route('akun.update'), [
            'name' => $warga->name,
            'email' => $warga->email,
            'address' => 'Jl. Melati',
            'profile_photo' => UploadedFile::fake()->create('foto.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('profile_photo');

        $this->assertSame($currentPhotoPath, $warga->fresh()->profile_photo_path);
        Storage::disk('public')->assertExists($currentPhotoPath);
    }

    public function test_warga_can_update_email_and_phone_from_account_settings(): void
    {
        $resident = Resident::create([
            'name' => 'Warga Profil',
            'address' => 'Jl. Melati',
            'phone' => '08123456789',
            'status' => 'active',
        ]);
        $user = User::factory()->create([
            'name' => 'Warga Profil',
            'email' => 'warga-lama@example.test',
            'role' => 'warga',
            'resident_id' => $resident->id,
        ]);

        $this->actingAs($user)->put(route('akun.update'), [
            'name' => 'Nama Baru',
            'email' => 'warga-baru@example.test',
            'address' => 'Jl. Anggrek',
            'phone' => '08198765432',
        ])->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'warga-baru@example.test',
        ]);
        $this->assertDatabaseHas('residents', [
            'id' => $resident->id,
            'name' => 'Nama Baru',
            'address' => 'Jl. Anggrek',
            'phone' => '08198765432',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'address' => 'Jl. Anggrek',
        ]);
    }

}
