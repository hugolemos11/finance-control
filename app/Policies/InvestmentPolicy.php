<?php

namespace App\Policies;

use App\Models\Investment;
use App\Models\User;

class InvestmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Investment $investment): bool
    {
        return $investment->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Investment $investment): bool
    {
        return $investment->user_id === $user->id;
    }

    public function delete(User $user, Investment $investment): bool
    {
        return $investment->user_id === $user->id;
    }
}
