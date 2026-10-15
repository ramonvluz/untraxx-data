<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Models\Occurrence;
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

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome da realização')->maxLength(255),
            Select::make('occurrence_format_id')->label('Formato')->relationship('format', 'name')->preload(),
            DatePicker::make('start_date')->label('Data inicial'),
            DatePicker::make('end_date')->label('Data final')->afterOrEqual('start_date'),
            Select::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('description')->label('Descrição'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Realização')->placeholder('Sem nome'),
            TextColumn::make('start_date')->label('Data inicial')->date('d/m/Y'),
            TextColumn::make('data_status')->label('Curadoria'),
        ])->headerActions([CreateAction::make()])->recordActions([
            Action::make('abrir')->label('Abrir')->url(fn (Occurrence $record): string => OccurrenceResource::getUrl('edit', ['record' => $record])),
        ]);
    }
}
