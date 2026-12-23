<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Support\SpreadsheetXml;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCashTransactionExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $start = Carbon::now()->startOfMonth()->toDateString();
        $end = Carbon::now()->endOfMonth()->toDateString();
        $query = CashTransaction::query()->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '<?xml version="1.0" encoding="UTF-8"?>');
            fwrite($output, '<?mso-application progid="Excel.Sheet"?>');
            fwrite($output, '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Transaksi"><Table><Row>');

            foreach (['Tanggal', 'Jenis', 'Kategori', 'Jumlah (Rp)'] as $heading) {
                fwrite($output, SpreadsheetXml::cell($heading));
            }
            fwrite($output, '</Row>');

            $query->chunk(500, function ($transactions) use ($output): void {
                foreach ($transactions as $transaction) {
                    fwrite($output, '<Row>');
                    fwrite($output, SpreadsheetXml::cell($transaction->transaction_date->format('Y-m-d')));
                    fwrite($output, SpreadsheetXml::cell($transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran'));
                    fwrite($output, SpreadsheetXml::cell($transaction->category));
                    fwrite($output, SpreadsheetXml::cell((string) $transaction->amount, 'Number'));
                    fwrite($output, '</Row>');
                }
            });

            fwrite($output, '</Table></Worksheet></Workbook>');
            fclose($output);
        }, 'transaksi-kas-rt-bulan-ini.xls', [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }
}
