<?php

namespace App\Filament\RelationManagers;

use App\Actions\AttachSourceReference;
use App\Actions\DetachSourceReference;
use App\Actions\UpdateSourceReferenceNote;
use App\Filament\Forms\VocabularyFields;
use App\Filament\Support\RecordPresentation;
use App\Models\Source;
use App\Models\SourceReference;
use App\Models\SourceType;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class SourceReferencesRelationManager extends RelationManager
{
    protected static string $relationship = 'sourceReferences';

    protected static ?string $title = 'Fontes';

    protected static ?string $modelLabel = 'referência de fonte';

    protected static ?string $pluralModelLabel = 'referências de fontes';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('source_id')->label('Fonte')->relationship('source', 'title')
                ->getOptionLabelFromRecordUsing(fn ($record): string => RecordPresentation::label($record))
                ->required()->searchable()->preload()
                ->createOptionModalHeading('Nova fonte')->createOptionAction(fn ($action) => $action->label('Nova fonte'))
                ->createOptionForm([
                    TextInput::make('title')->label('Título')->required()->maxLength(255)->live(onBlur: true)
                        ->helperText(fn (Get $get): string => Source::query()->where('title', $get('title'))->exists()
                            ? 'Já existe uma fonte com este título. Confira antes de criar outra.'
                            : 'Pesquise fontes existentes antes de criar outra.'),
                    VocabularyFields::select(Select::make('source_type_id')->label('Tipo de fonte')->relationship('type', 'name'), SourceType::class, 'Novo tipo de fonte'),
                    Textarea::make('reference')->label('Referência'),
                ])
                ->createOptionUsing(function (array $data): string {
                    Gate::authorize('create', Source::class);

                    return Source::create($data)->getKey();
                }),
            Textarea::make('note')->label('Nota sobre a relação'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('source.title')->label('Fonte')->searchable()->url(fn ($record) => RecordPresentation::url($record->source)),
            TextColumn::make('note')->label('Nota')->limit(80),
            TextColumn::make('created_at')->label('Vinculada em')->dateTime('d/m/Y'),
        ])->headerActions([
            CreateAction::make()->label('Vincular fonte')->modalHeading('Vincular fonte')->using(fn (array $data): SourceReference => app(AttachSourceReference::class)
                ->handle(Source::query()->findOrFail($data['source_id']), $this->getOwnerRecord(), $data['note'] ?? null)),
        ])->recordActions([
            EditAction::make('editNote')->label('Editar nota')->modalHeading('Editar nota da referência')->successNotificationTitle('Nota atualizada')->schema([Textarea::make('note')->label('Nota sobre a relação')])
                ->using(fn (SourceReference $record, array $data) => app(UpdateSourceReferenceNote::class)->handle($record, $data['note'] ?? null)),
            Action::make('desvincular')->label('Desvincular')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->canEditData() ?? false)
                ->action(fn (SourceReference $record) => app(DetachSourceReference::class)->handle($record)),
        ]);
    }
}
