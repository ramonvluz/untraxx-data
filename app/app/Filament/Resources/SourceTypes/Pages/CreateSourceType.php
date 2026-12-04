<?php

namespace App\Filament\Resources\SourceTypes\Pages;

use App\Filament\Resources\SourceTypes\SourceTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSourceType extends CreateRecord
{
    protected static ?string $title = 'Novo tipo de fonte';

    protected static string $resource = SourceTypeResource::class;
}
