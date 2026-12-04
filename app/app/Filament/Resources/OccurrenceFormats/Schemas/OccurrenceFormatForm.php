<?php

namespace App\Filament\Resources\OccurrenceFormats\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class OccurrenceFormatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
