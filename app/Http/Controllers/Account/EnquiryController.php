<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(): View
    {
        $enquiries = Enquiry::where('user_id', auth()->id())->latest()->paginate(10);

        return view('account.enquiries.index', compact('enquiries'));
    }

    public function show(Enquiry $enquiry): View
    {
        abort_unless($enquiry->user_id === auth()->id(), 404);

        return view('account.enquiries.show', compact('enquiry'));
    }
}
