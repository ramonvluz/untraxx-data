<?php

namespace App\Filament\Resources\MembershipRoles;

use App\Filament\Resources\MembershipRoles\Pages\CreateMembershipRole;
use App\Filament\Resources\MembershipRoles\Pages\EditMembershipRole;
use App\Filament\Resources\MembershipRoles\Pages\ListMembershipRoles;
use App\Filament\Resources\MembershipRoles\Schemas\MembershipRoleForm;
use App\Filament\Resources\MembershipRoles\Tables\MembershipRolesTable;
use App\Models\MembershipRole;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MembershipRoleResource extends Resource
{
    protected static ?string $model = MembershipRole::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Tipos de vínculo institucional';

    protected static ?string $modelLabel = 'Tipo de vínculo institucional';

    protected static ?string $pluralModelLabel = 'Tipos de vínculo institucional';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return MembershipRoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipRolesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipRoles::route('/'),
            'create' => CreateMembershipRole::route('/create'),
            'edit' => EditMembershipRole::route('/{record}/edit'),
        ];
    }
}
