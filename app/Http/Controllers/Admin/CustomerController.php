<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $customers = Appointment::query()
            ->selectRaw('phone, max(name) as name, max(email) as email, max(organisation) as organisation, count(*) as appointments_count, max(appointment_date) as last_appointment')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->groupBy('phone')
            ->orderByDesc('last_appointment')
            ->paginate(15)
            ->withQueryString();

        $accounts = User::where('is_admin', false)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('organisation', 'like', $like);
                });
            })
            ->latest()
            ->paginate(10, ['*'], 'accounts')
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'accounts', 'term'));
    }

    public function show(string $phone): View
    {
        $appointments = Appointment::where('phone', $phone)->latest('appointment_date')->get();
        $enquiries = Enquiry::where('phone', $phone)->latest()->get();
        $orders = Order::where('phone', $phone)->latest()->get();
        $quotations = Quotation::where('phone', $phone)->latest()->get();
        $invoices = Invoice::where('phone', $phone)->latest()->get();
        $measurements = Measurement::where('phone', $phone)->orderByDesc('measured_on')->get();

        $account = User::where('phone', $phone)->where('is_admin', false)->first();

        abort_if($appointments->isEmpty() && $enquiries->isEmpty() && $orders->isEmpty() && $quotations->isEmpty() && $measurements->isEmpty() && ! $account, 404);

        $name = $account->name
            ?? $orders->first()->customer_name
            ?? $appointments->first()->name
            ?? $measurements->first()->customer_name
            ?? $enquiries->first()->contact_person;

        $email = $account->email
            ?? $orders->first()->email
            ?? $appointments->first()->email
            ?? $enquiries->first()->email;

        return view('admin.customers.show', compact(
            'appointments', 'enquiries', 'orders', 'quotations', 'invoices', 'measurements', 'phone', 'name', 'email', 'account'
        ));
    }
}
