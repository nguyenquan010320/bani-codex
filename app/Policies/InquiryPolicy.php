<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'sales');
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('sales')
            && ($inquiry->assignee_id === $user->id || $this->claim($user, $inquiry)));
    }

    public function claim(User $user, Inquiry $inquiry): bool
    {
        return $user->hasRole('sales') && $inquiry->status === 'new' && $inquiry->assignee_id === null;
    }

    public function assign(User $user, Inquiry $inquiry): bool
    {
        return $user->hasRole('admin') && in_array($inquiry->status, ['new', 'in_progress'], true);
    }

    public function note(User $user, Inquiry $inquiry): bool
    {
        return $inquiry->status === 'in_progress' && $this->handles($user, $inquiry);
    }

    public function complete(User $user, Inquiry $inquiry): bool
    {
        return $this->note($user, $inquiry);
    }

    public function reopen(User $user, Inquiry $inquiry): bool
    {
        return $user->hasRole('admin') && $inquiry->status === 'completed';
    }

    public function retryNotification(User $user, Inquiry $inquiry): bool
    {
        return $this->handles($user, $inquiry);
    }

    private function handles(User $user, Inquiry $inquiry): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('sales') && $inquiry->assignee_id === $user->id);
    }
}
