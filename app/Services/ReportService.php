<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\ShopOrder;
use App\Models\ShopOrderItem;
use App\Models\ShopPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Build the report from real database records for the given date range.
     *
     * Confirmed revenue counts only payments with status "paid" on orders that
     * are not cancelled, plus the recorded paid amount on invoices. Failed,
     * refunded and cancelled payments are excluded.
     *
     * @return array<string, mixed>
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();

        $enquiries = Enquiry::whereBetween('created_at', [$start, $end])->get();
        $appointments = Appointment::query()
            ->whereDate('appointment_date', '>=', $start->toDateString())
            ->whereDate('appointment_date', '<=', $end->toDateString())
            ->get();
        $orders = Order::whereBetween('created_at', [$start, $end])->get();
        $invoices = Invoice::query()
            ->whereDate('invoice_date', '>=', $start->toDateString())
            ->whereDate('invoice_date', '<=', $end->toDateString())
            ->get();
        $quotations = Quotation::whereBetween('created_at', [$start, $end])->get();

        $shopOrders = ShopOrder::whereBetween('created_at', [$start, $end])->get();
        $shopPayments = ShopPayment::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereHas('order', fn ($query) => $query->where('status', '!=', 'cancelled'))
            ->get();

        $validShopOrders = $shopOrders->where('status', '!=', 'cancelled');
        $cancelledShopOrders = $shopOrders->where('status', 'cancelled');
        $paidShopPayments = $shopPayments->where('status', 'paid');
        $failedShopPayments = $shopPayments->where('status', 'failed');
        $refundedShopPayments = $shopPayments->where('status', 'refunded');

        $shopConfirmedRevenue = round((float) $paidShopPayments->sum('amount'), 2);
        $invoiceCollected = round((float) $invoices->sum('amount_paid'), 2);
        $invoiceTotal = round((float) $invoices->sum('total'), 2);
        $invoiceOutstanding = round($invoices->sum(fn (Invoice $invoice) => $invoice->balance()), 2);
        $confirmedRevenue = round($shopConfirmedRevenue + $invoiceCollected, 2);

        $pendingShopOrders = $validShopOrders->where('payment_status', 'pending');
        $pendingShopAmount = round((float) $pendingShopOrders->sum('total'), 2);
        $pendingPaymentAmount = round($pendingShopAmount + $invoiceOutstanding, 2);
        $pendingPaymentCount = $pendingShopOrders->count() + $invoices->where('payment_status', '!=', 'paid')->count();

        $codOrders = $validShopOrders->where('payment_method', 'cod');
        $unpaidCodOrders = $codOrders->where('payment_status', '!=', 'paid');

        $newCustomers = User::where('is_admin', false)->whereBetween('created_at', [$start, $end])->get();
        $totalCustomers = User::where('is_admin', false)->where('created_at', '<=', $end)->count();

        $daily = $this->dailySeries(
            $start, $end, $shopOrders, $shopPayments, $invoices, $newCustomers
        );
        $weekly = $this->weeklySeries($start, $end, $shopOrders, $shopPayments, $invoices);
        $monthly = $this->monthlySeries(
            $start, $end, $enquiries, $appointments, $orders, $invoices, $shopOrders, $shopPayments
        );

        return [
            'from' => $start,
            'to' => $end,

            // Tailoring pipeline.
            'enquiries' => $enquiries->count(),
            'appointments' => $appointments->count(),
            'orders' => $orders->count(),
            'completed_orders' => $orders->where('status', 'delivered')->count(),
            'pending_orders' => $orders->where('status', '!=', 'delivered')->count(),
            'quotations' => $quotations->count(),
            'pending_quotations' => $quotations->whereIn('status', ['draft', 'sent'])->count(),
            'invoices' => $invoices->count(),
            'invoice_total' => $invoiceTotal,
            'invoice_collected' => $invoiceCollected,
            'invoice_outstanding' => $invoiceOutstanding,
            'order_categories' => $this->countBy($orders, 'service_category'),
            'order_statuses' => $this->countBy($orders, 'status'),
            'payment_statuses' => $this->countBy($invoices, 'payment_status'),
            'top_services' => $appointments->groupBy('service_name')->map->count()->sortDesc()->take(6),

            // Online shop.
            'shop_orders' => $shopOrders->count(),
            'shop_sales' => round((float) $validShopOrders->sum('total'), 2),
            'shop_confirmed_revenue' => $shopConfirmedRevenue,
            'shop_pending_payment_count' => $pendingShopOrders->count(),
            'shop_pending_payment_amount' => $pendingShopAmount,
            'shop_failed_payment_count' => $failedShopPayments->count(),
            'shop_failed_payment_amount' => round((float) $failedShopPayments->sum('amount'), 2),
            'shop_refunded_payment_count' => $refundedShopPayments->count(),
            'shop_refunded_payment_amount' => round((float) $refundedShopPayments->sum('amount'), 2),
            'shop_cancelled_orders' => $cancelledShopOrders->count(),
            'shop_cancelled_value' => round((float) $cancelledShopOrders->sum('total'), 2),
            'shop_statuses' => $this->countBy($shopOrders, 'status'),
            'shop_payment_statuses' => $this->countBy($validShopOrders, 'payment_status'),

            // Revenue and payment clarity.
            'revenue' => $confirmedRevenue,
            'confirmed_revenue' => $confirmedRevenue,
            'pending_payment_amount' => $pendingPaymentAmount,
            'pending_payment_count' => $pendingPaymentCount,
            'cod_orders_count' => $codOrders->count(),
            'cod_paid_amount' => round((float) $codOrders->where('payment_status', 'paid')->sum('total'), 2),
            'unpaid_cod_count' => $unpaidCodOrders->count(),
            'unpaid_cod_amount' => round((float) $unpaidCodOrders->sum('total'), 2),
            'cancelled_orders' => $cancelledShopOrders->count(),
            'cancelled_orders_value' => round((float) $cancelledShopOrders->sum('total'), 2),

            // Growth.
            'new_customers' => $newCustomers->count(),
            'total_customers' => $totalCustomers,

            // Breakdowns.
            'most_popular_products' => $this->mostPopularProducts($start, $end),
            'company_orders' => $this->companyOrders($start, $end),
            'payment_methods' => $this->paymentMethods($validShopOrders),

            // Series.
            'daily' => $daily,
            'weekly' => $weekly,
            'monthly' => $monthly,
            'revenue_trend' => $daily,
        ];
    }

    /**
     * @param  Collection<int, ShopOrder>  $shopOrders
     * @param  Collection<int, ShopPayment>  $shopPayments
     * @param  Collection<int, Invoice>  $invoices
     * @param  Collection<int, User>  $newCustomers
     * @return Collection<int, array<string, mixed>>
     */
    protected function dailySeries(
        Carbon $start,
        Carbon $end,
        Collection $shopOrders,
        Collection $shopPayments,
        Collection $invoices,
        Collection $newCustomers
    ): Collection {
        $series = collect();
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->format('Y-m-d');

            $dayOrders = $shopOrders->filter(fn (ShopOrder $order) => Carbon::parse($order->created_at)->format('Y-m-d') === $key);
            $dayPayments = $shopPayments->filter(fn (ShopPayment $payment) => Carbon::parse($payment->created_at)->format('Y-m-d') === $key && $payment->status === 'paid');
            $dayInvoices = $invoices->filter(fn (Invoice $invoice) => Carbon::parse($invoice->invoice_date)->format('Y-m-d') === $key);

            $shopRevenue = round((float) $dayPayments->sum('amount'), 2);
            $invoiceRevenue = round((float) $dayInvoices->sum('amount_paid'), 2);

            $series->push([
                'date' => $key,
                'label' => $cursor->format('d M'),
                'orders' => $dayOrders->count(),
                'shop_sales' => round((float) $dayOrders->where('status', '!=', 'cancelled')->sum('total'), 2),
                'cancelled_orders' => $dayOrders->where('status', 'cancelled')->count(),
                'confirmed_revenue' => round($shopRevenue + $invoiceRevenue, 2),
                'new_customers' => $newCustomers->filter(fn (User $user) => Carbon::parse($user->created_at)->format('Y-m-d') === $key)->count(),
            ]);

            $cursor->addDay();
        }

        return $series;
    }

    /**
     * @param  Collection<int, ShopOrder>  $shopOrders
     * @param  Collection<int, ShopPayment>  $shopPayments
     * @param  Collection<int, Invoice>  $invoices
     * @return Collection<int, array<string, mixed>>
     */
    protected function weeklySeries(
        Carbon $start,
        Carbon $end,
        Collection $shopOrders,
        Collection $shopPayments,
        Collection $invoices
    ): Collection {
        $series = collect();
        $cursor = $start->copy()->startOfWeek();
        $last = $end->copy()->startOfWeek();

        while ($cursor->lessThanOrEqualTo($last)) {
            $weekStart = $cursor->copy()->startOfDay();
            $weekEnd = $cursor->copy()->endOfWeek();

            $weekOrders = $shopOrders->filter(fn (ShopOrder $order) => Carbon::parse($order->created_at)->betweenIncluded($weekStart, $weekEnd));
            $paidPayments = $shopPayments->filter(fn (ShopPayment $payment) => $payment->status === 'paid' && Carbon::parse($payment->created_at)->betweenIncluded($weekStart, $weekEnd));
            $weekInvoices = $invoices->filter(fn (Invoice $invoice) => Carbon::parse($invoice->invoice_date)->betweenIncluded($weekStart, $weekEnd));

            $series->push([
                'week_start' => $weekStart->format('Y-m-d'),
                'label' => $weekStart->format('d M').' – '.$weekEnd->format('d M'),
                'orders' => $weekOrders->count(),
                'confirmed_revenue' => round((float) $paidPayments->sum('amount') + (float) $weekInvoices->sum('amount_paid'), 2),
                'cancelled_orders' => $weekOrders->where('status', 'cancelled')->count(),
            ]);

            $cursor->addWeek();
        }

        return $series;
    }

    /**
     * @param  Collection<int, Enquiry>  $enquiries
     * @param  Collection<int, Appointment>  $appointments
     * @param  Collection<int, Order>  $orders
     * @param  Collection<int, Invoice>  $invoices
     * @param  Collection<int, ShopOrder>  $shopOrders
     * @param  Collection<int, ShopPayment>  $shopPayments
     * @return Collection<int, array<string, mixed>>
     */
    protected function monthlySeries(
        Carbon $start,
        Carbon $end,
        Collection $enquiries,
        Collection $appointments,
        Collection $orders,
        Collection $invoices,
        Collection $shopOrders,
        Collection $shopPayments
    ): Collection {
        $series = collect();
        $cursor = $start->copy()->startOfMonth();
        $last = $end->copy()->startOfMonth();

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->format('Y-m');

            $monthInvoices = $invoices->filter(fn (Invoice $row) => Carbon::parse($row->invoice_date)->format('Y-m') === $key);
            $monthPaidPayments = $shopPayments->filter(fn (ShopPayment $payment) => $payment->status === 'paid' && Carbon::parse($payment->created_at)->format('Y-m') === $key);

            $series->push([
                'month' => $key,
                'label' => $cursor->format('M Y'),
                'enquiries' => $enquiries->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key)->count(),
                'appointments' => $appointments->filter(fn ($row) => Carbon::parse($row->appointment_date)->format('Y-m') === $key)->count(),
                'orders' => $orders->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key)->count(),
                'shop_orders' => $shopOrders->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key)->count(),
                'cancelled_orders' => $shopOrders->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key && $row->status === 'cancelled')->count(),
                'revenue' => round((float) $monthPaidPayments->sum('amount') + (float) $monthInvoices->sum('amount_paid'), 2),
            ]);

            $cursor->addMonth();
        }

        return $series;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function mostPopularProducts(Carbon $start, Carbon $end): Collection
    {
        return ShopOrderItem::query()
            ->whereHas('order', function ($query) use ($start, $end) {
                $query->where('status', '!=', 'cancelled')->whereBetween('created_at', [$start, $end]);
            })
            ->selectRaw('company, name, SUM(quantity) as quantity, SUM(line_total) as revenue, COUNT(DISTINCT shop_order_id) as orders_count')
            ->groupBy('company', 'name')
            ->orderByDesc('quantity')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'company' => $row->company,
                'company_label' => config('fuel_companies.companies.'.$row->company.'.name') ?? strtoupper((string) $row->company),
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
                'orders_count' => (int) $row->orders_count,
                'revenue' => round((float) $row->revenue, 2),
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function companyOrders(Carbon $start, Carbon $end): Collection
    {
        return ShopOrderItem::query()
            ->whereHas('order', function ($query) use ($start, $end) {
                $query->where('status', '!=', 'cancelled')->whereBetween('created_at', [$start, $end]);
            })
            ->selectRaw('company, SUM(quantity) as quantity, SUM(line_total) as revenue, COUNT(DISTINCT shop_order_id) as orders_count')
            ->groupBy('company')
            ->orderByDesc('quantity')
            ->get()
            ->map(fn ($row) => [
                'company' => $row->company,
                'label' => config('fuel_companies.companies.'.$row->company.'.name') ?? strtoupper((string) $row->company),
                'orders_count' => (int) $row->orders_count,
                'quantity' => (int) $row->quantity,
                'revenue' => round((float) $row->revenue, 2),
            ]);
    }

    /**
     * @param  Collection<int, ShopOrder>  $validShopOrders
     * @return Collection<int, array<string, mixed>>
     */
    protected function paymentMethods(Collection $validShopOrders): Collection
    {
        return $validShopOrders
            ->groupBy('payment_method')
            ->map(fn (Collection $rows, string $method) => [
                'method' => $method,
                'label' => config('shop.payment_methods.'.$method) ?? ucfirst($method),
                'orders_count' => $rows->count(),
                'value' => round((float) $rows->sum('total'), 2),
                'paid_count' => $rows->where('payment_status', 'paid')->count(),
                'pending_count' => $rows->where('payment_status', 'pending')->count(),
            ])
            ->sortByDesc('orders_count')
            ->values();
    }

    /**
     * @return Collection<string, int>
     */
    protected function countBy(Collection $rows, string $key): Collection
    {
        return $rows->groupBy($key)->map->count()->sortDesc();
    }
}
