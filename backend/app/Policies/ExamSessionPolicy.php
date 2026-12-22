<?php

namespace App\Policies;

use App\Models\ExamSession;
use App\Models\User;

class ExamSessionPolicy
{
    public function own(User $user, ExamSession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
