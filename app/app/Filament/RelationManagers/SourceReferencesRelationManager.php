<?php

namespace App\Filament\RelationManagers;

use App\Actions\AttachSourceReference;
use App\Actions\DetachSourceReference;
use App\Models\Source;
use App\Models\SourceReference;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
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

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('source_id')->label('Fonte')->relationship('source', 'title')
                ->required()->searchable()->preload()
                ->createOptionForm([
                    TextInput::make('title')->label('Título')->required()->maxLength(255)->live(onBlur: true)
                        ->helperText(fn (Get $get): string => Source::query()->where('title', $get('title'))->exists()
                            ? 'Já existe uma fonte com este título. Confira antes de criar outra.'
                            : 'Pesquise fontes existentes antes de criar outra.'),
                    TextInput::make('source_type')->label('Tipo')->maxLength(160),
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
            TextColumn::make('source.title')->label('Fonte')->searchable(),
            TextColumn::make('note')->label('Nota')->limit(80),
            TextColumn::make('created_at')->label('Vinculada em')->dateTime('d/m/Y'),
        ])->headerActions([
            CreateAction::make()->using(fn (array $data): SourceReference => app(AttachSourceReference::class)
                ->handle(Source::query()->findOrFail($data['source_id']), $this->getOwnerRecord(), $data['note'] ?? null)),
        ])->recordActions([
            Action::make('desvincular')->label('Desvincular')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->canEditData() ?? false)
                ->action(fn (SourceReference $record) => app(DetachSourceReference::class)->handle($record)),
        ]);
    }
}
