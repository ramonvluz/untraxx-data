<?php

namespace App\Filament\Resources\Sources\RelationManagers;

use App\Actions\AttachSourceReference;
use App\Actions\DetachSourceReference;
use App\Actions\UpdateSourceReferenceNote;
use App\Filament\Support\RecordPresentation;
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
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rule;

class ReferencesRelationManager extends RelationManager
{
    protected static string $relationship = 'references';

    protected static ?string $title = 'Registros documentados';

    protected static ?string $modelLabel = 'referência';

    protected static ?string $pluralModelLabel = 'referências';

    private const LABELS = [
        'agent' => 'Agente', 'project' => 'Projeto', 'occurrence' => 'Ocorrência',
        'participation' => 'Participação', 'membership' => 'Vínculo institucional',
        'project_contribution' => 'Contribuição', 'place' => 'Lugar',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sourceable_type')->label('Tipo de registro')->options(self::LABELS)->required()->live()
                ->afterStateUpdated(fn (Set $set) => $set('sourceable_id', null)),
            Select::make('sourceable_id')->label('Registro')
                ->options(fn (Get $get): array => self::targetOptions($get('sourceable_type')))
                ->getSearchResultsUsing(fn (Get $get, ?string $search): array => self::targetOptions($get('sourceable_type'), $search))
                ->getOptionLabelUsing(function (Get $get, $value): ?string {
                    $model = Relation::getMorphedModel($get('sourceable_type') ?? '');

                    return $model && $value ? RecordPresentation::label($model::find($value)) : null;
                })
                ->rules(function (Get $get): array {
                    $model = Relation::getMorphedModel($get('sourceable_type') ?? '');

                    return $model ? [Rule::exists((new $model)->getTable(), 'id')] : ['prohibited'];
                })
                ->disabled(fn (Get $get): bool => blank($get('sourceable_type')))
                ->required()->searchable(),
            Textarea::make('note')->label('Nota sobre a relação'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('target_type')->label('Tipo')->state(fn (SourceReference $record) => self::LABELS[$record->sourceable_type] ?? 'Desconhecido'),
            TextColumn::make('target_name')->label('Registro')->state(fn (SourceReference $record) => RecordPresentation::label($record->sourceable))
                ->url(fn ($record) => RecordPresentation::url($record->sourceable)),
            TextColumn::make('note')->label('Nota')->limit(80),
        ])->headerActions([
            CreateAction::make()->label('Documentar registro')->using(function (array $data): SourceReference {
                $type = Relation::getMorphedModel($data['sourceable_type'] ?? '');
                abort_unless($type && isset(self::LABELS[$data['sourceable_type']]), 422);

                return app(AttachSourceReference::class)->handle($this->getOwnerRecord(), $type::findOrFail($data['sourceable_id']), $data['note'] ?? null);
            }),
        ])->recordActions([
            EditAction::make('editNote')->label('Editar nota')->modalHeading('Editar nota da referência')->successNotificationTitle('Nota atualizada')->schema([Textarea::make('note')->label('Nota sobre a relação')])
                ->using(fn (SourceReference $record, array $data) => app(UpdateSourceReferenceNote::class)->handle($record, $data['note'] ?? null)),
            Action::make('desvincular')->label('Desvincular')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->canEditData() ?? false)
                ->action(fn (SourceReference $record) => app(DetachSourceReference::class)->handle($record)),
        ]);
    }

    private static function targetOptions(?string $type, ?string $search = null): array
    {
        $term = '%'.($search ?? '').'%';
        $query = match ($type) {
            'agent' => Agent::query()->with('type')->where(fn ($q) => $q->where('display_name', 'like', $term)->orWhereHas('aliases', fn ($q) => $q->where('alias', 'like', $term))),
            'project' => Project::query()->where('name', 'like', $term),
            'occurrence' => Occurrence::query()->with('project')->where(fn ($q) => $q->where('name', 'like', $term)->orWhereHas('project', fn ($q) => $q->where('name', 'like', $term))),
            'participation' => Participation::query()->with('agent', 'occurrence.project', 'roles')->where(fn ($q) => $q->whereHas('agent', fn ($q) => $q->where('display_name', 'like', $term))
                ->orWhereHas('occurrence', fn ($q) => $q->where('name', 'like', $term)->orWhereHas('project', fn ($q) => $q->where('name', 'like', $term)))
                ->orWhere('credit_name', 'like', $term)->orWhere('program_label', 'like', $term)),
            'membership' => Membership::query()->with('agent', 'role')->whereHas('agent', fn ($q) => $q->where('display_name', 'like', $term)),
            'project_contribution' => ProjectContribution::query()->with('agent', 'project', 'role')->where(fn ($q) => $q->whereHas('agent', fn ($q) => $q->where('display_name', 'like', $term))
                ->orWhereHas('project', fn ($q) => $q->where('name', 'like', $term))),
            'place' => Place::query()->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('city', 'like', $term)),
            default => null,
        };

        return $query?->orderBy('id')->limit(50)->get()->mapWithKeys(fn ($record) => [$record->id => RecordPresentation::label($record)])->all() ?? [];
    }
}
