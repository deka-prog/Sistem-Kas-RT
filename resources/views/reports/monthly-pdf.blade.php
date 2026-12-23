<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body{font-family:DejaVu Sans,sans-serif;color:#17211b;font-size:11px}
        .header{border-bottom:2px solid #1f7747;padding-bottom:12px;margin-bottom:18px}
        h1{font-size:20px;margin:0 0 5px;color:#123d2b}
        h2{font-size:13px;margin:20px 0 8px;color:#123d2b}
        .muted{color:#647168}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #d8e1da;padding:7px 9px;text-align:left}
        th{background:#f4f7f4}
        .right{text-align:right}
        .positive{color:#147341}.negative{color:#b43e36}
        .total td{font-weight:bold;background:#f4f7f4}
        .footer{margin-top:24px;border-top:1px solid #d8e1da;padding-top:10px}
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Kas RT</h1>
        <div class="muted">Periode: {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }}</div>
    </div>

    <table>
        <tr><th style="width:50%">Saldo awal</th><td class="right">Rp {{ number_format($opening, 0, ',', '.') }}</td></tr>
        <tr><th>Total pemasukan</th><td class="right positive">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td></tr>
        <tr><th>Total pengeluaran</th><td class="right negative">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td></tr>
        <tr class="total"><td>Saldo akhir</td><td class="right">Rp {{ number_format($closing, 0, ',', '.') }}</td></tr>
    </table>

    <h2>Pemasukan per kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($income as $category => $amount)
                <tr><td>{{ $category }}</td><td class="right">Rp {{ number_format($amount, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">Tidak ada pemasukan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Pengeluaran per kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="right">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($expense as $category => $amount)
                <tr><td>{{ $category }}</td><td class="right">Rp {{ number_format($amount, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">Tidak ada pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rincian transaksi</h2>
    <table>
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th class="right">Nominal</th></tr></thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td>
                    <td>{{ $transaction->category }}</td>
                    <td>{{ $transaction->description }}</td>
                    <td class="right {{ $transaction->type === 'income' ? 'positive' : 'negative' }}">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer muted">Dicetak pada {{ now()->format('d/m/Y H:i') }}. Laporan ini dihitung dari catatan kas RT dan tidak memuat transaksi yang telah dihapus.</div>
</body>
</html>
