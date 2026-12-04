<?php

namespace App\Filament\Resources\Places\RelationManagers;

use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Models\Occurrence;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OccurrencesRelationManager extends RelationManager
{
    protected static string $relationship = 'occurrences';

    protected static ?string $title = 'Histórico de ocorrências';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('project.name')->label('Projeto'),
            TextColumn::make('name')->label('Ocorrência')->placeholder('Sem nome'),
            TextColumn::make('start_date')->label('Data inicial')->date('d/m/Y'),
        ])->recordActions([
            Action::make('abrir')->label('Abrir')->url(fn (Occurrence $record): string => OccurrenceResource::getUrl('view', ['record' => $record])),
        ]);
    }
}
