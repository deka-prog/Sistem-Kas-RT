<?php

namespace App\Support;

use App\Models\BillPaymentAttempt;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentSpreadsheetExport
{
    public function download(): StreamedResponse
    {
        $query = BillPaymentAttempt::query()
            ->where('status', 'settlement')
            ->with('payment.bill')
            ->orderBy('created_at')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '<?xml version="1.0" encoding="UTF-8"?>');
            fwrite($output, '<?mso-application progid="Excel.Sheet"?>');
            fwrite($output, '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Pembayaran"><Table><Row>');

            foreach (['Tanggal bayar', 'Nama warga', 'Kategori', 'Keterangan', 'Jumlah dibayar (Rp)', 'Status transaksi'] as $heading) {
                fwrite($output, SpreadsheetXml::cell($heading));
            }
            fwrite($output, '</Row>');

            $query->chunk(500, function ($attempts) use ($output): void {
                foreach ($attempts as $attempt) {
                    $payment = $attempt->payment;
                    fwrite($output, '<Row>');
                    fwrite($output, SpreadsheetXml::cell($attempt->created_at->format('Y-m-d H:i')));
                    fwrite($output, SpreadsheetXml::cell($payment->resident_name));
                    fwrite($output, SpreadsheetXml::cell($payment->bill->category));
                    fwrite($output, SpreadsheetXml::cell($payment->bill->description));
                    fwrite($output, SpreadsheetXml::cell((string) $attempt->amount, 'Number'));
                    fwrite($output, SpreadsheetXml::cell($payment->status === 'paid' ? 'Lunas' : 'Dibayar sebagian'));
                    fwrite($output, '</Row>');
                }
            });

            fwrite($output, '</Table></Worksheet></Workbook>');
            fclose($output);
        }, 'pembayaran-seluruh-warga-kas-rt.xls', [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }
}
