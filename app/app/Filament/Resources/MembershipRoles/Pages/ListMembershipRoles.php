<?php

namespace App\Filament\Resources\MembershipRoles\Pages;

use App\Filament\Resources\MembershipRoles\MembershipRoleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembershipRoles extends ListRecords
{
    protected static string $resource = MembershipRoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo tipo de vínculo institucional'),
        ];
    }
}
