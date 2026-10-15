<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\EditDomainRecord;
use App\Filament\Resources\Users\UserResource;

class EditUser extends EditDomainRecord
{
    protected static string $resource = UserResource::class;
}
