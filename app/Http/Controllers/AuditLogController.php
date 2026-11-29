<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Unauthorized access to Audit Trail.');
        }

        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($request->filled('action')) {
            $query->where('action', $request->query('action'));
        }

        $auditLogs = $query->paginate(20);
        $distinctActions = AuditLog::select('action')->distinct()->pluck('action');

        return view('audit.index', compact('auditLogs', 'distinctActions'));
    }
}
