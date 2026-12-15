<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $template = (string) $request->query('template', '');

        $logs = EmailLog::query()
            ->with('order')
            ->when(array_key_exists($status, config('mail.delivery_statuses')), fn ($query) => $query->where('status', $status))
            ->when($template !== '', fn ($query) => $query->where('template', $template))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('recipient', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('provider_message_id', 'like', $like)
                        ->orWhereHas('order', fn ($order) => $order->where('reference', 'like', $like));
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $counts = EmailLog::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $templates = EmailLog::query()->distinct()->orderBy('template')->pluck('template');

        return view('admin.emails.index', compact('logs', 'counts', 'templates', 'term', 'status', 'template'));
    }
}
