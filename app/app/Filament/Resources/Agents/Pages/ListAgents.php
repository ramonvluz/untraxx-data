<?php

namespace App\Filament\Resources\Agents\Pages;

use App\Filament\Resources\Agents\AgentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAgents extends ListRecords
{
    protected static string $resource = AgentResource::class;

    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'quem_atravessa' => Tab::make('Quem atravessa')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whoCrosses()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
