<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Agents\AgentResource;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Sources\SourceResource;
use App\Filament\Support\RecordPresentation;
use App\Models\Agent;
use App\Models\Membership;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use Filament\Widgets\Widget;

class HomeOverview extends Widget
{
    protected string $view = 'filament.widgets.home-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $modules = [
            ['label' => 'Agentes', 'create' => 'Novo agente', 'resource' => AgentResource::class, 'model' => Agent::class],
            ['label' => 'Projetos', 'create' => 'Novo projeto', 'resource' => ProjectResource::class, 'model' => Project::class],
            ['label' => 'Ocorrências', 'create' => 'Nova ocorrência', 'resource' => OccurrenceResource::class, 'model' => Occurrence::class],
            ['label' => 'Lugares', 'create' => 'Novo lugar', 'resource' => PlaceResource::class, 'model' => Place::class],
            ['label' => 'Fontes', 'create' => 'Nova fonte', 'resource' => SourceResource::class, 'model' => Source::class],
        ];
        $drafts = [];
        foreach ($modules as $module) {
            if ($module['model'] !== Source::class) {
                $drafts[] = [
                    'label' => $module['label'],
                    'count' => $module['model']::where('data_status', 'draft')->count(),
                    'url' => $module['resource']::getUrl('index', ['filters' => ['data_status' => ['value' => 'draft']]]),
                ];
            }
        }
        $pending = collect();
        $recent = collect();
        $models = [
            'Agente' => Agent::class, 'Projeto' => Project::class, 'Ocorrência' => Occurrence::class,
            'Lugar' => Place::class, 'Fonte' => Source::class, 'Participação' => Participation::class,
            'Vínculo institucional' => Membership::class, 'Contribuição' => ProjectContribution::class,
        ];
        foreach ($models as $label => $model) {
            $item = fn ($record): array => [
                'label' => $label.': '.RecordPresentation::label($record),
                'url' => RecordPresentation::url($record), 'date' => $record->updated_at,
            ];
            foreach ($model::latest('updated_at')->limit(5)->get() as $record) {
                $recent->push($item($record));
            }
            if ($model !== Source::class) {
                foreach ($model::where('data_status', 'draft')->latest('updated_at')->limit(8)->get() as $record) {
                    $pending->push($item($record));
                }
            }
        }

        return ['modules' => $modules, 'drafts' => $drafts,
            'pending' => $pending->sortByDesc('date')->take(8),
            'recent' => $recent->sortByDesc('date')->take(5)];
    }
}
