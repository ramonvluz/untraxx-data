<?php

namespace App\Filament\Support;

use App\Filament\Resources\Agents\AgentResource;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Sources\SourceResource;
use App\Models\Agent;
use App\Models\Membership;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use Illuminate\Database\Eloquent\Model;

class RecordPresentation
{
    public static function label(?Model $record): string
    {
        if (! $record) {
            return 'Registro indisponível';
        }

        return match (true) {
            $record instanceof Agent => self::named($record, 'display_name').' — '.$record->type->name,
            $record instanceof Project => self::named($record, 'name'),
            $record instanceof Place => self::named($record, 'name').(filled($record->city) ? ' — '.$record->city : ''),
            $record instanceof Source => self::named($record, 'title').(filled($record->type?->name) ? ' — '.$record->type->name : ''),
            $record instanceof Occurrence => ($record->name ?: 'Ocorrência sem nome').' — '.$record->project->name
                .' — '.($record->start_date?->format('d/m/Y') ?? 'data não informada').self::ordinal($record, ['project_id'], 'ocorrência'),
            $record instanceof Participation => $record->agent->display_name.' — '.($record->occurrence->name ?: $record->occurrence->project->name)
                .' — '.($record->participation_date?->format('d/m/Y') ?? 'data não informada')
                .(filled($record->start_time) ? ' '.$record->start_time : '')
                .(filled($record->program_label) ? ' — '.$record->program_label : '')
                .(filled($record->credit_name) ? ' — crédito: '.$record->credit_name : '')
                .($record->roles->isNotEmpty() ? ' — '.$record->roles->pluck('name')->implode(', ') : '')
                .self::ordinal($record, ['agent_id', 'occurrence_id'], 'participação'),
            $record instanceof Membership => $record->agent->display_name.' — '.$record->role->name.' — '.self::period($record)
                .self::ordinal($record, ['agent_id', 'membership_role_id'], 'vínculo'),
            $record instanceof ProjectContribution => $record->agent->display_name.' — '.$record->project->name
                .($record->role ? ' — '.$record->role->name : '').' — '.self::period($record)
                .self::ordinal($record, ['agent_id', 'project_id'], 'contribuição'),
            default => (string) ($record->name ?? 'Registro'),
        };
    }

    public static function url(?Model $record): ?string
    {
        if (! $record) {
            return null;
        }
        [$resource, $target, $relation] = match (true) {
            $record instanceof Agent => [AgentResource::class, $record, null],
            $record instanceof Project => [ProjectResource::class, $record, null],
            $record instanceof Occurrence => [OccurrenceResource::class, $record, null],
            $record instanceof Place => [PlaceResource::class, $record, null],
            $record instanceof Source => [SourceResource::class, $record, null],
            $record instanceof Participation => [OccurrenceResource::class, $record->occurrence, 0],
            $record instanceof Membership => [AgentResource::class, $record->agent, 1],
            $record instanceof ProjectContribution => [ProjectResource::class, $record->project, 1],
            default => [null, null, null],
        };

        return $resource && $resource::canView($target)
            ? $resource::getUrl('view', array_filter(['record' => $target, 'relation' => $relation], fn ($value) => $value !== null))
            : null;
    }

    private static function named(Model $record, string $attribute): string
    {
        return $record->{$attribute}.self::ordinal($record, [$attribute], 'cadastro');
    }

    private static function ordinal(Model $record, array $fields, string $label): string
    {
        $query = $record->newQuery();
        foreach ($fields as $field) {
            $query->where($field, $record->{$field});
        }
        if ((clone $query)->count() < 2) {
            return '';
        }

        return ' ('.$label.' '.(clone $query)->where('id', '<=', $record->getKey())->count().')';
    }

    private static function period(Model $record): string
    {
        if (! $record->start_date && ! $record->end_date) {
            return 'período não informado';
        }

        return ($record->start_date?->format('d/m/Y') ?? 'início não informado')
            .' a '.($record->end_date?->format('d/m/Y') ?? 'fim não informado');
    }
}
