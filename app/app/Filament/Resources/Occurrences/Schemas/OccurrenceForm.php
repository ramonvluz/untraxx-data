<?php

namespace App\Filament\Resources\Occurrences\Schemas;

use App\Filament\Forms\VocabularyFields;
use App\Filament\Support\RecordPresentation;
use App\Models\OccurrenceFormat;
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
                ->getOptionLabelFromRecordUsing(fn ($record): string => RecordPresentation::label($record))
                ->required()->searchable()->preload(),
            TextInput::make('name')->label('Nome da ocorrência')->maxLength(255),
            VocabularyFields::select(Select::make('occurrence_format_id')->label('Formato')->relationship('format', 'name'), OccurrenceFormat::class, 'Novo formato de ocorrência'),
            DatePicker::make('start_date')->label('Data inicial'),
            DatePicker::make('end_date')->label('Data final')->afterOrEqual('start_date'),
            TimePicker::make('start_time')->label('Horário inicial')->seconds(false)->timezone('UTC'),
            TimePicker::make('end_time')->label('Horário final')->seconds(false)->timezone('UTC')
                ->rules(fn (Get $get): array => filled($get('start_date')) && $get('start_date') === $get('end_date') && filled($get('start_time'))
                    ? ['after_or_equal:'.$get('start_time')] : [])
                ->validationMessages(['after_or_equal' => 'No mesmo dia, o horário final deve ser igual ou posterior ao inicial. Para atravessar a meia-noite, informe a data final do dia seguinte.'])
                ->helperText('Se a realização atravessar a meia-noite, informe também a data final.'),
            Textarea::make('description')->label('Descrição')->columnSpanFull(),
            Select::make('places')->label('Lugares')->multiple()
                ->relationship('places', 'name', modifyQueryUsing: fn (Builder $query, ?Model $record) => $query->where(fn (Builder $choices) => $choices->where('is_active', true)
                    ->when($record, fn (Builder $choices) => $choices->orWhereIn('places.id', $record->places()->pluck('places.id')))))
                ->getOptionLabelFromRecordUsing(fn ($record): string => RecordPresentation::label($record))
                ->searchable()->preload()
                ->createOptionModalHeading('Novo lugar')->createOptionAction(fn ($action) => $action->label('Novo lugar'))
                ->createOptionForm([
                    TextInput::make('name')->label('Nome')->required()->maxLength(255)->live(onBlur: true)
                        ->helperText(fn (Get $get): string => Place::query()->where('name', $get('name'))->exists()
                            ? 'Já existe um lugar com este nome. Confira antes de criar outro; homônimos são permitidos.'
                            : 'Pesquise lugares existentes antes de criar outro.'),
                    VocabularyFields::select(Select::make('place_type_id')->label('Tipo')->options(fn (): array => PlaceType::query()->orderBy('name')->pluck('name', 'id')->all()), PlaceType::class, 'Novo tipo de lugar'),
                    TextInput::make('city')->label('Cidade')->maxLength(160),
                ])
                ->createOptionUsing(function (array $data): string {
                    Gate::authorize('create', Place::class);

                    return Place::create($data)->getKey();
                }),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
