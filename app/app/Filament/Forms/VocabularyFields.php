<?php

namespace App\Filament\Forms;

use App\Models\Vocabulary;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Gate;

class VocabularyFields
{
    public static function name(?string $model = null, bool $ignoreRecord = true): TextInput
    {
        return TextInput::make('name')->label('Nome')->required()->maxLength(160)
            ->mutateStateForValidationUsing(fn (?string $state): string => Vocabulary::normalizeName($state))
            ->dehydrateStateUsing(fn (?string $state): string => Vocabulary::normalizeName($state))
            ->unique(table: $model, ignoreRecord: $ignoreRecord)
            ->validationMessages(['unique' => 'Já existe um valor com este nome. Selecione o cadastro existente.']);
    }

    /** @param class-string<Vocabulary> $model */
    public static function select(Select $select, string $model, string $heading): Select
    {
        return $select->searchable()->preload()->exists(table: $model, column: 'id')
            ->createOptionModalHeading($heading)
            ->createOptionAction(fn (Action $action): Action => $action->label($heading)
                ->authorize(fn (): bool => Gate::allows('create', $model))
                ->visible(fn (): bool => Gate::allows('create', $model)))
            ->createOptionForm([self::name($model, ignoreRecord: false)])
            ->createOptionUsing(function (array $data) use ($model): string {
                Gate::authorize('create', $model);

                return $model::create($data)->getKey();
            });
    }
}
