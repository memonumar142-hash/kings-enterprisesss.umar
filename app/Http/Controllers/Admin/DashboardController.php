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
use App\Models\ShopOrder;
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
            'products_mngl' => CompanyProduct::forCompany('mngl')->count(),
            'products_low_stock' => CompanyProduct::lowStock()->count(),
            'products_out_of_stock' => CompanyProduct::outOfStock()->count(),

            // Online shop figures. All values come from the database.
            'shop_total_orders' => ShopOrder::count(),
            'shop_sales' => round((float) ShopOrder::where('status', '!=', 'cancelled')->sum('total'), 2),
            'shop_pending' => ShopOrder::whereIn('status', ['placed', 'confirmed'])->count(),
            'shop_processing' => ShopOrder::whereIn('status', ['processing', 'packed', 'shipped'])->count(),
            'shop_delivered' => ShopOrder::where('status', 'delivered')->count(),
            'shop_pending_payments' => ShopOrder::where('payment_status', 'pending')->where('status', '!=', 'cancelled')->count(),
        ];

        $recentProducts = CompanyProduct::query()
            ->with('images')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentShopOrders = ShopOrder::query()
            ->withCount('items')
            ->latest('id')
            ->limit(6)
            ->get();

        // Sales for the last seven days, grouped by the day the order was placed.
        $salesByDay = ShopOrder::query()
            ->where('status', '!=', 'cancelled')
            ->where('placed_at', '>=', now()->subDays(6)->startOfDay())
            ->get()
            ->groupBy(fn (ShopOrder $order) => $order->placed_at?->format('Y-m-d'))
            ->map(fn ($orders) => round((float) $orders->sum('total'), 2));

        $salesChart = collect(range(6, 0))->map(function (int $daysAgo) use ($salesByDay) {
            $date = now()->subDays($daysAgo);

            return [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('D'),
                'value' => (float) ($salesByDay[$date->format('Y-m-d')] ?? 0),
            ];
        })->all();

        $salesChartMax = max(collect($salesChart)->max('value') ?? 0, 1);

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
            'upcoming', 'lowStock', 'activities', 'term', 'searchResults', 'recentProducts',
            'recentShopOrders', 'salesChart', 'salesChartMax'
        ));
    }
}
