<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteVocabulary
{
    public function handle(Model $record, User $actor): void
    {
        if (! $actor->isAdmin()) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($record): void {
            $locked = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            try {
                $locked->delete();
            } catch (QueryException $exception) {
                throw ValidationException::withMessages([
                    'delete' => 'Este valor já está em uso e não pode ser excluído.',
                ]);
            }
        });
    }
}
