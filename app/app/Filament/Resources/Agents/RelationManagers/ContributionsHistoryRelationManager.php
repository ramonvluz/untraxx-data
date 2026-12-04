<?php

namespace App\Filament\Resources\Agents\RelationManagers;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ProjectContribution;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContributionsHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'contributions';

    protected static ?string $title = 'Contribuições em projetos';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('project.name')->label('Projeto'),
            TextColumn::make('role.name')->label('Função'),
            TextColumn::make('start_date')->label('Início')->date('d/m/Y'),
            TextColumn::make('end_date')->label('Fim')->date('d/m/Y'),
        ])->recordActions([
            Action::make('abrir')->label('Abrir projeto')
                ->url(fn (ProjectContribution $record): string => ProjectResource::getUrl('view', ['record' => $record->project])),
        ]);
    }
}
