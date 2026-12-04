<?php

namespace App\Filament\Resources\PlaceTypes;

use App\Filament\Resources\PlaceTypes\Pages\CreatePlaceType;
use App\Filament\Resources\PlaceTypes\Pages\EditPlaceType;
use App\Filament\Resources\PlaceTypes\Pages\ListPlaceTypes;
use App\Filament\Resources\PlaceTypes\Schemas\PlaceTypeForm;
use App\Filament\Resources\PlaceTypes\Tables\PlaceTypesTable;
use App\Models\PlaceType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlaceTypeResource extends Resource
{
    protected static ?string $model = PlaceType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Tipos de lugar';

    protected static ?string $modelLabel = 'Tipo de lugar';

    protected static ?string $pluralModelLabel = 'Tipos de lugar';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return PlaceTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlaceTypesTable::configure($table);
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
            'index' => ListPlaceTypes::route('/'),
            'create' => CreatePlaceType::route('/create'),
            'edit' => EditPlaceType::route('/{record}/edit'),
        ];
    }
}
