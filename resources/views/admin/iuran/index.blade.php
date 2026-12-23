@extends('layouts.app')
@section('title', 'Daftar Iuran')
@section('content')
    <div class="topline">
        <div>
            <div class="master-eyebrow">Pengaturan tagihan</div>
            <h1>Daftar Iuran</h1>
            <p class="muted">Iuran bulanan dan sekali bayar otomatis dibuat sebagai tagihan warga aktif.</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('tagihan.index') }}">Pantau pembayaran</a>
        </div>
    </div>
    <section class="panel">
        <div class="panel-head"><h2>Daftar Iuran</h2></div>
        @if ($dues->isEmpty())
            <div class="empty">Belum ada data iuran.</div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>No</th><th>Nama Iuran</th><th style="text-align:right">Nominal</th><th>Aksi</th></tr></thead>
                <tbody>@foreach ($dues as $due)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $due->name }}<div class="muted" style="font-size:12px;margin-top:3px">{{ $types[$due->type] ?? $due->type }}</div></td>
                        <td style="text-align:right">Rp {{ number_format($due->amount, 0, ',', '.') }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary button-small" href="{{ route('iuran.edit', $due) }}">Ubah</a>
                                <form class="inline" method="POST" action="{{ route('iuran.destroy', $due) }}" onsubmit="return confirm('Hapus iuran ini?')">
                                    @csrf @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

@endsection
