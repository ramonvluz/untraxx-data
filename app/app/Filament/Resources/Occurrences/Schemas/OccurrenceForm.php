<?php

namespace App\Filament\Resources\Occurrences\Schemas;

use App\Models\Place;
use App\Models\PlaceType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class OccurrenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('project_id')->label('Projeto')->relationship('project', 'name', modifyQueryUsing: fn (Builder $query, ?Model $record) => $query->where(fn (Builder $choices) => $choices->where('is_active', true)
                ->when($record?->project_id, fn (Builder $choices, $id) => $choices->orWhereKey($id))))
                ->required()->searchable()->preload(),
            TextInput::make('name')->label('Nome da realização')->maxLength(255),
            Select::make('occurrence_format_id')->label('Formato')->relationship('format', 'name')->searchable()->preload(),
            DatePicker::make('start_date')->label('Data inicial'),
            DatePicker::make('end_date')->label('Data final')->afterOrEqual('start_date'),
            TimePicker::make('start_time')->label('Horário inicial')->seconds(false),
            TimePicker::make('end_time')->label('Horário final')->seconds(false),
            Textarea::make('description')->label('Descrição')->columnSpanFull(),
            Select::make('places')->label('Lugares')->multiple()
                ->relationship('places', 'name', modifyQueryUsing: fn (Builder $query, ?Model $record) => $query->where(fn (Builder $choices) => $choices->where('is_active', true)
                    ->when($record, fn (Builder $choices) => $choices->orWhereIn('places.id', $record->places()->pluck('places.id')))))
                ->searchable()->preload()
                ->createOptionForm([
                    TextInput::make('name')->label('Nome')->required()->maxLength(255)->live(onBlur: true)
                        ->helperText(fn (Get $get): string => Place::query()->where('name', $get('name'))->exists()
                            ? 'Já existe um lugar com este nome. Confira antes de criar outro; homônimos são permitidos.'
                            : 'Pesquise lugares existentes antes de criar outro.'),
                    Select::make('place_type_id')->label('Tipo')->options(fn (): array => PlaceType::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                    TextInput::make('city')->label('Cidade')->maxLength(160),
                ])
                ->createOptionUsing(function (array $data): string {
                    Gate::authorize('create', Place::class);

                    return Place::create($data)->getKey();
                }),
            Select::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
