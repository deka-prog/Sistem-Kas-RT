<?php

namespace Tests\Feature;

use App\Models\BillPayment;
use App\Models\CashTransaction;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpensePagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeResidentUser(): User
    {
        $resident = Resident::create([
            'name' => 'Warga Uji',
            'address' => 'Jl. Melati',
            'status' => 'active',
        ]);

        return User::factory()->create(['resident_id' => $resident->id]);
    }

    public function test_admin_can_open_expense_pages_and_sidebar_link_is_shown(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('pengeluaran.index'))
            ->assertOk()
            ->assertSee('Pengeluaran Kas')
            ->assertSee('>Pengeluaran Kas</a>', false)
            ->assertSee('>Transaksi</a>', false)
            ->assertDontSee('Warga terkait')
            ->assertDontSee('Anggaran')
            ->assertDontSee('Ekspor Excel')
            ->assertDontSee('Catat pengeluaran')
            ->assertDontSee('Rincian per kategori')
            ->assertDontSee('name="category"', false)
            ->assertDontSee('>Pengeluaran</a>', false);
        $this->actingAs($admin)->get(route('pengeluaran.create'))
            ->assertOk()
            ->assertSee('Catat Pengeluaran');
    }

    public function test_admin_expense_is_saved_and_synced_to_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Pemasukan awal',
            'amount' => 200000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('pengeluaran.store'), [
            'category' => 'Kebersihan',
            'description' => 'Beli sapu dan pengki',
            'amount' => '35.000',
            'transaction_date' => now()->toDateString(),
            'resident_id' => '',
        ])->assertRedirect(route('pengeluaran.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cash_transactions', [
            'type' => 'expense',
            'category' => 'Kebersihan',
            'amount' => 35000,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('pengeluaran.index'))
            ->assertOk()
            ->assertSee('Beli sapu dan pengki')
            ->assertSee('Rp 35.000');
        $this->actingAs($admin)->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('Beli sapu dan pengki');
        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Rp 165.000');
    }

    public function test_expense_history_receipt_uses_preview_like_transactions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Perbaikan jalan',
            'amount' => 50000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
            'receipt_path' => 'receipts/bukti-perbaikan.jpg',
        ]);

        $this->actingAs($admin)->get(route('pengeluaran.index'))->assertOk()
            ->assertSee('>Bukti</th>', false)
            ->assertDontSee('>Nota</th>', false)
            ->assertSee('data-receipt-preview', false)
            ->assertSee('data-receipt-kind="image"', false)
            ->assertDontSee('target="_blank"', false);
    }

    public function test_expense_history_uses_slider_in_groups_of_eight(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 9) as $number) {
            CashTransaction::create([
                'type' => 'expense',
                'category' => 'Kebersihan',
                'description' => 'Pengeluaran riwayat '.$number,
                'amount' => $number * 1000,
                'transaction_date' => now()->startOfMonth()->addDays($number - 1)->toDateString(),
                'created_by' => $admin->id,
            ]);
        }

        $this->actingAs($admin)->get(route('pengeluaran.index'))->assertOk()
            ->assertSee('Pengeluaran riwayat 1')
            ->assertSee('Pengeluaran riwayat 9')
            ->assertSee('data-slide="1"', false)
            ->assertSee('data-slider-prev', false)
            ->assertSee('data-slider-next', false)
            ->assertDontSee('data-slide-index', false)
            ->assertDontSee('aria-label="Pagination Navigation"', false)
            ->assertDontSee('Warga terkait');
    }

    public function test_expense_validation_rejects_bad_input(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('pengeluaran.store'), [
            'category' => 'Kategori Palsu',
            'description' => '',
            'amount' => '0',
            'transaction_date' => 'bukan-tanggal',
        ])->assertSessionHasErrors(['category', 'description', 'amount', 'transaction_date']);

        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_expense_filter_by_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Keamanan',
            'description' => 'Gaji satpam',
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Perbaikan',
            'description' => 'Servis pompa',
            'amount' => 50000,
            'transaction_date' => now()->subMonthNoOverflow()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('pengeluaran.index', [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Gaji satpam')
            ->assertDontSee('Servis pompa');
    }

    public function test_resident_cannot_open_admin_expense_pages(): void
    {
        $user = $this->makeResidentUser();

        $this->actingAs($user)->get(route('pengeluaran.index'))->assertForbidden();
        $this->actingAs($user)->get(route('pengeluaran.create'))->assertForbidden();
        $this->actingAs($user)->post(route('pengeluaran.store'), [
            'category' => 'Kebersihan',
            'description' => 'Percobaan',
            'amount' => '1000',
            'transaction_date' => now()->toDateString(),
        ])->assertForbidden();
        $this->assertDatabaseCount('cash_transactions', 0);
    }

    public function test_resident_sees_read_only_expense_page_without_sidebar_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->makeResidentUser();
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Sosial',
            'description' => 'Santunan warga sakit',
            'amount' => 75000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
        CashTransaction::create([
            'type' => 'income',
            'category' => 'Iuran bulanan',
            'description' => 'Iuran tidak boleh tampil',
            'amount' => 999000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($user)->get(route('pengeluaran-rt.index'))
            ->assertOk()
            ->assertSeeInOrder(['>Arus Kas</a>', '>Iuran &amp; Pembayaran</a>'], false)
            ->assertSee('Pengeluaran RT')
            ->assertSee('Santunan warga sakit')
            ->assertSee('Rp 75.000')
            ->assertDontSee('Iuran tidak boleh tampil')
            ->assertDontSee('>Pengeluaran RT</a>', false);
    }

    public function test_resident_expense_page_rejects_invalid_month(): void
    {
        $user = $this->makeResidentUser();

        $this->actingAs($user)->get(route('pengeluaran-rt.index', ['month' => 'abc']))
            ->assertSessionHasErrors('month');
    }

    public function test_admin_cannot_open_resident_expense_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('pengeluaran-rt.index'))->assertForbidden();
    }

    public function test_user_dashboard_shows_new_panels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->makeResidentUser();
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => 'Iuran Desember',
            'amount' => 50000,
            'due_date' => now()->addDays(2)->toDateString(),
            'created_by' => $admin->id,
        ]);
        BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $user->resident_id,
            'user_id' => $user->id,
            'resident_name' => 'Warga Uji',
        ]);
        CashTransaction::create([
            'type' => 'expense',
            'category' => 'Operasional',
            'description' => 'Listrik pos ronda',
            'amount' => 40000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Tagihan saya')
            ->assertSee('Iuran Desember')
            ->assertDontSee('Pengeluaran bulan ini per kategori')
            ->assertSee('Operasional')
            ->assertSee('Tren kas 6 bulan terakhir');
    }
}
