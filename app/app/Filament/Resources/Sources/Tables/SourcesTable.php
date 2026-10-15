<?php

namespace App\Filament\Resources\Sources\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Título')->searchable()->sortable(),
            TextColumn::make('source_type')->label('Tipo')->searchable(),
            TextColumn::make('source_date')->label('Data')->date('d/m/Y'),
            TextColumn::make('updated_at')->label('Alterado em')->dateTime('d/m/Y H:i')->sortable(),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
