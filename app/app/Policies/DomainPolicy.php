<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DomainPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Model $record): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->canEditData();
    }

    public function update(User $user, Model $record): bool
    {
        return $user->canEditData();
    }

    // Exclusão de entidades históricas só por ações controladas e transacionais.
    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
