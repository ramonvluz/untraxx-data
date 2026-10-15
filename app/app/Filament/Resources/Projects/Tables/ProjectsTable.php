<?php

namespace App\Filament\Resources\Projects\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
            TextColumn::make('data_status')->label('Curadoria')->formatStateUsing(fn (string $state) => $state === 'verified' ? 'Verificado' : 'Em preenchimento'),
            IconColumn::make('is_active')->label('Ativo')->boolean(),
            TextColumn::make('updated_at')->label('Alterado em')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([
            SelectFilter::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado']),
            TernaryFilter::make('is_active')->label('Ativo'),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
