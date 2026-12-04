<?php

namespace App\Filament\Resources\Agents\RelationManagers;

use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Models\Participation;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipationsHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'participations';

    protected static ?string $title = 'Participações';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('occurrence.project.name')->label('Projeto'),
            TextColumn::make('occurrence.name')->label('Ocorrência')->placeholder('Sem nome'),
            TextColumn::make('participation_date')->label('Data')->date('d/m/Y'),
            TextColumn::make('credit_name')->label('Crédito'),
        ])->recordActions([
            Action::make('abrir')->label('Abrir ocorrência')
                ->url(fn (Participation $record): string => OccurrenceResource::getUrl('view', ['record' => $record->occurrence])),
        ]);
    }
}
