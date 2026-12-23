<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\BillPayment;
use App\Models\CashTransaction;
use App\Models\Resident;
use App\Models\ResidentBill;
use App\Models\ResidentFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function residentUser(string $name = 'Warga Uji'): User
    {
        $resident = Resident::create(['name' => $name, 'address' => 'Jl. Melati', 'status' => 'active']);

        return User::factory()->create(['resident_id' => $resident->id]);
    }

    private function transaction(User $admin, string $type, int $amount, string $category = 'Kebersihan', string $description = 'Catatan uji'): CashTransaction
    {
        return CashTransaction::create([
            'type' => $type,
            'category' => $category,
            'description' => $description,
            'amount' => $amount,
            'transaction_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);
    }

    private function pendingPayment(User $admin, User $user, string $description, string $dueDate, int $amount = 50000): BillPayment
    {
        $bill = ResidentBill::create([
            'category' => 'Iuran bulanan',
            'description' => $description,
            'amount' => $amount,
            'due_date' => $dueDate,
            'created_by' => $admin->id,
        ]);

        return BillPayment::create([
            'resident_bill_id' => $bill->id,
            'resident_id' => $user->resident_id,
            'user_id' => $user->id,
            'resident_name' => $user->resident->name ?? 'Warga Uji',
        ]);
    }

    public function test_expense_can_be_edited_and_audit_column_is_filled(): void
    {
        $admin = $this->admin();
        $expense = $this->transaction($admin, 'expense', 10000, 'Kebersihan', 'Sapu');

        $this->actingAs($admin)->get(route('pengeluaran.edit', $expense))->assertOk()->assertSee('Ubah Pengeluaran');
        $this->actingAs($admin)->put(route('pengeluaran.update', $expense), [
            'category' => 'Perbaikan',
            'description' => 'Sapu dan pel',
            'amount' => '12.500',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('pengeluaran.index'));

        $this->assertDatabaseHas('cash_transactions', [
            'id' => $expense->id,
            'category' => 'Perbaikan',
            'description' => 'Sapu dan pel',
            'amount' => 12500,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_expense_delete_is_soft_and_balance_is_recalculated(): void
    {
        $admin = $this->admin();
        $this->transaction($admin, 'income', 200000, 'Iuran bulanan', 'Pemasukan');
        $expense = $this->transaction($admin, 'expense', 35000);

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Rp 165.000');
        $this->actingAs($admin)->delete(route('pengeluaran.destroy', $expense))->assertRedirect(route('pengeluaran.index'));

        $this->assertSoftDeleted('cash_transactions', ['id' => $expense->id]);
        $this->assertDatabaseHas('cash_transactions', ['id' => $expense->id, 'deleted_by' => $admin->id]);
        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('Rp 200.000')
            ->assertDontSee('Rp 165.000');
        $this->actingAs($admin)->get(route('pengeluaran.edit', $expense))->assertNotFound();
    }

    public function test_manual_income_crud_and_bill_income_is_protected(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();

        $this->actingAs($admin)->post(route('pemasukan.store'), [
            'category' => 'Sumbangan/Donasi',
            'description' => 'Donasi Pak Andi',
            'amount' => '100.000',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('pemasukan.index'));
        $income = CashTransaction::query()->where('description', 'Donasi Pak Andi')->firstOrFail();
        $this->assertSame('income', $income->type);
        $this->assertSame(100000, $income->amount);

        $this->actingAs($admin)->get(route('pemasukan.index'))->assertOk()->assertSee('Donasi Pak Andi');
        $this->actingAs($admin)->put(route('pemasukan.update', $income), [
            'category' => 'Sumbangan/Donasi',
            'description' => 'Donasi Pak Andi (revisi)',
            'amount' => '150000',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('pemasukan.index'));
        $this->assertDatabaseHas('cash_transactions', ['id' => $income->id, 'amount' => 150000]);

        $payment = $this->pendingPayment($admin, $user, 'Iuran Desember', now()->addDays(2)->toDateString());
        $billIncome = $this->transaction($admin, 'income', 50000, 'Iuran bulanan', 'Iuran Desember - Warga Uji');
        $payment->update(['cash_transaction_id' => $billIncome->id, 'status' => 'paid']);

        $this->actingAs($admin)->get(route('pemasukan.index'))->assertOk()->assertDontSee('Iuran Desember - Warga Uji');
        $this->actingAs($admin)->get(route('pemasukan.edit', $billIncome))->assertNotFound();
        $this->actingAs($admin)->delete(route('pemasukan.destroy', $billIncome))->assertNotFound();
        $this->assertDatabaseHas('cash_transactions', ['id' => $billIncome->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('pemasukan.destroy', $income))->assertRedirect(route('pemasukan.index'));
        $this->assertSoftDeleted('cash_transactions', ['id' => $income->id]);
    }

    public function test_budget_dashboard_is_removed(): void
    {
        $this->assertFalse(Route::has('anggaran.index'));
        $this->assertFalse(Route::has('anggaran.update'));
    }

    public function test_expense_excel_export_contains_rows(): void
    {
        $admin = $this->admin();
        $this->transaction($admin, 'expense', 77000, 'Keamanan', 'Gaji satpam bulan ini');

        $response = $this->actingAs($admin)->get(route('pengeluaran.export'));
        $response->assertOk();
        $this->assertStringContainsString('Gaji satpam bulan ini', $response->streamedContent());
    }

    public function test_monthly_pdf_can_be_downloaded_by_admin_and_resident(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();
        $this->transaction($admin, 'income', 100000, 'Iuran bulanan', 'Pemasukan');
        $this->transaction($admin, 'expense', 25000);

        $this->actingAs($admin)->get(route('laporan.bulanan', ['month' => now()->format('Y-m')]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('laporan.bulanan'))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('laporan.bulanan', ['month' => 'abc']))->assertSessionHasErrors('month');
    }

    public function test_arrears_summary_lists_residents_with_pending_bills(): void
    {
        $admin = $this->admin();
        $debtor = $this->residentUser('Budi Penunggak');
        $this->pendingPayment($admin, $debtor, 'Iuran Oktober', now()->subDays(5)->toDateString(), 75000);

        $this->actingAs($admin)->get(route('tunggakan.index'))->assertOk()
            ->assertSee('Budi Penunggak')
            ->assertSee('Rp 75.000')
            ->assertSee('Terlambat');
        $this->actingAs($debtor)->get(route('tunggakan.index'))->assertForbidden();
    }

    public function test_announcements_flow_from_admin_to_resident_and_dashboard(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();

        $this->actingAs($admin)->get(route('pengumuman.create'))->assertOk()
            ->assertSee('Tanggal acara')
            ->assertSee('name="event_date" type="date"', false)
            ->assertSee('name="photo" type="file"', false)
            ->assertSee('Tanggal wajib untuk jenis Agenda.')
            ->assertSee("eventDate.required = isAgenda", false);

        $eventDate = now()->addDays(3)->toDateString();
        $eventDateLabel = now()->addDays(3)->format('d/m/Y');
        $this->post(route('pengumuman.store'), [
            'type' => 'agenda',
            'title' => 'Agenda tanpa tanggal',
            'body' => 'Tanggal belum ditentukan.',
        ])->assertSessionHasErrors('event_date');

        $this->actingAs($admin)->post(route('pengumuman.store'), [
            'type' => 'agenda',
            'title' => 'Kerja bakti Minggu pagi',
            'body' => 'Bawa cangkul dan sapu.',
            'event_date' => $eventDate,
            'is_pinned' => '1',
        ])->assertRedirect(route('pengumuman.index'));
        $this->assertDatabaseHas('announcements', ['title' => 'Kerja bakti Minggu pagi', 'is_pinned' => 1]);

        $this->actingAs($admin)->get(route('pengumuman.index'))->assertOk()->assertSee('Kerja bakti Minggu pagi');
        $announcement = Announcement::query()->where('title', 'Kerja bakti Minggu pagi')->firstOrFail();
        $this->assertSame($eventDate, $announcement->event_date->format('Y-m-d'));
        $this->get(route('pengumuman.edit', $announcement))->assertOk()
            ->assertSee('value="'.$eventDate.'"', false);
        $this->actingAs($user)->get(route('info-rt.index'))->assertOk()
            ->assertSee('Kerja bakti Minggu pagi')
            ->assertSee($eventDateLabel)
            ->assertSee('Agenda mendatang');
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Kerja bakti Minggu pagi')
            ->assertSee('Tanggal acara: '.$eventDateLabel);
        $this->get('/')->assertDontSee('Agenda mendatang');
        $this->post(route('logout'))->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Pengumuman terbaru', 'Ringkasan kas'])
            ->assertSee('Pengumuman terbaru')
            ->assertSee('Kerja bakti Minggu pagi')
            ->assertSee('Tanggal acara: '.$eventDateLabel);
        $this->actingAs($user)->post(route('pengumuman.store'), [
            'type' => 'info', 'title' => 'x', 'body' => 'y',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('pengumuman.update', $announcement), [
            'type' => 'info',
            'title' => 'Kerja bakti dibatalkan',
            'body' => 'Hujan deras.',
            'event_date' => '',
        ])->assertRedirect(route('pengumuman.index'));
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'title' => 'Kerja bakti dibatalkan', 'event_date' => null]);

        $this->actingAs($admin)->delete(route('pengumuman.destroy', $announcement))->assertRedirect(route('pengumuman.index'));
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_announcement_photo_can_be_uploaded_replaced_and_viewed(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $user = $this->residentUser();

        $this->actingAs($admin)->post(route('pengumuman.store'), [
            'type' => 'info',
            'title' => 'Pengumuman dengan foto',
            'body' => 'Isi pengumuman.',
            'photo' => UploadedFile::fake()->image('pengumuman-awal.jpg', 600, 400),
        ])->assertRedirect(route('pengumuman.index'));

        $announcement = Announcement::query()->where('title', 'Pengumuman dengan foto')->firstOrFail();
        $this->assertNotNull($announcement->photo_path);
        Storage::disk('public')->assertExists($announcement->photo_path);
        $oldPhoto = $announcement->photo_path;

        $this->post(route('logout'))->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk()->assertSee(asset('storage/'.ltrim($oldPhoto, '/')), false);

        $this->actingAs($user)->get(route('info-rt.index'))->assertOk()
            ->assertSee(asset('storage/'.ltrim($oldPhoto, '/')), false);

        $this->actingAs($admin)->put(route('pengumuman.update', $announcement), [
            'type' => 'info',
            'title' => 'Pengumuman dengan foto baru',
            'body' => 'Isi diperbarui.',
            'event_date' => '',
            'photo' => UploadedFile::fake()->image('pengumuman-baru.png', 600, 400),
        ])->assertRedirect(route('pengumuman.index'));

        $announcement->refresh();
        $this->assertNotSame($oldPhoto, $announcement->photo_path);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($announcement->photo_path);

        $this->post(route('logout'))->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk()->assertSee(asset('storage/'.ltrim($announcement->photo_path, '/')), false);
        $this->actingAs($user)->get(route('info-rt.index'))->assertOk()
            ->assertSee(asset('storage/'.ltrim($announcement->photo_path, '/')), false);
    }

    public function test_regular_announcement_can_include_an_upcoming_event_date_for_residents(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();
        $eventDate = now()->addDays(4)->toDateString();
        $eventDateLabel = now()->addDays(4)->format('d/m/Y');

        $this->actingAs($admin)->post(route('pengumuman.store'), [
            'type' => 'info',
            'title' => 'Rapat warga',
            'body' => 'Rapat di balai warga.',
            'event_date' => $eventDate,
        ])->assertRedirect(route('pengumuman.index'));

        $announcement = Announcement::query()->where('title', 'Rapat warga')->firstOrFail();
        $this->assertSame($eventDate, $announcement->event_date->format('Y-m-d'));

        $this->actingAs($user)->get(route('info-rt.index'))
            ->assertOk()
            ->assertSee('Agenda mendatang')
            ->assertSee('Rapat warga')
            ->assertSee($eventDateLabel)
            ->assertSee('Acara: '.$eventDateLabel);
    }

    public function test_yearly_recap_shows_month_status(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();
        $this->pendingPayment($admin, $user, 'Iuran tahun ini', now()->startOfYear()->addMonths(5)->toDateString());

        $this->actingAs($user)->get(route('pembayaran.tahunan'))->assertOk()
            ->assertSee('Rekap Iuran '.now()->year)
            ->assertSee('Belum lunas');
        $this->actingAs($user)->get(route('pembayaran.tahunan', ['year' => 1990]))->assertSessionHasErrors('year');
        $this->actingAs($admin)->get(route('pembayaran.tahunan'))->assertForbidden();
    }

    public function test_dashboard_shows_due_date_reminder_for_pending_bill(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();
        $this->pendingPayment($admin, $user, 'Iuran Mendesak', now()->addDay()->toDateString());

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Iuran Mendesak')
            ->assertSee('hari lagi');
    }

    public function test_dashboard_hides_overdue_reminders_but_keeps_bills_available_for_payment(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();
        $this->pendingPayment($admin, $user, 'Iuran Terlambat', now()->subDays(5)->toDateString());

        $this->actingAs($user)->get('/')->assertOk()
            ->assertDontSee('terlambat 5 hari')
            ->assertSee('Iuran Terlambat')
            ->assertSee('Belum dibayar');

        $this->get(route('pembayaran.index'))->assertOk()
            ->assertSee('Iuran Terlambat');
    }

    public function test_feedback_flow_between_resident_and_admin(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();

        $this->actingAs($user)->get(route('saran.index'))->assertOk()->assertSee('Kontak Pengurus');
        $this->actingAs($user)->post(route('saran.store'), ['subject' => '', 'message' => ''])
            ->assertSessionHasErrors(['subject', 'message']);
        $this->actingAs($user)->post(route('saran.store'), [
            'subject' => 'Lampu gang mati',
            'message' => 'Mohon diperbaiki segera.',
        ])->assertRedirect(route('saran.index'));

        $feedback = ResidentFeedback::query()->firstOrFail();
        $this->assertSame('open', $feedback->status);

        $this->actingAs($admin)->get(route('masukan.index'))->assertOk()->assertSee('Lampu gang mati');
        $this->actingAs($admin)->post(route('masukan.reply', $feedback), [
            'admin_reply' => 'Sudah kami jadwalkan perbaikannya.',
            'status' => 'answered',
        ])->assertRedirect(route('masukan.index'));

        $this->assertDatabaseHas('resident_feedback', ['id' => $feedback->id, 'status' => 'answered', 'replied_by' => $admin->id]);
        $this->actingAs($user)->get(route('saran.index'))->assertOk()->assertSee('Sudah kami jadwalkan perbaikannya.');
        $this->actingAs($user)->post(route('masukan.reply', $feedback), [
            'admin_reply' => 'Curang', 'status' => 'closed',
        ])->assertForbidden();
    }

    public function test_new_admin_menus_are_visible_to_admin_and_new_resident_menus_to_resident(): void
    {
        $admin = $this->admin();
        $user = $this->residentUser();

        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('>Transaksi</a>', false)
            ->assertDontSee('>Pengeluaran</a>', false)
            ->assertDontSee('>Pemasukan Manual</a>', false)
            ->assertDontSee('>Anggaran Pengeluaran</a>', false)
            ->assertSee('>Rekap Tunggakan</a>', false)
            ->assertSee('>Pengumuman</a>', false);
        $this->actingAs($admin)->get(route('iuran.index'))->assertOk()
            ->assertSee('>Transaksi</a>', false)
            ->assertSee('>Data Warga</div>', false)
            ->assertSee('>Pengeluaran Kas</a>', false)
            ->assertSee('>Rekap Tunggakan</a>', false)
            ->assertDontSee('>Pengeluaran</a>', false)
            ->assertDontSee('>Pemasukan Manual</a>', false)
            ->assertDontSee('>Anggaran Pengeluaran</a>', false);
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSeeInOrder(['>Arus Kas</a>', '>Iuran &amp; Pembayaran</a>'], false)
            ->assertSee('>Pengumuman RT</a>', false)
            ->assertSee('>Rekap Iuran Tahunan</a>', false)
            ->assertDontSee('>Pengeluaran RT</a>', false)
            ->assertSee('Kontak &amp; Saran', false);
    }
}
