@extends('admin.layout.main')
@section('title', 'Ubah data warga')
@section('content')
    <div class="topline"><div><h1>Ubah data warga</h1><p class="muted">Perbarui informasi {{ $resident->name }}.</p></div></div>
    <section class="panel" style="padding:22px">@include('admin.warga._form')</section>
@endsection
