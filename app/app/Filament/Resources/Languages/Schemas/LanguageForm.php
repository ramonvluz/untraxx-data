<?php

namespace App\Filament\Resources\Languages\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class LanguageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
