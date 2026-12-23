<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

class EnquiryPolicy
{
    /**
     * Customers can only view their own enquiries.
     */
    public function view(User $user, Enquiry $enquiry): bool
    {
        return $enquiry->user_id !== null && $enquiry->user_id === $user->id;
    }
}
