<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

/** Medewerker: alleen eigen aanvragen. Leidinggevende: beoordelen. Niemand keurt zijn eigen verlof goed. */
class LeaveRequestPolicy
{
    public function view(User $user, LeaveRequest $leave): bool
    {
        return $user->isManager() || $leave->user_id === $user->id;
    }

    public function cancel(User $user, LeaveRequest $leave): bool
    {
        return $leave->user_id === $user->id && $leave->isPending();
    }

    public function review(User $user, LeaveRequest $leave): bool
    {
        return $user->isManager() && $leave->isPending() && $leave->user_id !== $user->id;
    }
}
