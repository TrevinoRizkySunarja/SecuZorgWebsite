<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), ['beveiliging', 'rooster', 'medewerkers', 'loonstroken', 'verlof'], true)
            ? $request->query('filter')
            : null;

        $actions = match ($filter) {
            'beveiliging' => ['login', 'login_failed', 'lockout', 'logout', 'access_denied', 'password_reset', 'password_changed'],
            'rooster' => ['shift_created', 'shift_updated', 'shift_deleted', 'schedule_published', 'schedule_copied', 'location_saved'],
            'medewerkers' => ['employee_created', 'employee_updated', 'employee_activated', 'employee_deactivated', 'employees_imported'],
            'loonstroken' => ['payslip_uploaded', 'payslip_deleted', 'payslip_downloaded'],
            'verlof' => ['leave_requested', 'leave_approved', 'leave_rejected', 'leave_cancelled'],
            default => null,
        };

        return view('manager.audit.index', [
            'logs' => AuditLog::with('user')
                ->when($actions, fn ($q) => $q->whereIn('action', $actions))
                ->latest('created_at')
                ->latest('id')
                ->paginate(40)
                ->withQueryString(),
            'filter' => $filter,
            'failedLast24h' => AuditLog::whereIn('action', ['login_failed', 'lockout'])->where('created_at', '>=', now()->subDay())->count(),
            'deniedLast24h' => AuditLog::where('action', 'access_denied')->where('created_at', '>=', now()->subDay())->count(),
        ]);
    }
}
