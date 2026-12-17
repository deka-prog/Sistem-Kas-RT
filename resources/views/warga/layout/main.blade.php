@include('warga.layout.header')
<body>
<div class="shell">
    @include('warga.layout.sidebar')
    <main>
        @include('warga.layout.navbar')
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error"><strong>Periksa kembali data yang dimasukkan.</strong><ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if (($unpaidPaymentCount ?? 0) > 0)
            <div class="alert alert-error" role="alert" aria-live="assertive">
                Ada {{ $unpaidPaymentCount }} transaksi yang belum lunas. Peringatan muncul segera setelah tagihan dibuat dan tetap tampil sampai pembayaran lunas.
                <a href="{{ route('pembayaran.index') }}" style="font-weight:700;text-decoration:underline">Bayar transaksi</a>.
            </div>
        @endif
        @yield('content')
    </main>
</div>
@include('warga.layout.footer')
