<?php

namespace App\Filament\Resources\PlaceTypes\Pages;

use App\Filament\Resources\PlaceTypes\PlaceTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlaceType extends CreateRecord
{
    protected static ?string $title = 'Novo tipo de lugar';

    protected static string $resource = PlaceTypeResource::class;
}
