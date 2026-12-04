<?php

namespace App\Filament\Resources\MembershipRoles\Schemas;

use App\Filament\Forms\VocabularyFields;
use Filament\Schemas\Schema;

class MembershipRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::name(),
        ]);
    }
}
