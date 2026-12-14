<?php

namespace App\Http\Controllers\Manager;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Notifications\LeaveRequestDecided;
use App\Support\Audit;
use App\Support\LeaveBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'cancelled', 'alle'], true)
            ? $request->query('status')
            : 'pending';
        $type = LeaveType::tryFrom((string) $request->query('soort'));
        $search = Str::limit(trim((string) $request->query('zoek')), 80, '');

        $requests = LeaveRequest::query()
            ->with(['user', 'reviewer'])
            ->when($status !== 'alle', fn ($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->when($search !== '', fn ($q) => $q->whereHas('user', function ($u) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';
                $u->where('name', 'like', $like)->orWhere('employee_number', 'like', $like);
            }))
            // Te beoordelen: eerstvolgende eerst. Overige: nieuwste eerst.
            ->when($status === 'pending', fn ($q) => $q->orderBy('starts_at'), fn ($q) => $q->orderByDesc('starts_at'))
            ->paginate(25)
            ->withQueryString();

        return view('manager.leave.index', [
            'requests' => $requests,
            'status' => $status,
            'type' => $type?->value,
            'search' => $search,
            'types' => LeaveType::options(),
            'pendingCount' => LeaveRequest::pending()->count(),
            'awayNow' => LeaveRequest::approved()->with('user')->where('starts_at', '<=', now())->where('ends_at', '>', now())->get(),
            'awaySoon' => LeaveRequest::approved()->with('user')->where('starts_at', '>', now())->where('starts_at', '<', now()->addDays(14))->orderBy('starts_at')->get(),
        ]);
    }

    public function show(LeaveRequest $leave): View
    {
        $leave->load(['user', 'reviewer']);

        return view('manager.leave.show', [
            'leave' => $leave,
            'balance' => LeaveBalance::for($leave->user, (int) $leave->starts_at->year, ignoreRequestId: $leave->id),
            'conflicts' => $leave->conflictingShifts(),
            // Wie is er in dezelfde periode nog meer afwezig? (bezetting bewaken)
            'colleaguesAway' => LeaveRequest::query()
                ->with('user')
                ->active()
                ->whereKeyNot($leave->id)
                ->where('user_id', '!=', $leave->user_id)
                ->overlapping($leave->starts_at, $leave->ends_at)
                ->orderBy('starts_at')
                ->get(),
            'history' => LeaveRequest::where('user_id', $leave->user_id)->whereKeyNot($leave->id)->orderByDesc('starts_at')->limit(5)->get(),
            'canReview' => Gate::allows('review', $leave),
        ]);
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorizeReview($leave);

        $data = $request->validate([
            'hours' => ['required', 'numeric', 'min:0', 'max:2000'],
            'review_note' => ['nullable', 'string', 'max:500'],
            'open_shifts' => ['boolean'],
        ], [], ['hours' => 'aantal uren', 'review_note' => 'toelichting']);

        $opened = 0;

        DB::transaction(function () use ($leave, $data, $request, &$opened) {
            $leave->hours = $data['hours'];
            $leave->review_note = $data['review_note'] ?? null;
            $leave->status = LeaveStatus::Approved;
            $leave->reviewed_by = $request->user()->id;
            $leave->reviewed_at = now();
            $leave->save();

            // Diensten in de verlofperiode worden open diensten, zodat de planner vervanging ziet.
            if ($request->boolean('open_shifts')) {
                $opened = $leave->conflictingShifts()
                    ->filter(fn ($shift) => $shift->ends_at->isFuture())
                    ->each(fn ($shift) => $shift->forceFill(['user_id' => null])->save())
                    ->count();
            }
        });

        $leave->load('user');
        Audit::log('leave_approved', 'Verlof '.$leave->user->name.' goedgekeurd: '.$leave->periodLabel().($opened ? ", {$opened} dienst(en) opengezet" : ''), $leave);
        $leave->user->notify(new LeaveRequestDecided($leave));

        return redirect()->route('manager.leave.index')->with('success', 'Verlof van '.$leave->user->name.' goedgekeurd.'
            .($opened ? " {$opened} dienst(en) staan nu open in het rooster." : ''));
    }

    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorizeReview($leave);

        $data = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ], ['review_note.required' => 'Geef bij een afwijzing altijd een toelichting.'], ['review_note' => 'toelichting']);

        $leave->review_note = $data['review_note'];
        $leave->status = LeaveStatus::Rejected;
        $leave->reviewed_by = $request->user()->id;
        $leave->reviewed_at = now();
        $leave->save();

        $leave->load('user');
        Audit::log('leave_rejected', 'Verlof '.$leave->user->name.' afgewezen: '.$leave->periodLabel(), $leave);
        $leave->user->notify(new LeaveRequestDecided($leave));

        return redirect()->route('manager.leave.index')->with('success', 'Aanvraag van '.$leave->user->name.' afgewezen.');
    }

    private function authorizeReview(LeaveRequest $leave): void
    {
        abort_unless(Gate::allows('review', $leave), 403, 'Deze aanvraag is al beoordeeld.');
    }
}
