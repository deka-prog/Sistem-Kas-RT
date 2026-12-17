<?php

namespace App\Http\Controllers;

use App\Models\ResidentFeedback;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function residentIndex(Request $request): View
    {
        return view('warga.saran.index', [
            'items' => ResidentFeedback::query()->where('user_id', $request->user()->id)
                ->orderByDesc('created_at')->paginate(10),
            'admins' => User::query()->where('role', 'admin')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function residentStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        ResidentFeedback::create($validated + [
            'user_id' => $request->user()->id,
            'status' => 'open',
        ]);

        return redirect()->route('saran.index')->with('success', 'Pesan Anda terkirim ke pengurus RT. Balasan akan tampil di halaman ini.');
    }

    public function adminIndex(Request $request): View
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(ResidentFeedback::STATUSES))],
        ])['status'] ?? null;

        return view('admin.masukan.index', [
            'items' => ResidentFeedback::query()->with('user')
                ->when($status, fn ($query, string $value) => $query->where('status', $value))
                ->orderByRaw("case status when 'open' then 0 when 'answered' then 1 else 2 end")
                ->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'status' => $status,
            'openCount' => ResidentFeedback::query()->where('status', 'open')->count(),
        ]);
    }

    public function reply(Request $request, ResidentFeedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['answered', 'closed'])],
        ]);

        $feedback->update($validated + [
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
        ]);

        return redirect()->route('masukan.index')->with('success', 'Balasan terkirim ke warga.');
    }
}
