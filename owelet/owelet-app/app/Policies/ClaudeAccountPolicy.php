<?php

namespace App\Policies;

use App\Models\User;

class ClaudeAccountPolicy
{
    public function manage(User $user): bool
    {
        return $user->exists;
    }
}
