@extends('admin.layout.main')

@section('title', 'Ganti kata sandi')

@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pengaturan akun</div>
            <h1>Ganti kata sandi</h1>
            <p class="muted">Gunakan kata sandi yang kuat dan jangan dibagikan kepada siapa pun.</p>
        </div>
    </div>
    <div class="grid" style="grid-template-columns:minmax(0,590px);align-items:start">
        <section class="panel" id="password" style="max-width:590px;padding:22px;scroll-margin-top:24px">
            <h2 style="font-size:17px;margin:0 0 18px">Ganti kata sandi</h2>
            <form method="POST" action="{{ route('akun.password.update') }}" style="max-width:560px">
                @csrf @method('PUT')
                <div class="field"><label for="current_password">Kata sandi saat ini</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
                <div class="field"><label for="password">Kata sandi baru (minimal 8 karakter)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                <div class="form-actions"><button class="button" type="submit">Ubah kata sandi</button></div>
            </form>
        </section>
    </div>
@endsection
