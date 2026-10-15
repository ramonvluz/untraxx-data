<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuxiliaryPolicy extends DomainPolicy
{
    public function delete(User $user, Model $record): bool
    {
        return $user->canEditData();
    }
}
