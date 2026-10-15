<?php

namespace App\Filament\Resources\Sources\RelationManagers;

use App\Actions\AttachSourceReference;
use App\Actions\DetachSourceReference;
use App\Models\Agent;
use App\Models\Membership;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\SourceReference;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\Relation;

class ReferencesRelationManager extends RelationManager
{
    protected static string $relationship = 'references';

    protected static ?string $title = 'Registros documentados';

    private const LABELS = [
        'agent' => 'Agente', 'project' => 'Projeto', 'occurrence' => 'Ocorrência',
        'participation' => 'Participação', 'membership' => 'Vínculo institucional',
        'project_contribution' => 'Contribuição', 'place' => 'Lugar',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sourceable_type')->label('Tipo de registro')->options(self::LABELS)->required()->live(),
            Select::make('sourceable_id')->label('Registro')->options(fn (Get $get): array => self::targetOptions($get('sourceable_type')))
                ->getSearchResultsUsing(fn (Get $get, ?string $search): array => self::targetOptions($get('sourceable_type'), $search))
                ->getOptionLabelUsing(fn (Get $get, $value): ?string => self::targetOptionLabel($get('sourceable_type'), $value))
                ->required()->searchable(),
            Textarea::make('note')->label('Nota sobre a relação'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('target_type')->label('Tipo')->state(fn (SourceReference $record) => self::LABELS[$record->sourceable_type] ?? 'Desconhecido'),
            TextColumn::make('target_name')->label('Registro')->state(fn (SourceReference $record) => self::targetLabel($record)),
            TextColumn::make('note')->label('Nota')->limit(80),
        ])->headerActions([
            CreateAction::make()->using(function (array $data): SourceReference {
                $type = Relation::getMorphedModel($data['sourceable_type'] ?? '');
                abort_unless($type && isset(self::LABELS[$data['sourceable_type']]), 422);

                return app(AttachSourceReference::class)->handle(
                    $this->getOwnerRecord(),
                    $type::query()->findOrFail($data['sourceable_id']),
                    $data['note'] ?? null,
                );
            }),
        ])->recordActions([
            Action::make('desvincular')->label('Desvincular')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->canEditData() ?? false)
                ->action(fn (SourceReference $record) => app(DetachSourceReference::class)->handle($record)),
        ]);
    }

    private static function targetOptions(?string $type, ?string $search = null): array
    {
        $term = '%'.($search ?? '').'%';

        return match ($type) {
            'agent' => Agent::query()->where('display_name', 'like', $term)->orderBy('display_name')->limit(50)->pluck('display_name', 'id')->all(),
            'project' => Project::query()->where('name', 'like', $term)->orderBy('name')->limit(50)->pluck('name', 'id')->all(),
            'occurrence' => Occurrence::query()->with('project')
                ->where(fn ($query) => $query->where('name', 'like', $term)->orWhereHas('project', fn ($query) => $query->where('name', 'like', $term)))
                ->limit(50)->get()->mapWithKeys(fn ($record) => [$record->id => self::labelForTarget($record)])->all(),
            'participation' => Participation::query()->with('agent', 'occurrence.project')
                ->where(fn ($query) => $query->whereHas('agent', fn ($query) => $query->where('display_name', 'like', $term))
                    ->orWhereHas('occurrence', fn ($query) => $query->where('name', 'like', $term)))
                ->limit(50)->get()->mapWithKeys(fn ($record) => [$record->id => self::labelForTarget($record)])->all(),
            'membership' => Membership::query()->with('agent', 'role')
                ->whereHas('agent', fn ($query) => $query->where('display_name', 'like', $term))
                ->limit(50)->get()->mapWithKeys(fn ($record) => [$record->id => self::labelForTarget($record)])->all(),
            'project_contribution' => ProjectContribution::query()->with('agent', 'project')
                ->where(fn ($query) => $query->whereHas('agent', fn ($query) => $query->where('display_name', 'like', $term))
                    ->orWhereHas('project', fn ($query) => $query->where('name', 'like', $term)))
                ->limit(50)->get()->mapWithKeys(fn ($record) => [$record->id => self::labelForTarget($record)])->all(),
            'place' => Place::query()->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('city', 'like', $term))
                ->orderBy('name')->limit(50)->pluck('name', 'id')->all(),
            default => [],
        };
    }

    private static function targetOptionLabel(?string $type, ?string $id): ?string
    {
        $model = $type ? Relation::getMorphedModel($type) : null;
        $record = $model && $id ? $model::query()->find($id) : null;

        return $record ? self::labelForTarget($record) : null;
    }

    private static function targetLabel(SourceReference $reference): string
    {
        return self::labelForTarget($reference->sourceable);
    }

    private static function labelForTarget($target): string
    {
        return match (true) {
            $target instanceof Agent => $target->display_name,
            $target instanceof Project, $target instanceof Place => $target->name,
            $target instanceof Occurrence => $target->name ?: $target->project->name,
            $target instanceof Participation => $target->agent->display_name.' — '.($target->occurrence->name ?: $target->occurrence->project->name),
            $target instanceof Membership => $target->agent->display_name.' — '.$target->role->name,
            $target instanceof ProjectContribution => $target->agent->display_name.' — '.$target->project->name,
            default => 'Registro indisponível',
        };
    }
}
