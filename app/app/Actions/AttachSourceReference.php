<?php

namespace App\Actions;

use App\Models\Source;
use App\Models\SourceReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttachSourceReference
{
    public function handle(Source $source, Model $target, ?string $note = null): SourceReference
    {
        Gate::authorize('create', SourceReference::class);
        Gate::authorize('update', $target);

        $alias = array_search($target::class, Relation::morphMap(), true);

        if ($alias === false) {
            throw ValidationException::withMessages(['sourceable_type' => 'Tipo de registro não permitido.']);
        }

        return DB::transaction(function () use ($source, $target, $note, $alias): SourceReference {
            // O mesmo lock é usado no hard delete do alvo.
            $lockedTarget = $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            Source::query()->whereKey($source->getKey())->firstOrFail();

            return SourceReference::query()->forceCreate([
                'source_id' => $source->getKey(),
                'sourceable_type' => $alias,
                'sourceable_id' => $lockedTarget->getKey(),
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }
}
