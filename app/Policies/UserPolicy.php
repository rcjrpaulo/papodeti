<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Ninguém apaga a si mesmo.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->isNot($target);
    }
}
