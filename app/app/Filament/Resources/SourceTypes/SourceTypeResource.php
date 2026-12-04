<?php

namespace App\Filament\Resources\SourceTypes;

use App\Filament\Forms\VocabularyFields;
use App\Filament\Resources\SourceTypes\Pages\CreateSourceType;
use App\Filament\Resources\SourceTypes\Pages\EditSourceType;
use App\Filament\Resources\SourceTypes\Pages\ListSourceTypes;
use App\Models\SourceType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SourceTypeResource extends Resource
{
    protected static ?string $model = SourceType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Tipos de fonte';

    protected static ?string $modelLabel = 'Tipo de fonte';

    protected static ?string $pluralModelLabel = 'Tipos de fonte';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([VocabularyFields::name()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Nome')->searchable()->sortable()])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSourceTypes::route('/'),
            'create' => CreateSourceType::route('/create'),
            'edit' => EditSourceType::route('/{record}/edit'),
        ];
    }
}
