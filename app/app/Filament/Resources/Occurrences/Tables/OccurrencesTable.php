<?php

namespace App\Filament\Resources\Occurrences\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OccurrencesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Ocorrência')->placeholder('Sem nome')->searchable(),
            TextColumn::make('project.name')->label('Projeto')->searchable()->sortable(),
            TextColumn::make('start_date')->label('Data inicial')->date('d/m/Y')->sortable(),
            TextColumn::make('format.name')->label('Formato'),
            TextColumn::make('data_status')->label('Status dos dados')->formatStateUsing(fn (string $state) => $state === 'verified' ? 'Verificado' : 'Em preenchimento'),
        ])->filters([
            SelectFilter::make('occurrence_format_id')->label('Formato')->relationship('format', 'name'),
            SelectFilter::make('project_id')->label('Projeto')->relationship('project', 'name'),
            SelectFilter::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado']),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
