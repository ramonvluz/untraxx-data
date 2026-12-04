<?php

namespace App\Filament\Resources\OccurrenceFormats;

use App\Filament\Resources\OccurrenceFormats\Pages\CreateOccurrenceFormat;
use App\Filament\Resources\OccurrenceFormats\Pages\EditOccurrenceFormat;
use App\Filament\Resources\OccurrenceFormats\Pages\ListOccurrenceFormats;
use App\Filament\Resources\OccurrenceFormats\Schemas\OccurrenceFormatForm;
use App\Filament\Resources\OccurrenceFormats\Tables\OccurrenceFormatsTable;
use App\Models\OccurrenceFormat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OccurrenceFormatResource extends Resource
{
    protected static ?string $model = OccurrenceFormat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|\UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Formatos de ocorrência';

    protected static ?string $modelLabel = 'Formato de ocorrência';

    protected static ?string $pluralModelLabel = 'Formatos de ocorrência';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return OccurrenceFormatForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OccurrenceFormatsTable::configure($table);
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
            'index' => ListOccurrenceFormats::route('/'),
            'create' => CreateOccurrenceFormat::route('/create'),
            'edit' => EditOccurrenceFormat::route('/{record}/edit'),
        ];
    }
}
