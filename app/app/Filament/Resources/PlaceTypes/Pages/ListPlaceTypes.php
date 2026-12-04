<?php

namespace App\Filament\Resources\PlaceTypes\Pages;

use App\Filament\Resources\PlaceTypes\PlaceTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlaceTypes extends ListRecords
{
    protected static string $resource = PlaceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo tipo de lugar'),
        ];
    }
}
