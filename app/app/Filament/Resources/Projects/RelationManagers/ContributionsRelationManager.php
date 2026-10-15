<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Actions\HardDeleteRecord;
use App\Filament\Forms\AgentSelect;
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

    protected static ?string $title = 'Contribuições contínuas';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            AgentSelect::make(),
            Select::make('role_id')->label('Função')->relationship('role', 'name')->searchable()->preload(),
            DatePicker::make('start_date')->label('Início'),
            DatePicker::make('end_date')->label('Fim')->afterOrEqual('start_date'),
            Select::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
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
            TextColumn::make('data_status')->label('Curadoria'),
        ])->headerActions([CreateAction::make()])->recordActions([
            EditAction::make(),
            Action::make('excluir')->label('Excluir engano')->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn ($record) => app(HardDeleteRecord::class)->handle($record, auth()->user())),
        ]);
    }
}
