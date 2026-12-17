<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · Kas RT</title>
    <style>
        *{box-sizing:border-box}
        body{min-height:100vh;margin:0;background:#f3f7fb;color:#1c2b3a;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .login-page{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 12% 8%,#dceef8 0,transparent 35%),radial-gradient(ellipse at 88% 92%,#e0f3eb 0,transparent 34%),#f5f8fb}
        .login-card{width:min(480px,100%);padding:36px;background:#fff;border:1px solid #e4ebf1;border-radius:22px;box-shadow:0 24px 70px #17375117;animation:login-card-in .35s ease-out}
        .brand{margin-bottom:7px;color:#18384e;font-size:26px;font-weight:850;letter-spacing:-.8px}
        .brand span{color:#168b79}
        .muted{margin:0 0 22px;color:#718293;font-size:14px;line-height:1.55}
        .field{display:flex;flex-direction:column;gap:8px;margin:15px 0}
        label{color:#34495b;font-size:13px;font-weight:700}
        input{width:100%;min-height:44px;padding:10px 12px;border:1px solid #dbe4eb;border-radius:10px;background:#fff;color:#203447;font-family:inherit;font-size:14px;transition:border-color .15s ease,box-shadow .15s ease}
        input:focus{outline:none;border-color:#4d9b9a;box-shadow:0 0 0 3px #168b791c}
        input[type=file]{padding:9px;background:#f8fafc;font-size:12px}
        .button{width:100%;min-height:46px;margin-top:12px;padding:12px;border:0;border-radius:11px;background:#167b6e;color:#fff;font-family:inherit;font-size:14px;font-weight:750;cursor:pointer;transition:background .16s ease,transform .16s ease,box-shadow .16s ease}
        .button:hover{transform:translateY(-1px);background:#11695e;box-shadow:0 7px 16px #167b6e29}
        .button:focus-visible,a:focus-visible{outline:3px solid #61bba8;outline-offset:3px}
        .error{color:#a73d43;font-size:12px;line-height:1.45}
        .alert{margin-bottom:16px;padding:12px 14px;border:1px solid #f3d9d7;border-radius:11px;background:#fff4f3;color:#a73d43;font-size:13px;line-height:1.5}
        .photo-preview{width:92px;height:92px;border:3px solid #fff;border-radius:18px;object-fit:cover;background:#edf3f7;box-shadow:0 0 0 1px #dfe8ee}
        .photo-note{margin:0;color:#718293;font-size:12px;line-height:1.5}
        @keyframes login-card-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
        @media(max-width:480px){.login-page{padding:14px}.login-card{padding:26px 20px;border-radius:18px}}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
<div class="login-page"><section class="login-card">
    <div class="brand">Kas<span>RT</span></div>
    <p class="muted">Daftar akun warga. Akun dan data warga akan aktif setelah disetujui admin.</p>
    @if ($errors->any())<div class="alert">Periksa kembali nama, email, dan kata sandi Anda.</div>@endif
    <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>@error('email')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="nik">NIK (opsional)</label><input id="nik" name="nik" value="{{ old('nik') }}" maxlength="32" inputmode="numeric" autocomplete="off">@error('nik')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="address">Alamat</label><input id="address" name="address" value="{{ old('address') }}" maxlength="255" autocomplete="street-address" required>@error('address')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="phone">Nomor telepon (opsional)</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="32" autocomplete="tel">@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="profile_photo">Foto profil (opsional)</label><img class="photo-preview" id="registration-photo-preview" alt="Pratinjau foto profil" hidden><input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><p class="photo-note">Format JPG, PNG, atau WEBP. Ukuran dibatasi konfigurasi server.</p>@error('profile_photo')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password">Kata sandi (minimal 8 karakter)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>@error('password')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
        <button class="button" type="submit">Buat akun</button>
    </form>
    <p class="muted" style="text-align:center;margin:20px 0 0">Sudah punya akun? <a href="{{ route('login') }}" style="color:#167b6e;font-weight:700">Masuk</a></p>
</section></div>
<script>
    const registrationPhotoInput = document.getElementById('profile_photo');
    const registrationPhotoPreview = document.getElementById('registration-photo-preview');

    registrationPhotoInput?.addEventListener('change', () => {
        const file = registrationPhotoInput.files?.[0];
        if (!file) {
            return;
        }

        registrationPhotoPreview.src = URL.createObjectURL(file);
        registrationPhotoPreview.hidden = false;
    });
</script>
</body>
</html>
