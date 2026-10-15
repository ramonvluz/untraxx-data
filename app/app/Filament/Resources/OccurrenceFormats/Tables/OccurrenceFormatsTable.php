<?php

namespace App\Filament\Resources\OccurrenceFormats\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OccurrenceFormatsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
        ])->recordActions([EditAction::make()]);
    }
}
