<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #243b34; }
        .invoice { max-width: 700px; margin: 0 auto; }
        h1 { margin-bottom: 4px; }
        .muted { color: #718078; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { border-bottom: 1px solid #dfe7e3; padding: 10px; text-align: left; }
        .amount { text-align: right; }
    </style>
</head>
<body>
    <div class="invoice">
        <h1>Invoice Pembayaran</h1>
        <p class="muted">Kas RT</p>

        <table>
            <tbody>
                <tr>
                    <th>Nama</th>
                    <td>{{ $payment->resident_name ?: ($payment->resident?->name ?? '-') }}</td>
                </tr>
                <tr>
                    <th>Iuran</th>
                    <td>{{ $payment->bill?->description ?: '-' }}</td>
                </tr>
                <tr>
                    <th>Jumlah</th>
                    <td class="amount">Rp {{ number_format((int) ($payment->cashTransaction?->amount ?? $payment->bill?->amount ?? 0), 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>Lunas</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
