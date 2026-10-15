<?php

namespace App\Actions;

use App\Models\SourceReference;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DetachSourceReference
{
    public function handle(SourceReference $reference): void
    {
        Gate::authorize('delete', $reference);

        DB::transaction(function () use ($reference): void {
            $type = Relation::getMorphedModel($reference->sourceable_type);

            if (! $type) {
                throw ValidationException::withMessages(['source' => 'Tipo de alvo não permitido.']);
            }

            $target = $type::query()->whereKey($reference->sourceable_id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $target);
            SourceReference::query()->whereKey($reference->getKey())->lockForUpdate()->firstOrFail()->delete();
        });
    }
}
