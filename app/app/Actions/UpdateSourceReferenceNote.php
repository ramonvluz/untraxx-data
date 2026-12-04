<?php

namespace App\Actions;

use App\Models\SourceReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateSourceReferenceNote
{
    public function handle(SourceReference $reference, ?string $note): SourceReference
    {
        Gate::authorize('update', $reference);
        Gate::authorize('update', $reference->sourceable);

        return DB::transaction(function () use ($reference, $note): SourceReference {
            $locked = SourceReference::query()->whereKey($reference->getKey())->lockForUpdate()->firstOrFail();
            $locked->update(['note' => $note]);

            return $locked;
        });
    }
}
