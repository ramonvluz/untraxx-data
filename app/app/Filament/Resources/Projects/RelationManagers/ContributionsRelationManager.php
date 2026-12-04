<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Actions\HardDeleteRecord;
use App\Filament\Forms\AgentSelect;
use App\Filament\Forms\VocabularyFields;
use App\Filament\Support\DeletionFeedback;
use App\Models\Role;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContributionsRelationManager extends RelationManager
{
    protected static string $relationship = 'contributions';

    protected static ?string $title = 'Contribuições no projeto';

    protected static ?string $modelLabel = 'contribuição';

    protected static ?string $pluralModelLabel = 'contribuições';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            AgentSelect::make(),
            VocabularyFields::select(Select::make('role_id')->label('Função')->relationship('role', 'name'), Role::class, 'Nova função'),
            DatePicker::make('start_date')->label('Início'),
            DatePicker::make('end_date')->label('Fim')->afterOrEqual('start_date'),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('notes')->label('Notas'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('agent.display_name')->label('Agente')->searchable(),
            TextColumn::make('role.name')->label('Função'),
            TextColumn::make('start_date')->label('Início')->date('d/m/Y'),
            TextColumn::make('end_date')->label('Fim')->date('d/m/Y'),
            TextColumn::make('data_status')->label('Status dos dados')->formatStateUsing(fn (string $state): string => ['draft' => 'Em preenchimento', 'verified' => 'Verificado'][$state] ?? $state),
        ])->headerActions([CreateAction::make()->label('Adicionar contribuição')->modalHeading('Adicionar contribuição')->disabled(fn (): bool => ! $this->getOwnerRecord()->is_active)->tooltip('Reative o registro para adicionar novos vínculos.')])->recordActions([
            EditAction::make(),
            Action::make('excluir')->label('Excluir contribuição')->modalHeading('Excluir contribuição criada por engano')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn ($record) => DeletionFeedback::run(fn () => app(HardDeleteRecord::class)->handle($record, auth()->user()))),
        ]);
    }
}
