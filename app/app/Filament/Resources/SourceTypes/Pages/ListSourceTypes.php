<?php

namespace App\Filament\Resources\SourceTypes\Pages;

use App\Filament\Resources\SourceTypes\SourceTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSourceTypes extends ListRecords
{
    protected static string $resource = SourceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo tipo de fonte')];
    }
}
