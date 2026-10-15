<?php

namespace App\Filament\Resources\MembershipRoles\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MembershipRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(160)->unique(ignoreRecord: true),
        ]);
    }
}
