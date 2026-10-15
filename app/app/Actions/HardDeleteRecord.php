<?php

namespace App\Actions;

use App\Models\Agent;
use App\Models\Membership;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use App\Models\SourceReference;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HardDeleteRecord
{
    public function handle(Model $record, User $actor): void
    {
        if (! $actor->isAdmin()) {
            throw new AuthorizationException('Somente Admin pode excluir registros fisicamente.');
        }

        DB::transaction(function () use ($record): void {
            $locked = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if ($locked instanceof Source) {
                $this->ensureEmpty($locked, ['references']);
            } elseif ($locked instanceof User) {
                $this->ensureUserHasNoAuditReferences($locked);
            } else {
                if (SourceReference::query()
                    ->where('sourceable_type', $locked->getMorphClass())
                    ->where('sourceable_id', $locked->getKey())->exists()) {
                    $this->blocked('Há uma fonte vinculada a este registro.');
                }

                $relations = match (true) {
                    $locked instanceof Agent => ['participations', 'memberships', 'contributions', 'aliases', 'languages', 'links'],
                    $locked instanceof Project => ['occurrences', 'contributions', 'categories', 'links'],
                    $locked instanceof Occurrence => ['participations', 'places', 'links'],
                    $locked instanceof Place => ['occurrences'],
                    $locked instanceof Participation => [],
                    $locked instanceof Membership, $locked instanceof ProjectContribution => [],
                    default => throw new AuthorizationException('Tipo de registro não elegível para exclusão.'),
                };

                $this->ensureEmpty($locked, $relations);
            }

            if ($locked instanceof Participation) {
                // Dependências apenas desta participação, com confirmação prévia na UI.
                $locked->languages()->detach();
                $locked->roles()->detach();
            }

            try {
                $locked->delete();
            } catch (QueryException $exception) {
                $this->blocked('O registro possui vínculos e não pode ser excluído.');
            }
        });
    }

    private function ensureEmpty(Model $model, array $relations): void
    {
        foreach ($relations as $relation) {
            if ($model->{$relation}()->exists()) {
                $this->blocked('O registro possui histórico ou vínculos. Remova somente dependências auxiliares por ação individual.');
            }
        }
    }

    private function ensureUserHasNoAuditReferences(User $user): void
    {
        foreach (['agents', 'memberships', 'projects', 'project_contributions',
            'occurrences', 'participations', 'places', 'sources'] as $table) {
            foreach (['created_by', 'updated_by'] as $column) {
                if (DB::table($table)->where($column, $user->getKey())->exists()) {
                    $this->blocked('Este usuário consta na autoria de registros. Inative a conta.');
                }
            }
        }

        if (DB::table('source_references')->where('created_by', $user->getKey())->exists()) {
            $this->blocked('Este usuário consta na autoria de fontes. Inative a conta.');
        }
    }

    private function blocked(string $message): never
    {
        throw ValidationException::withMessages(['delete' => $message]);
    }
}
