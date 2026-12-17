<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidentController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        return view('admin.warga.index', [
            'residents' => Resident::query()->with([
                'user',
                'latestBillPayment.bill',
                'latestBillPayment.latestAttempt',
                'latestBillPayment.attempts' => fn ($query) => $query->where('status', 'settlement'),
            ])
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('email', 'like', '%'.$search.'%'));
                }))
                ->orderBy('name')->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.warga.create', ['resident' => new Resident()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Resident::create($this->validated($request));

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil ditambahkan.');
    }

    public function edit(Resident $resident): View
    {
        return view('admin.warga.edit', compact('resident'));
    }

    public function update(Request $request, Resident $resident): RedirectResponse
    {
        $resident->update($this->validated($request, $resident));

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil diperbarui.');
    }

    public function destroy(Resident $resident): RedirectResponse
    {
        if ($resident->billPayments()->exists()) {
            return redirect()->route('warga.index')
                ->withErrors(['resident' => 'Warga memiliki riwayat tagihan. Ubah status menjadi nonaktif agar riwayat pembayaran tetap terjaga.']);
        }

        $resident->delete();

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil dihapus.');
    }

    private function validated(Request $request, ?Resident $resident = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32', Rule::unique('residents', 'nik')->ignore($resident)],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
