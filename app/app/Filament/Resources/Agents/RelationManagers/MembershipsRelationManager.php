<?php

namespace App\Filament\Resources\Agents\RelationManagers;

use App\Actions\HardDeleteRecord;
use App\Filament\Forms\VocabularyFields;
use App\Filament\Support\DeletionFeedback;
use App\Models\MembershipRole;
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

class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Vínculos institucionais';

    protected static ?string $modelLabel = 'vínculo institucional';

    protected static ?string $pluralModelLabel = 'vínculos institucionais';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            VocabularyFields::select(Select::make('membership_role_id')->label('Vínculo')->relationship('role', 'name')->required(), MembershipRole::class, 'Novo tipo de vínculo institucional'),
            DatePicker::make('start_date')->label('Início'),
            DatePicker::make('end_date')->label('Fim')->afterOrEqual('start_date'),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('notes')->label('Notas'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('role.name')->label('Vínculo'),
            TextColumn::make('start_date')->label('Início')->date('d/m/Y'),
            TextColumn::make('end_date')->label('Fim')->date('d/m/Y'),
            TextColumn::make('data_status')->label('Status dos dados')->formatStateUsing(fn (string $state): string => ['draft' => 'Em preenchimento', 'verified' => 'Verificado'][$state] ?? $state),
        ])->headerActions([CreateAction::make()->label('Adicionar vínculo institucional')->modalHeading('Adicionar vínculo institucional')->disabled(fn (): bool => ! $this->getOwnerRecord()->is_active)->tooltip('Reative o registro para adicionar novos vínculos.')])->recordActions([
            EditAction::make(),
            Action::make('excluir')->label('Excluir vínculo')->modalHeading('Excluir vínculo institucional criado por engano')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn ($record) => DeletionFeedback::run(fn () => app(HardDeleteRecord::class)->handle($record, auth()->user()))),
        ]);
    }
}
