<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Resident;
use App\Models\BillPayment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        return view('admin.persetujuan.index', [
            'registrations' => User::query()
                ->with('registrationRequest')
                ->where('role', 'warga')
                ->where('account_status', 'pending')
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhereHas('registrationRequest', fn ($registrationQuery) => $registrationQuery
                            ->where('nik', 'like', '%'.$search.'%')
                            ->orWhere('address', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%'));
                }))
                ->orderBy('created_at')
                ->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->role === 'warga' && $user->account_status === 'pending', 404);

        $registration = $user->registrationRequest;
        abort_if($registration === null, 409, 'Data pendaftaran warga tidak ditemukan.');

        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($user->role === 'warga' && $user->account_status === 'pending', 404);
            $registration = $user->registrationRequest()->lockForUpdate()->firstOrFail();
            $resident = $registration->nik
                ? Resident::query()->where('nik', $registration->nik)->lockForUpdate()->first()
                : null;

            if ($resident && $resident->user()->exists()) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK tersebut sudah terhubung ke akun lain. Periksa data pendaftaran.',
                ]);
            }

            if ($resident) {
                $resident->update([
                    'name' => $user->name,
                    'address' => $registration->address,
                    'phone' => $registration->phone,
                    'status' => 'active',
                ]);
            } else {
                $resident = Resident::create([
                    'name' => $user->name,
                    'nik' => $registration->nik,
                    'address' => $registration->address,
                    'phone' => $registration->phone,
                    'status' => 'active',
                ]);
            }

            $user->forceFill([
                'resident_id' => $resident->id,
                'account_status' => 'active',
                'address' => $registration->address,
            ])->save();

            BillPayment::query()
                ->where('resident_id', $resident->id)
                ->whereNull('user_id')
                ->update(['user_id' => $user->id]);

            $registration->update([
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('persetujuan.index')->with('success', 'Akun disetujui dan data warga berhasil ditautkan.');
    }
}
