<?php

namespace App\Filament\Resources\LinkTypes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LinkTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(160)->unique(ignoreRecord: true),
        ]);
    }
}
