<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Quotation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();

        $enquiries = Enquiry::whereBetween('created_at', [$start, $end])->get();
        $appointments = Appointment::whereBetween('appointment_date', [$start->toDateString(), $end->toDateString()])->get();
        $orders = Order::whereBetween('created_at', [$start, $end])->get();
        $invoices = Invoice::whereBetween('invoice_date', [$start->toDateString(), $end->toDateString()])->get();
        $quotations = Quotation::whereBetween('created_at', [$start, $end])->get();

        $revenue = round((float) $invoices->sum('total'), 2);
        $collected = round((float) $invoices->sum('amount_paid'), 2);
        $outstanding = round($invoices->sum(fn (Invoice $invoice) => $invoice->balance()), 2);

        $monthly = $this->monthlySeries($start, $end, $enquiries, $appointments, $orders, $invoices);

        return [
            'from' => $start,
            'to' => $end,
            'enquiries' => $enquiries->count(),
            'appointments' => $appointments->count(),
            'orders' => $orders->count(),
            'completed_orders' => $orders->where('status', 'delivered')->count(),
            'pending_orders' => $orders->where('status', '!=', 'delivered')->count(),
            'quotations' => $quotations->count(),
            'pending_quotations' => $quotations->whereIn('status', ['draft', 'sent'])->count(),
            'invoices' => $invoices->count(),
            'revenue' => $revenue,
            'collected' => $collected,
            'outstanding' => $outstanding,
            'order_categories' => $this->countBy($orders, 'service_category'),
            'order_statuses' => $this->countBy($orders, 'status'),
            'payment_statuses' => $this->countBy($invoices, 'payment_status'),
            'top_services' => $appointments->groupBy('service_name')->map->count()->sortDesc()->take(6),
            'monthly' => $monthly,
        ];
    }

    /**
     * @return Collection<int, array{month: string, label: string, enquiries: int, appointments: int, orders: int, revenue: float}>
     */
    protected function monthlySeries(Carbon $start, Carbon $end, Collection $enquiries, Collection $appointments, Collection $orders, Collection $invoices): Collection
    {
        $series = collect();
        $cursor = $start->copy()->startOfMonth();
        $last = $end->copy()->startOfMonth();

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->format('Y-m');

            $series->push([
                'month' => $key,
                'label' => $cursor->format('M Y'),
                'enquiries' => $enquiries->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key)->count(),
                'appointments' => $appointments->filter(fn ($row) => Carbon::parse($row->appointment_date)->format('Y-m') === $key)->count(),
                'orders' => $orders->filter(fn ($row) => Carbon::parse($row->created_at)->format('Y-m') === $key)->count(),
                'revenue' => round((float) $invoices->filter(fn ($row) => Carbon::parse($row->invoice_date)->format('Y-m') === $key)->sum('total'), 2),
            ]);

            $cursor->addMonth();
        }

        return $series;
    }

    /**
     * @return Collection<string, int>
     */
    protected function countBy(Collection $rows, string $key): Collection
    {
        return $rows->groupBy($key)->map->count()->sortDesc();
    }
}
