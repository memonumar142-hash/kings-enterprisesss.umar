<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$from, $to] = $this->range($request);

        return view('admin.reports.index', [
            'summary' => $reports->summary($from, $to),
            'from' => $from,
            'to' => $to,
            'categories' => config('kings.order_categories'),
            'statuses' => \App\Models\Order::statuses(),
            'paymentStatuses' => config('kings.payment_statuses'),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $summary = $reports->summary($from, $to);

        $filename = 'kings-report-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($summary, $from, $to) {
            $handle = fopen('php://output', 'w');
            $money = fn ($value) => number_format((float) $value, 2, '.', '');
            $write = fn (array $row) => fputcsv($handle, $row, ',', '"', '');

            $write( ['KINGS ENTERPRISES business analytics report']);
            $write( ['From', $from->toDateString(), 'To', $to->toDateString()]);
            $write( ['Note', 'Confirmed revenue excludes failed, refunded and cancelled payments. Pending and unpaid COD amounts are shown separately.']);
            $write( []);

            $write( ['Metric', 'Value']);
            $write( ['Confirmed revenue', $money($summary['confirmed_revenue'])]);
            $write( ['Shop confirmed revenue', $money($summary['shop_confirmed_revenue'])]);
            $write( ['Invoice collected', $money($summary['invoice_collected'])]);
            $write( ['Pending payment amount', $money($summary['pending_payment_amount'])]);
            $write( ['Pending payment records', $summary['pending_payment_count']]);
            $write( ['Unpaid COD orders', $summary['unpaid_cod_count']]);
            $write( ['Unpaid COD value', $money($summary['unpaid_cod_amount'])]);
            $write( ['COD orders', $summary['cod_orders_count']]);
            $write( ['COD paid amount', $money($summary['cod_paid_amount'])]);
            $write( ['Cancelled orders', $summary['cancelled_orders']]);
            $write( ['Cancelled order value', $money($summary['cancelled_orders_value'])]);
            $write( ['Failed payments', $summary['shop_failed_payment_count']]);
            $write( ['Failed payment amount (excluded)', $money($summary['shop_failed_payment_amount'])]);
            $write( ['Refunded payments', $summary['shop_refunded_payment_count']]);
            $write( ['Refunded payment amount (excluded)', $money($summary['shop_refunded_payment_amount'])]);
            $write( ['Shop orders', $summary['shop_orders']]);
            $write( ['Shop sales value (not cancelled)', $money($summary['shop_sales'])]);
            $write( ['Tailoring orders', $summary['orders']]);
            $write( ['Invoices', $summary['invoices']]);
            $write( ['Invoice total', $money($summary['invoice_total'])]);
            $write( ['Invoice outstanding', $money($summary['invoice_outstanding'])]);
            $write( ['Enquiries', $summary['enquiries']]);
            $write( ['Appointments', $summary['appointments']]);
            $write( ['Quotations', $summary['quotations']]);
            $write( ['Pending quotations', $summary['pending_quotations']]);
            $write( ['New customers', $summary['new_customers']]);
            $write( ['Total customers', $summary['total_customers']]);
            $write( []);

            $write( ['Daily orders']);
            $write( ['Date', 'Orders', 'Cancelled orders', 'Confirmed revenue', 'New customers']);
            foreach ($summary['daily'] as $row) {
                $write( [$row['date'], $row['orders'], $row['cancelled_orders'], $money($row['confirmed_revenue']), $row['new_customers']]);
            }
            $write( []);

            $write( ['Weekly orders']);
            $write( ['Week start', 'Orders', 'Cancelled orders', 'Confirmed revenue']);
            foreach ($summary['weekly'] as $row) {
                $write( [$row['week_start'], $row['orders'], $row['cancelled_orders'], $money($row['confirmed_revenue'])]);
            }
            $write( []);

            $write( ['Monthly orders']);
            $write( ['Month', 'Enquiries', 'Appointments', 'Tailoring orders', 'Shop orders', 'Cancelled orders', 'Confirmed revenue']);
            foreach ($summary['monthly'] as $row) {
                $write( [$row['label'], $row['enquiries'], $row['appointments'], $row['orders'], $row['shop_orders'], $row['cancelled_orders'], $money($row['revenue'])]);
            }
            $write( []);

            $write( ['Most popular products']);
            $write( ['Company', 'Product', 'Units', 'Orders', 'Value']);
            foreach ($summary['most_popular_products'] as $row) {
                $write( [$row['company_label'], $row['name'], $row['quantity'], $row['orders_count'], $money($row['revenue'])]);
            }
            $write( []);

            $write( ['Company-wise orders']);
            $write( ['Company', 'Orders', 'Units', 'Value']);
            foreach ($summary['company_orders'] as $row) {
                $write( [$row['label'], $row['orders_count'], $row['quantity'], $money($row['revenue'])]);
            }
            $write( []);

            $write( ['Payment method distribution']);
            $write( ['Method', 'Orders', 'Value', 'Paid orders', 'Pending orders']);
            foreach ($summary['payment_methods'] as $row) {
                $write( [$row['label'], $row['orders_count'], $money($row['value']), $row['paid_count'], $row['pending_count']]);
            }
            $write( []);

            $write( ['Order category', 'Orders']);
            foreach ($summary['order_categories'] as $category => $count) {
                $write( [$category, $count]);
            }
            $write( []);

            $write( ['Shop payment status', 'Orders']);
            foreach ($summary['shop_payment_statuses'] as $status => $count) {
                $write( [$status, $count]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = isset($data['from']) ? Carbon::createFromFormat('Y-m-d', $data['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['to']) ? Carbon::createFromFormat('Y-m-d', $data['to'])->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }
}
