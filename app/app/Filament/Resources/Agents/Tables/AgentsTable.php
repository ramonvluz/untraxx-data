<?php

namespace App\Filament\Resources\Agents\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AgentsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('display_name')->label('Nome público')->searchable()->sortable(),
            TextColumn::make('type.name')->label('Tipo'),
            TextColumn::make('data_status')->label('Curadoria')->formatStateUsing(fn (string $state) => $state === 'verified' ? 'Verificado' : 'Em preenchimento'),
            IconColumn::make('is_active')->label('Ativo')->boolean(),
            TextColumn::make('updated_at')->label('Alterado em')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([
            SelectFilter::make('agent_type_id')->label('Tipo')->relationship('type', 'name'),
            SelectFilter::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado']),
            TernaryFilter::make('is_active')->label('Ativo'),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
