<?php

namespace App\Filament\Resources\PlaceTypes\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class PlaceTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
