<?php

namespace App\Http\Controllers\Employee;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\LeaveRequestForm;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestSubmitted;
use App\Support\Audit;
use App\Support\LeaveBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $year = (int) $request->integer('jaar', now()->year);
        $year = $year >= 2020 && $year <= 2100 ? $year : now()->year;

        return view('employee.leave.index', [
            'balance' => LeaveBalance::for($user, $year),
            'year' => $year,
            'requests' => $user->leaveRequests()
                ->with('reviewer')
                ->whereYear('starts_at', $year)
                ->orderByDesc('starts_at')
                ->get(),
            'upcoming' => $user->leaveRequests()->approved()->where('ends_at', '>', now())->orderBy('starts_at')->first(),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('employee.leave.create', [
            'types' => LeaveType::cases(),
            'balance' => LeaveBalance::for($user),
            'dailyHours' => LeaveBalance::dailyHours($user),
            'preset' => LeaveType::tryFrom((string) $request->query('soort'))?->value ?? LeaveType::Vacation->value,
        ]);
    }

    public function store(LeaveRequestForm $request): RedirectResponse
    {
        $user = $request->user();
        [$start, $end] = $request->period();
        $allDay = $request->boolean('all_day');

        $leave = new LeaveRequest([
            'type' => $request->input('type'),
            'starts_at' => $start,
            'ends_at' => $end,
            'all_day' => $allDay,
            'reason' => $request->input('reason'),
        ]);
        $leave->user()->associate($user);
        $leave->hours = LeaveBalance::calculateHours($user, $start, $end, $allDay);
        $leave->status = LeaveStatus::Pending;
        $leave->save();

        Audit::log('leave_requested', $leave->type->label().' aangevraagd: '.$leave->periodLabel().' ('.LeaveRequest::formatHours($leave->hours).' uur)', $leave);

        Notification::send(
            User::query()->managers()->where('active', true)->get(),
            new LeaveRequestSubmitted($leave)
        );

        $conflicts = $leave->conflictingShifts()->count();
        $balance = LeaveBalance::for($user, (int) $start->year);

        $message = 'Je aanvraag is verstuurd naar je leidinggevende.';
        if ($conflicts) {
            $message .= " Let op: je staat in deze periode voor {$conflicts} dienst(en) ingeroosterd. Bij goedkeuring regelt je leidinggevende vervanging.";
        }
        if ($leave->type->deductsBalance() && $balance->remainingAfterPending() < 0) {
            $message .= ' Je saldo is na deze aanvraag negatief; je leidinggevende beslist of dat kan.';
        }

        return redirect()->route('employee.leave.index')->with('success', $message);
    }

    public function cancel(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if (Gate::denies('view', $leave)) {
            abort(404);
        }
        abort_unless(Gate::allows('cancel', $leave), 403, 'Alleen aanvragen die nog in behandeling zijn kun je intrekken.');

        $leave->status = LeaveStatus::Cancelled;
        $leave->save();

        Audit::log('leave_cancelled', 'Verlofaanvraag ingetrokken: '.$leave->periodLabel(), $leave);

        return back()->with('success', 'Je aanvraag is ingetrokken.');
    }
}
