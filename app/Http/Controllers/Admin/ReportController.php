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

            fputcsv($handle, ['KINGS ENTERPRISES business report']);
            fputcsv($handle, ['From', $from->toDateString(), 'To', $to->toDateString()]);
            fputcsv($handle, []);

            fputcsv($handle, ['Metric', 'Value']);
            fputcsv($handle, ['Enquiries', $summary['enquiries']]);
            fputcsv($handle, ['Appointments', $summary['appointments']]);
            fputcsv($handle, ['Orders', $summary['orders']]);
            fputcsv($handle, ['Completed orders', $summary['completed_orders']]);
            fputcsv($handle, ['Pending orders', $summary['pending_orders']]);
            fputcsv($handle, ['Quotations', $summary['quotations']]);
            fputcsv($handle, ['Pending quotations', $summary['pending_quotations']]);
            fputcsv($handle, ['Invoices', $summary['invoices']]);
            fputcsv($handle, ['Revenue from invoices', number_format($summary['revenue'], 2, '.', '')]);
            fputcsv($handle, ['Collected', number_format($summary['collected'], 2, '.', '')]);
            fputcsv($handle, ['Outstanding', number_format($summary['outstanding'], 2, '.', '')]);
            fputcsv($handle, []);

            fputcsv($handle, ['Order category', 'Orders']);
            foreach ($summary['order_categories'] as $category => $count) {
                fputcsv($handle, [$category, $count]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['Month', 'Enquiries', 'Appointments', 'Orders', 'Revenue']);
            foreach ($summary['monthly'] as $row) {
                fputcsv($handle, [$row['label'], $row['enquiries'], $row['appointments'], $row['orders'], number_format($row['revenue'], 2, '.', '')]);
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
