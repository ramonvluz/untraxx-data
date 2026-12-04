<?php

namespace App\Filament\Resources\MembershipRoles\Pages;

use App\Filament\Resources\MembershipRoles\MembershipRoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMembershipRole extends CreateRecord
{
    protected static ?string $title = 'Novo tipo de vínculo institucional';

    protected static string $resource = MembershipRoleResource::class;
}
