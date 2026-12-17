@extends('admin.layout.main')

@section('title', 'Edit profil')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pengaturan akun</div>
            <h1>Edit profil</h1>
            <p class="muted">Perbarui informasi dan foto profil akun Anda.</p>
        </div>
    </div>
    <div class="grid" style="grid-template-columns:minmax(0,590px);align-items:start">
        <section class="panel profile-panel">
            <div class="panel-head"><h2>Profil Saya</h2><span class="badge badge-active">Administrator</span></div>
            <form class="profile-form" method="POST" action="{{ route('akun.update') }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="profile-layout">
                    <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required></div>
                    <div class="field"><label for="address">Alamat</label><input id="address" name="address" value="{{ old('address', $user->address ?: $user->resident?->address) }}" maxlength="255" @if ($user->resident_id) required @endif></div>
                    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required></div>
                    @if ($user->resident)
                        <div class="field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->resident?->phone) }}" maxlength="32" autocomplete="tel"></div>
                    @endif
                    <div class="profile-photo-side">
                        <strong>Gambar</strong>
                        @if ($user->profile_photo_path)
                            <img class="profile-photo-preview" id="profile-photo-preview" data-profile-photo src="{{ asset('storage/'.ltrim($user->profile_photo_path, '/')) }}" alt="Foto profil {{ $user->name }}">
                            <span class="profile-photo-preview profile-photo-placeholder" id="profile-photo-placeholder" data-profile-fallback aria-hidden="true" hidden>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        @else
                            <span class="profile-photo-preview profile-photo-placeholder" id="profile-photo-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <img class="profile-photo-preview" id="profile-photo-preview" src="" alt="Pratinjau foto profil" hidden>
                        @endif
                        <p class="muted">Format JPG, PNG, atau WEBP.</p>
                        <input class="profile-photo-input" id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <div class="profile-form-actions"><button class="button" type="submit">Klik untuk Ubah Profil</button></div>
            </form>
        </section>
    </div>
    <script>
        const photoInput = document.getElementById('profile_photo');
        const photoPreview = document.getElementById('profile-photo-preview');
        const photoPlaceholder = document.getElementById('profile-photo-placeholder');

        photoInput?.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) {
                return;
            }

            photoPreview.src = URL.createObjectURL(file);
            photoPreview.hidden = false;
            photoPlaceholder?.setAttribute('hidden', '');
        });
    </script>
@endsection
