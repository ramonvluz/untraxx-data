<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
