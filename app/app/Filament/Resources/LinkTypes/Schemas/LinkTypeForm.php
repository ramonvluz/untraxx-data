<?php

namespace App\Filament\Resources\LinkTypes\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class LinkTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
