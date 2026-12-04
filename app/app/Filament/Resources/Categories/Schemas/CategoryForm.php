<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
