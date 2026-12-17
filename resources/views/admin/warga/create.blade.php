@extends('admin.layout.main')
@section('title', 'Tambah warga')
@section('content')
    <div class="topline"><div><h1>Tambah warga</h1><p class="muted">Masukkan informasi warga RT.</p></div></div>
    <section class="panel" style="padding:22px">@include('admin.warga._form')</section>
@endsection
