<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::where('user_id', auth()->id())->latest()->paginate(10);

        return view('account.invoices.index', compact('invoices'));
    }

    public function show(Invoice $invoice): View
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        $invoice->load(['items', 'order']);

        return view('account.invoices.show', compact('invoice'));
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        $invoice->load(['items', 'order']);

        return $pdf->render('pdf.invoice', ['invoice' => $invoice, 'site' => new \App\Support\Site()], 'invoice-'.$invoice->number.'.pdf');
    }
}
