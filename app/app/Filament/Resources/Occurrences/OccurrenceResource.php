<?php

namespace App\Filament\Resources\Occurrences;

use App\Filament\RelationManagers\LinksRelationManager;
use App\Filament\RelationManagers\SourceReferencesRelationManager;
use App\Filament\Resources\Occurrences\Pages\CreateOccurrence;
use App\Filament\Resources\Occurrences\Pages\EditOccurrence;
use App\Filament\Resources\Occurrences\Pages\ListOccurrences;
use App\Filament\Resources\Occurrences\Pages\ViewOccurrence;
use App\Filament\Resources\Occurrences\RelationManagers\ParticipationsRelationManager;
use App\Filament\Resources\Occurrences\Schemas\OccurrenceForm;
use App\Filament\Resources\Occurrences\Tables\OccurrencesTable;
use App\Models\Occurrence;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OccurrenceResource extends Resource
{
    protected static ?string $model = Occurrence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Ocorrências';

    protected static ?string $modelLabel = 'Ocorrência';

    protected static ?string $pluralModelLabel = 'Ocorrências';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'project.name'];
    }

    public static function form(Schema $schema): Schema
    {
        return OccurrenceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OccurrencesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ParticipationsRelationManager::class,
            LinksRelationManager::class,
            SourceReferencesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOccurrences::route('/'),
            'create' => CreateOccurrence::route('/create'),
            'view' => ViewOccurrence::route('/{record}'),
            'edit' => EditOccurrence::route('/{record}/edit'),
        ];
    }
}
