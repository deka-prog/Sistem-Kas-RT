<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'nik' => [
                'nullable',
                'string',
                'max:32',
                Rule::unique('resident_registration_requests', 'nik'),
            ],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $profilePhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $profilePhotoPath = $request->file('profile_photo')->store('profile-photos', 'public');
            if ($profilePhotoPath === false) {
                throw new RuntimeException('Foto profil gagal disimpan. Silakan coba kembali.');
            }
        }

        try {
            DB::transaction(function () use ($validated, $profilePhotoPath): void {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'address' => $validated['address'],
                    'password' => $validated['password'],
                    'profile_photo_path' => $profilePhotoPath,
                    'role' => 'warga',
                    'account_status' => 'pending',
                ]);

                $user->registrationRequest()->create([
                    'nik' => $validated['nik'] ?? null,
                    'address' => $validated['address'],
                    'phone' => $validated['phone'] ?? null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($profilePhotoPath !== null) {
                Storage::disk('public')->delete($profilePhotoPath);
            }

            throw $exception;
        }

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil dikirim. Anda dapat masuk setelah disetujui admin.');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($credentials['email']);
        $user = User::query()->where('email', $identifier)->first();

        if ($user === null) {
            $usersWithName = User::query()
                ->where('name', $identifier)
                ->limit(2)
                ->get();

            if ($usersWithName->count() > 1) {
                return back()
                    ->withErrors(['email' => 'Nama lengkap digunakan oleh beberapa akun. Silakan masuk menggunakan email.'])
                    ->onlyInput('email');
            }

            $user = $usersWithName->first();
        }

        if ($user === null || ! Auth::attempt([
            'email' => $user->email,
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        if (Auth::user()->account_status !== 'active') {
            $message = Auth::user()->account_status === 'pending'
                ? 'Akun Anda masih menunggu persetujuan admin.'
                : 'Akun Anda belum dapat digunakan.';

            Auth::logout();

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        $request->session()->regenerate();

        if (! Auth::user()->isAdmin()) {
            $request->session()->forget('url.intended');

            return redirect()->route('dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard');
    }
}
