<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionType = $request->query('action_type');
        $userId = $request->query('user_id');
        $search = $request->query('search');
        $date = $request->query('date');

        $query = AuditLog::with('user')->latest();

        if ($actionType) {
            $query->where('action_type', $actionType);
        }
        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($date) {
            $query->whereDate('created_at', $date);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('summary', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get();
        $actionTypes = AuditLog::select('action_type')->distinct()->pluck('action_type');

        return view('admin.audit-logs.index', compact('logs', 'users', 'actionTypes'));
    }
}
