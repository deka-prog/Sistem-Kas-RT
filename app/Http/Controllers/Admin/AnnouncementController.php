<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $validated = $this->validated($request);
        $photo = $request->file('photo');
        if ($photo) {
            $validated['photo_path'] = $photo->store('announcement-photos', 'public');
        }

        Announcement::create($validated + ['created_by' => $request->user()->id]);

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil dipublikasikan dan tampil di dashboard warga.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.pengumuman.form', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $this->validated($request);
        $photo = $request->file('photo');

        if ($photo) {
            if ($announcement->photo_path) {
                Storage::disk('public')->delete($announcement->photo_path);
            }
            $validated['photo_path'] = $photo->store('announcement-photos', 'public');
        } elseif ($request->boolean('remove_photo') && $announcement->photo_path) {
            Storage::disk('public')->delete($announcement->photo_path);
            $validated['photo_path'] = null;
        }

        $announcement->update($validated);

        return redirect()->route('pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        if ($announcement->photo_path) {
            Storage::disk('public')->delete($announcement->photo_path);
        }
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
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        unset($data['photo'], $data['remove_photo']);
        $data['is_pinned'] = $request->boolean('is_pinned');

        return $data;
    }
}
