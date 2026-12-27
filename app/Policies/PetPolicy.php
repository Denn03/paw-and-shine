<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function view(User $user, Pet $pet): bool
    {
        return $user->isAdmin() || $user->id === $pet->user_id;
    }

    public function update(User $user, Pet $pet): bool
    {
        return $user->role === 'customer' && $user->id === $pet->user_id;
    }

    public function delete(User $user, Pet $pet): bool
    {
        return $this->update($user, $pet);
    }
}
