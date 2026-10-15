<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Agents\AgentResource;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Sources\SourceResource;
use App\Models\Agent;
use App\Models\Occurrence;
use App\Models\Place;
use App\Models\Project;
use App\Models\Source;
use Filament\Widgets\Widget;

class HomeOverview extends Widget
{
    protected string $view = 'filament.widgets.home-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $modules = [
            ['label' => 'Agentes', 'resource' => AgentResource::class, 'model' => Agent::class, 'title' => 'display_name'],
            ['label' => 'Projetos', 'resource' => ProjectResource::class, 'model' => Project::class, 'title' => 'name'],
            ['label' => 'Ocorrências', 'resource' => OccurrenceResource::class, 'model' => Occurrence::class, 'title' => 'name'],
            ['label' => 'Lugares', 'resource' => PlaceResource::class, 'model' => Place::class, 'title' => 'name'],
            ['label' => 'Fontes', 'resource' => SourceResource::class, 'model' => Source::class, 'title' => 'title'],
        ];

        $drafts = [];
        $recent = collect();

        foreach ($modules as $module) {
            $model = $module['model'];

            if ($model !== Source::class) {
                $drafts[$module['label']] = $model::query()->where('data_status', 'draft')->count();
            }

            foreach ($model::query()->latest('updated_at')->limit(3)->get() as $record) {
                $recent->push([
                    'label' => $module['label'].': '.($record->{$module['title']} ?: 'Sem nome'),
                    'url' => $module['resource']::getUrl('view', ['record' => $record]),
                    'date' => $record->updated_at,
                ]);
            }
        }

        return ['modules' => $modules, 'drafts' => $drafts,
            'recent' => $recent->sortByDesc('date')->take(5)->values()];
    }
}
