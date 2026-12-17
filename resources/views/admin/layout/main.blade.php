@include('admin.layout.header')
<body>
<div class="shell">
    @include('admin.layout.sidebar')
    <main>
        @include('admin.layout.navbar')
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error"><strong>Periksa kembali data yang dimasukkan.</strong><ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
@include('admin.layout.footer')
