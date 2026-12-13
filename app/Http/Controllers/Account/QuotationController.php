<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(): View
    {
        $quotations = Quotation::where('user_id', auth()->id())->latest()->paginate(10);

        return view('account.quotations.index', compact('quotations'));
    }

    public function show(Quotation $quotation): View
    {
        abort_unless($quotation->user_id === auth()->id(), 404);

        $quotation->load('items');

        return view('account.quotations.show', compact('quotation'));
    }

    public function pdf(Quotation $quotation, PdfService $pdf): Response
    {
        abort_unless($quotation->user_id === auth()->id(), 404);

        $quotation->load('items');

        return $pdf->render('pdf.quotation', ['quotation' => $quotation, 'site' => new \App\Support\Site()], 'quotation-'.$quotation->reference.'.pdf');
    }
}
