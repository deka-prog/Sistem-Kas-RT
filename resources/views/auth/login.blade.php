<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Kas RT</title>
    <style>
        *{box-sizing:border-box}
        body{min-height:100vh;margin:0;background:#f3f7fb;color:#1c2b3a;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .login-page{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at 12% 8%,#dceef8 0,transparent 35%),radial-gradient(ellipse at 88% 92%,#e0f3eb 0,transparent 34%),#f5f8fb}
        .login-card{width:min(440px,100%);padding:38px;background:#fff;border:1px solid #e4ebf1;border-radius:22px;box-shadow:0 24px 70px #17375117;animation:login-card-in .35s ease-out}
        .brand{margin-bottom:7px;color:#18384e;font-size:26px;font-weight:850;letter-spacing:-.8px}
        .brand span{color:#168b79}
        .muted{margin:0 0 25px;color:#718293;font-size:14px;line-height:1.55}
        .field{display:flex;flex-direction:column;gap:8px;margin:17px 0}
        label{color:#34495b;font-size:13px;font-weight:700}
        input{width:100%;min-height:46px;padding:11px 13px;border:1px solid #dbe4eb;border-radius:11px;background:#fff;color:#203447;font-family:inherit;font-size:14px;transition:border-color .15s ease,box-shadow .15s ease}
        input:focus{outline:none;border-color:#4d9b9a;box-shadow:0 0 0 3px #168b791c}
        input[type=checkbox]{width:16px;min-height:16px;accent-color:#168b79}
        .remember{display:flex;align-items:center;gap:9px;color:#5e7081;font-size:13px}
        .remember input{width:auto;margin:0}
        .button{width:100%;min-height:46px;margin-top:15px;padding:12px;border:0;border-radius:11px;background:#167b6e;color:#fff;font-family:inherit;font-size:14px;font-weight:750;cursor:pointer;transition:background .16s ease,transform .16s ease,box-shadow .16s ease}
        .button:hover{transform:translateY(-1px);background:#11695e;box-shadow:0 7px 16px #167b6e29}
        .button:focus-visible,a:focus-visible{outline:3px solid #61bba8;outline-offset:3px}
        .alert{margin-bottom:16px;padding:12px 14px;border:1px solid #f3d9d7;border-radius:11px;background:#fff4f3;color:#a73d43;font-size:13px;line-height:1.5}
        @keyframes login-card-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
        @media(max-width:480px){.login-page{padding:14px}.login-card{padding:27px 22px;border-radius:18px}}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
<div class="login-page"><section class="login-card">
    <div class="brand">Kas<span>RT</span></div>
    <p class="muted">Masuk untuk melihat informasi kas RT.</p>
    @if (session('success'))<div class="alert" style="background:#e5f6eb;color:#155f37">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="field"><label for="email">Email atau Nama Lengkap</label><input id="email" name="email" type="text" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <label class="remember"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="button" type="submit">Masuk</button>
    </form>
    <p class="muted" style="text-align:center;margin:20px 0 0">Belum punya akun? <a href="{{ route('register') }}" style="color:#167b6e;font-weight:700">Daftar di sini</a></p>
</section></div>
</body>
</html>
