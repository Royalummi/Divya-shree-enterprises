<?php

namespace App\Policies;

use App\Models\RepairTicket;
use App\Models\User;

class RepairTicketPolicy
{
    public function view(User $user, RepairTicket $repairTicket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $repairTicket->user_id !== null && $repairTicket->user_id === $user->id;
    }
}
