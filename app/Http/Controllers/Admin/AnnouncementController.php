<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.pengumuman.index', [
            'announcements' => Announcement::query()->with('creator')
                ->orderByDesc('is_pinned')->orderByDesc('created_at')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.pengumuman.form', ['announcement' => new Announcement(['type' => 'info'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil dipublikasikan dan tampil di dashboard warga.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.pengumuman.form', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Announcement::TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'event_date' => ['required_if:type,agenda', 'nullable', 'date_format:Y-m-d'],
        ]);
        $data['is_pinned'] = $request->boolean('is_pinned');

        return $data;
    }
}
