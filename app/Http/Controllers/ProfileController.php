<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'address' => [$user->resident_id ? 'required' : 'nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $newPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'public');
            if ($newPhotoPath === false) {
                throw new RuntimeException('Foto profil gagal disimpan. Silakan coba kembali.');
            }
        }

        $oldPhotoPath = $user->profile_photo_path;

        try {
            DB::transaction(function () use ($user, $validated, $newPhotoPath): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'address' => $validated['address'] ?? null,
                'profile_photo_path' => $newPhotoPath ?? $user->profile_photo_path,
            ]);

            if ($user->resident) {
                $user->resident->update([
                    'name' => $validated['name'],
                    'address' => $validated['address'],
                    'phone' => $validated['phone'] ?? null,
                ]);
            }
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('akun.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return redirect()->route('akun.edit')->with('success', 'Kata sandi berhasil diubah.');
    }
}
