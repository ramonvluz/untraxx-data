<?php

namespace App\Filament\Resources\OccurrenceFormats\Pages;

use App\Filament\Resources\OccurrenceFormats\OccurrenceFormatResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOccurrenceFormat extends CreateRecord
{
    protected static ?string $title = 'Novo formato de ocorrência';

    protected static string $resource = OccurrenceFormatResource::class;
}
