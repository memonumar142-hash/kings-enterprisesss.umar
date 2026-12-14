<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $accounts = User::where('is_admin', false)
            ->withCount(['shopOrders', 'orders'])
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
            ->paginate(15, ['*'], 'appointments')
            ->withQueryString();

        // Customers who ordered from the online shop, including guests.
        $shopCustomers = ShopOrder::query()
            ->selectRaw("phone, max(customer_name) as name, max(email) as email, count(*) as orders_count, max(placed_at) as last_order, sum(case when status = 'cancelled' then 0 else total end) as total")
            ->whereNotNull('phone')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('customer_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->groupBy('phone')
            ->orderByDesc('last_order')
            ->paginate(10, ['*'], 'shop')
            ->withQueryString();

        $registered = User::where('is_admin', false);

        $stats = [
            'registered' => (clone $registered)->count(),
            'repeat' => (clone $registered)->where(function ($query) {
                $query->has('shopOrders', '>', 1)->orHas('orders', '>', 1);
            })->count(),
            'shop_customers' => ShopOrder::whereNotNull('phone')->distinct()->count('phone'),
            'new_this_month' => (clone $registered)->where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.customers.index', compact('customers', 'accounts', 'shopCustomers', 'term', 'stats'));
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

        $shopOrders = ShopOrder::query()
            ->withCount('items')
            ->where(function ($query) use ($phone, $account) {
                $query->where('phone', $phone);

                if ($account) {
                    $query->orWhere('user_id', $account->id);
                }
            })
            ->latest('placed_at')
            ->get();

        abort_if(
            $appointments->isEmpty()
            && $enquiries->isEmpty()
            && $orders->isEmpty()
            && $quotations->isEmpty()
            && $measurements->isEmpty()
            && $shopOrders->isEmpty()
            && ! $account,
            404
        );

        $name = $account->name
            ?? $shopOrders->first()->customer_name
            ?? $orders->first()->customer_name
            ?? $appointments->first()->name
            ?? $measurements->first()->customer_name
            ?? $enquiries->first()->contact_person;

        $email = $account->email
            ?? $shopOrders->first()->email
            ?? $orders->first()->email
            ?? $appointments->first()->email
            ?? $enquiries->first()->email;

        // One address for each place this customer asked us to deliver to.
        $addresses = collect();

        if ($account) {
            $addresses->push([
                'label' => 'Account address',
                'lines' => array_filter([$account->address, $account->city, $account->pincode]),
                'recorded' => $account->created_at,
            ]);
        }

        foreach ($shopOrders as $shopOrder) {
            $addresses->push([
                'label' => 'Order '.$shopOrder->reference,
                'lines' => array_filter([
                    $shopOrder->address_line,
                    $shopOrder->city,
                    $shopOrder->state,
                    $shopOrder->pincode,
                ]),
                'recorded' => $shopOrder->placed_at,
            ]);
        }

        $addresses = $addresses
            ->filter(fn (array $address) => count($address['lines']) > 0)
            ->unique(fn (array $address) => implode('|', $address['lines']))
            ->values();

        $isRepeat = ($shopOrders->count() + $orders->count()) > 1;

        return view('admin.customers.show', compact(
            'appointments', 'enquiries', 'orders', 'quotations', 'invoices', 'measurements',
            'phone', 'name', 'email', 'account', 'shopOrders', 'addresses', 'isRepeat'
        ));
    }
}
