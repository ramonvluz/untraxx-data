<?php

namespace App\Filament\Resources\OccurrenceFormats\Pages;

use App\Filament\Resources\OccurrenceFormats\OccurrenceFormatResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOccurrenceFormats extends ListRecords
{
    protected static string $resource = OccurrenceFormatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo formato de ocorrência'),
        ];
    }
}
