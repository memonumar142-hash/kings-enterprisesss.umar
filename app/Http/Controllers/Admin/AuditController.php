<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'action', 'date_from', 'date_to']);

        $logs = AuditLog::query()
            ->with('user')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.trim($term).'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('description', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('subject_type', 'like', $like);
                });
            })
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit.index', compact('logs', 'filters', 'actions'));
    }
}
