<?php

namespace App\Filament\Resources\AgentTypes\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class AgentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
