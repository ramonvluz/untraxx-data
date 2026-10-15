<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable(),
            TextColumn::make('email')->label('E-mail')->searchable(),
            TextColumn::make('role')->label('Papel'),
            IconColumn::make('is_active')->label('Ativo')->boolean(),
        ])->filters([
            SelectFilter::make('role')->label('Papel')->options(['admin' => 'Admin', 'editor' => 'Editor', 'viewer' => 'Viewer']),
        ])->recordActions([EditAction::make()]);
    }
}
