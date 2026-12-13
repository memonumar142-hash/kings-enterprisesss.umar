<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\CompanyProduct;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\Fabric;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $stats = [
            'customers' => User::where('is_admin', false)->count(),
            'new_enquiries' => Enquiry::where('status', 'new')->count(),
            'pending_appointments' => Appointment::where('status', 'pending')->count(),
            'active_orders' => Order::where('status', '!=', 'delivered')->count(),
            'completed_orders' => Order::where('status', 'delivered')->count(),
            'pending_quotations' => Quotation::whereIn('status', ['draft', 'sent'])->count(),
            'outstanding_invoices' => Invoice::where('payment_status', '!=', 'paid')->count(),
            'outstanding_amount' => round((float) Invoice::where('payment_status', '!=', 'paid')->get()->sum(fn (Invoice $invoice) => $invoice->balance()), 2),
            'low_stock' => Fabric::lowStock()->count(),
            'new_messages' => ContactMessage::where('status', 'new')->count(),
            'unread_notifications' => AppNotification::unreadCountForAdmins(),
            'total_products' => CompanyProduct::count(),
            'total_categories' => count(config('fuel_companies.product_categories')),
            'products_hpcl' => CompanyProduct::forCompany('hpcl')->count(),
            'products_bpcl' => CompanyProduct::forCompany('bpcl')->count(),
            'products_indianoil' => CompanyProduct::forCompany('indianoil')->count(),
        ];

        $recentProducts = CompanyProduct::query()
            ->with('images')
            ->latest('id')
            ->limit(5)
            ->get();

        $pipeline = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $latestAppointments = Appointment::query()->latest()->limit(6)->get();
        $latestEnquiries = Enquiry::query()->latest()->limit(5)->get();
        $latestOrders = Order::query()->with('institution')->latest()->limit(6)->get();
        $upcoming = Appointment::query()
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('appointment_date')
            ->limit(5)
            ->get();
        $lowStock = Fabric::query()->lowStock()->orderBy('quantity')->limit(5)->get();
        $activities = AuditLog::query()->with('user')->latest()->limit(8)->get();

        $searchResults = null;

        if ($term !== '') {
            $like = '%'.$term.'%';

            $searchResults = [
                'customers' => User::where('is_admin', false)
                    ->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                    ->limit(5)->get(),
                'orders' => Order::search($term)->limit(5)->get(),
                'institutions' => \App\Models\Institution::search($term)->limit(5)->get(),
            ];
        }

        return view('admin.dashboard', compact(
            'stats', 'pipeline', 'latestAppointments', 'latestEnquiries', 'latestOrders',
            'upcoming', 'lowStock', 'activities', 'term', 'searchResults', 'recentProducts'
        ));
    }
}
