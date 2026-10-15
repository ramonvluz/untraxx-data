<?php

namespace App\Filament\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LinksRelationManager extends RelationManager
{
    protected static string $relationship = 'links';

    protected static ?string $title = 'Links externos';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('link_type_id')->label('Tipo')->relationship('linkType', 'name')->required()->searchable()->preload(),
            TextInput::make('url')->label('URL')->url()->required(),
            TextInput::make('label')->label('Rótulo')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('linkType.name')->label('Tipo'),
            TextColumn::make('label')->label('Rótulo'),
            TextColumn::make('url')->label('URL')->url(fn ($record) => $record->url, shouldOpenInNewTab: true)->limit(60),
        ])->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()->requiresConfirmation()]);
    }
}
