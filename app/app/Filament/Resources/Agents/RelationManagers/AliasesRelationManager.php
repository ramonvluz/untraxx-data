<?php

namespace App\Filament\Resources\Agents\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AliasesRelationManager extends RelationManager
{
    protected static string $relationship = 'aliases';

    protected static ?string $title = 'Outros nomes';

    protected static ?string $modelLabel = 'nome';

    protected static ?string $pluralModelLabel = 'outros nomes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('alias')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255)
                    ->rule(fn ($livewire, ?Model $record) => Rule::unique('agent_aliases', 'alias')
                        ->where('agent_id', $livewire->getOwnerRecord()->getKey())
                        ->ignore($record?->getKey())),
                Textarea::make('notes')->label('Notas'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alias')
            ->columns([
                TextColumn::make('alias')->label('Nome')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()->label('Adicionar nome')->modalHeading('Adicionar nome'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ]);
    }
}
