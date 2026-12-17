<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\PaymentSpreadsheetExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPaymentExportController extends Controller
{
    public function __invoke(PaymentSpreadsheetExport $export): StreamedResponse
    {
        return $export->download();
    }
}
