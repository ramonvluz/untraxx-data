<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Forms\VocabularyFields;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Models\Occurrence;
use App\Models\OccurrenceFormat;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OccurrencesRelationManager extends RelationManager
{
    protected static string $relationship = 'occurrences';

    protected static ?string $title = 'Ocorrências';

    protected static ?string $modelLabel = 'ocorrência';

    protected static ?string $pluralModelLabel = 'ocorrências';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome da ocorrência')->maxLength(255),
            VocabularyFields::select(Select::make('occurrence_format_id')->label('Formato')->relationship('format', 'name'), OccurrenceFormat::class, 'Novo formato de ocorrência'),
            DatePicker::make('start_date')->label('Data inicial'),
            DatePicker::make('end_date')->label('Data final')->afterOrEqual('start_date'),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('description')->label('Descrição'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Ocorrência')->placeholder('Sem nome'),
            TextColumn::make('start_date')->label('Data inicial')->date('d/m/Y'),
            TextColumn::make('data_status')->label('Status dos dados')->formatStateUsing(fn (string $state): string => ['draft' => 'Em preenchimento', 'verified' => 'Verificado'][$state] ?? $state),
        ])->headerActions([CreateAction::make()->label('Criar ocorrência')->modalHeading('Criar ocorrência')->disabled(fn (): bool => ! $this->getOwnerRecord()->is_active)->tooltip('Reative o registro para adicionar novos vínculos.')])->recordActions([
            Action::make('abrir')->label('Abrir')->url(fn (Occurrence $record): string => OccurrenceResource::getUrl('view', ['record' => $record])),
        ]);
    }
}
