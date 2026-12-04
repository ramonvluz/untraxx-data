<?php

namespace App\Filament\Resources\Agents;

use App\Filament\RelationManagers\LinksRelationManager;
use App\Filament\RelationManagers\SourceReferencesRelationManager;
use App\Filament\Resources\Agents\Pages\CreateAgent;
use App\Filament\Resources\Agents\Pages\EditAgent;
use App\Filament\Resources\Agents\Pages\ListAgents;
use App\Filament\Resources\Agents\Pages\ViewAgent;
use App\Filament\Resources\Agents\RelationManagers\AliasesRelationManager;
use App\Filament\Resources\Agents\RelationManagers\ContributionsHistoryRelationManager;
use App\Filament\Resources\Agents\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Agents\RelationManagers\ParticipationsHistoryRelationManager;
use App\Filament\Resources\Agents\Schemas\AgentForm;
use App\Filament\Resources\Agents\Tables\AgentsTable;
use App\Filament\Support\RecordPresentation;
use App\Models\Agent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AgentResource extends Resource
{
    protected static ?string $model = Agent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Agentes';

    protected static ?string $modelLabel = 'Agente';

    protected static ?string $pluralModelLabel = 'Agentes';

    protected static ?string $recordTitleAttribute = 'display_name';

    protected static ?int $navigationSort = 1;

    public static function getGloballySearchableAttributes(): array
    {
        return ['display_name', 'aliases.alias'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return RecordPresentation::label($record);
    }

    public static function form(Schema $schema): Schema
    {
        return AgentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AliasesRelationManager::class,
            MembershipsRelationManager::class,
            ParticipationsHistoryRelationManager::class,
            ContributionsHistoryRelationManager::class,
            LinksRelationManager::class,
            SourceReferencesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgents::route('/'),
            'create' => CreateAgent::route('/create'),
            'view' => ViewAgent::route('/{record}'),
            'edit' => EditAgent::route('/{record}/edit'),
        ];
    }
}
