<?php

namespace App\Filament\Forms;

use App\Models\Agent;
use App\Models\AgentType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AgentSelect
{
    public static function make(): Select
    {
        return Select::make('agent_id')->label('Agente')
            ->relationship('agent', 'display_name', modifyQueryUsing: fn (Builder $query, ?Model $record) => $query->where(fn (Builder $choices) => $choices->where('is_active', true)
                ->when($record?->agent_id, fn (Builder $choices, $id) => $choices->orWhereKey($id))))
            ->required()->searchable()->preload()
            ->createOptionForm([
                TextInput::make('display_name')->label('Nome público')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => Agent::query()->where('display_name', $get('display_name'))->exists()
                        ? 'Já existe um agente com este nome. Confira o cadastro antes de continuar; homônimos são permitidos.'
                        : 'Pesquise agentes existentes antes de criar outro.'),
                Select::make('agent_type_id')->label('Tipo')->options(fn (): array => AgentType::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->required()->searchable(),
            ])
            ->createOptionUsing(function (array $data): string {
                Gate::authorize('create', Agent::class);

                return Agent::create($data)->getKey();
            });
    }
}
