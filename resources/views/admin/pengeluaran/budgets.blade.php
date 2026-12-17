@extends('admin.layout.main')
@section('title', 'Anggaran Pengeluaran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Administrasi</div>
            <h1>Anggaran Bulanan</h1>
            <p class="muted">Tetapkan batas pengeluaran per kategori setiap bulan. Kosongkan kolom jika kategori tidak dibatasi. Peringatan muncul saat pengeluaran melebihi batas.</p>
        </div>
        <a class="button button-secondary" href="{{ route('pengeluaran.index') }}">Kembali ke pengeluaran</a>
    </div>
    <section class="panel">
        <form method="POST" action="{{ route('anggaran.update') }}">
            @csrf
            @method('PUT')
            <div class="table-wrap"><table>
                <thead><tr><th>Kategori</th><th style="text-align:right">Terpakai bulan ini</th><th>Batas bulanan (Rp)</th></tr></thead>
                <tbody>@foreach ($categories as $category)
                    @php($limit = $limits[$category] ?? null)
                    @php($used = (int) ($spent[$category] ?? 0))
                    <tr>
                        <td style="font-weight:600">{{ $category }}</td>
                        <td style="text-align:right" class="{{ $limit !== null && $used > $limit ? 'negative' : '' }}">Rp {{ number_format($used, 0, ',', '.') }}</td>
                        <td><input name="limits[{{ $category }}]" type="text" inputmode="numeric" maxlength="15" value="{{ old('limits.'.$category, $limit) }}" placeholder="Tanpa batas" style="max-width:220px"></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="form-actions" style="padding:16px 22px">
                <button class="button" type="submit">Simpan anggaran</button>
                <a class="button button-secondary" href="{{ route('pengeluaran.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
