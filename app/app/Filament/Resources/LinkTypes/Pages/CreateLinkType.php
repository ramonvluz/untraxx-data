<?php

namespace App\Filament\Resources\LinkTypes\Pages;

use App\Filament\Resources\LinkTypes\LinkTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLinkType extends CreateRecord
{
    protected static ?string $title = 'Novo tipo de link';

    protected static string $resource = LinkTypeResource::class;
}
