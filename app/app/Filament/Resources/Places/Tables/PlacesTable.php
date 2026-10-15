<?php

namespace App\Filament\Resources\Places\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PlacesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
            TextColumn::make('city')->label('Cidade')->searchable(),
            TextColumn::make('type.name')->label('Tipo'),
            TextColumn::make('data_status')->label('Curadoria')->formatStateUsing(fn (string $state) => $state === 'verified' ? 'Verificado' : 'Em preenchimento'),
            IconColumn::make('is_active')->label('Ativo')->boolean(),
        ])->filters([
            SelectFilter::make('place_type_id')->label('Tipo')->relationship('type', 'name'),
            SelectFilter::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado']),
            TernaryFilter::make('is_active')->label('Ativo'),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
