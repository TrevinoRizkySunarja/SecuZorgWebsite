<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Payslip;
use App\Models\Shift;
use App\Models\User;
use App\Support\Week;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return $user->isManager() ? $this->manager() : $this->employee($user);
    }

    private function employee(User $user): View
    {
        $week = Week::current();
        $monthStart = now()->startOfMonth();

        $upcoming = $user->shifts()
            ->published()
            ->with('location')
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        return view('employee.dashboard', [
            'user' => $user,
            'current' => $upcoming->first(fn (Shift $s) => $s->isNow()),
            'next' => $upcoming->first(fn (Shift $s) => $s->starts_at->isFuture()),
            'upcoming' => $upcoming,
            'weekMinutes' => $user->plannedMinutesBetween($week->start, $week->end(), publishedOnly: true),
            'monthMinutes' => $user->plannedMinutesBetween($monthStart, $monthStart->copy()->addMonth(), publishedOnly: true),
            'latestPayslip' => $user->payslips()->orderByDesc('year')->orderByDesc('month')->first(),
            'week' => $week,
            'leaveBalance' => \App\Support\LeaveBalance::for($user),
            'pendingLeave' => $user->leaveRequests()->pending()->count(),
        ]);
    }

    private function manager(): View
    {
        $week = Week::current();

        $weekShifts = Shift::query()
            ->with(['user', 'location'])
            ->between($week->start, $week->end())
            ->orderBy('starts_at')
            ->get();

        $today = Shift::query()
            ->with(['user', 'location'])
            ->overlapping(now()->startOfDay(), now()->endOfDay())
            ->orderBy('starts_at')
            ->get();

        return view('manager.dashboard', [
            'week' => $week,
            'activeEmployees' => User::employees()->active()->count(),
            'weekShiftCount' => $weekShifts->count(),
            'draftCount' => $weekShifts->whereNull('published_at')->count(),
            'openShifts' => $weekShifts->whereNull('user_id')->values(),
            'weekHours' => round($weekShifts->sum(fn (Shift $s) => $s->netMinutes()) / 60),
            'onDutyNow' => $today->filter(fn (Shift $s) => $s->isNow() && $s->user_id)->values(),
            'today' => $today,
            'nextWeekDrafts' => Shift::between($week->next()->start, $week->next()->end())->whereNull('published_at')->count(),
            'unreadMessages' => ContactMessage::whereNull('read_at')->count(),
            'recentMessages' => ContactMessage::latest()->limit(4)->get(),
            'pendingLeave' => \App\Models\LeaveRequest::pending()->with('user')->orderBy('starts_at')->limit(5)->get(),
            'pendingLeaveCount' => \App\Models\LeaveRequest::pending()->count(),
            'awayToday' => \App\Models\LeaveRequest::approved()->with('user')->overlapping(now()->startOfDay(), now()->endOfDay())->get(),
            'payslipsThisMonth' => Payslip::where('year', now()->subMonth()->year)->where('month', now()->subMonth()->month)->count(),
        ]);
    }
}
