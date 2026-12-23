<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Due;
use App\Support\DueBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DueController extends Controller
{
    public function index(DueBillingService $billing): View
    {
        $billing->syncCurrentDues();

        return view('admin.iuran.index', [
            'dues' => Due::query()->orderBy('id')->get(),
            'types' => Due::TYPES,
        ]);
    }

    public function edit(Due $due): View
    {
        return view('admin.iuran.form', [
            'due' => $due,
            'types' => Due::TYPES,
        ]);
    }

    public function update(Request $request, Due $due, DueBillingService $billing): RedirectResponse
    {
        $data = $this->validated($request);
        $data['description'] = $data['name'];
        if ($due->isOneTimeCategory()) {
            $data['type'] = 'one_time';
        }

        DB::transaction(function () use ($data, $due, $billing): void {
            $due->update($data);
            $billing->syncDue($due);
        });

        return redirect()->route('iuran.index')->with('success', 'Iuran berhasil diperbarui.');
    }

    public function destroy(Due $due): RedirectResponse
    {
        $due->delete();

        return redirect()->route('iuran.index')->with('success', 'Iuran berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $request->merge([
            'amount' => preg_replace('/[^0-9]/', '', (string) $request->input('amount')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'type' => ['required', Rule::in(array_keys(Due::TYPES))],
        ]);
    }
}
