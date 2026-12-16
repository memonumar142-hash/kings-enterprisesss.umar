<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Quotation;
use App\Services\PdfService;
use App\Support\Site;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicDocumentController extends Controller
{
    public function quotation(string $token): View
    {
        $quotation = Quotation::where('public_token', $token)->firstOrFail();
        $quotation->load('items');

        return view('documents.quotation', compact('quotation'));
    }

    public function quotationPdf(string $token, PdfService $pdf): Response
    {
        $quotation = Quotation::where('public_token', $token)->firstOrFail();
        $quotation->load('items');

        return $pdf->render('pdf.quotation', ['quotation' => $quotation, 'site' => new Site()], 'quotation-'.$quotation->reference.'.pdf');
    }

    public function invoice(string $token): View
    {
        $invoice = Invoice::where('public_token', $token)->firstOrFail();
        $invoice->load(['items', 'order']);

        return view('documents.invoice', compact('invoice'));
    }

    public function invoicePdf(string $token, PdfService $pdf): Response
    {
        $invoice = Invoice::where('public_token', $token)->firstOrFail();
        $invoice->load(['items', 'order']);

        return $pdf->render('pdf.invoice', ['invoice' => $invoice, 'site' => new Site()], 'invoice-'.$invoice->number.'.pdf');
    }
}
