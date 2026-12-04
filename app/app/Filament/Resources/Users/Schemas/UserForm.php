<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->autocomplete('off')->required()->maxLength(160),
            TextInput::make('email')->label('E-mail')->email()->autocomplete('off')->extraInputAttributes(['data-lpignore' => 'true', 'data-1p-ignore' => 'true'])->required()->unique(ignoreRecord: true),
            TextInput::make('password')->label('Senha')->password()->minLength(12)->helperText(fn (string $operation): string => $operation === 'edit' ? 'Deixe vazia para manter a senha atual. Uma nova senha deve ter pelo menos 12 caracteres.' : 'Use pelo menos 12 caracteres.')->autocomplete('new-password')->extraInputAttributes(['data-lpignore' => 'true', 'data-1p-ignore' => 'true'])->afterStateHydrated(fn (TextInput $component) => $component->state(null))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('role')->label('Papel')->options(User::ROLE_LABELS)->required(),
            Toggle::make('is_active')->label('Conta ativa')->default(true),
        ]);
    }
}
