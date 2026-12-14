<?php

namespace App\Policies;

use App\Models\Payslip;
use App\Models\User;

/**
 * Voorkomt IDOR (OWASP A01): een medewerker kan alleen zijn eigen loonstroken openen,
 * ook als hij een ander ID in de URL typt.
 */
class PayslipPolicy
{
    public function view(User $user, Payslip $payslip): bool
    {
        return $user->isManager() || $payslip->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function delete(User $user, Payslip $payslip): bool
    {
        return $user->isManager();
    }
}
