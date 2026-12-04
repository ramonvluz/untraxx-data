<?php

namespace App\Filament\Resources\Occurrences\RelationManagers;

use App\Actions\HardDeleteRecord;
use App\Filament\Forms\AgentSelect;
use App\Filament\Forms\VocabularyFields;
use App\Filament\Support\DeletionFeedback;
use App\Models\Language;
use App\Models\Role;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipationsRelationManager extends RelationManager
{
    protected static string $relationship = 'participations';

    protected static ?string $title = 'Participações';

    protected static ?string $modelLabel = 'participação';

    protected static ?string $pluralModelLabel = 'participações';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            AgentSelect::make(),
            TextInput::make('credit_name')->label('Nome de crédito')->maxLength(255),
            DatePicker::make('participation_date')->label('Data'),
            TimePicker::make('start_time')->label('Horário inicial')->seconds(false)->timezone('UTC'),
            TimePicker::make('end_time')->label('Horário final')->seconds(false)->timezone('UTC'),
            VocabularyFields::select(Select::make('languages')->label('Linguagens')->multiple()->relationship('languages', 'name'), Language::class, 'Nova linguagem'),
            VocabularyFields::select(Select::make('roles')->label('Funções')->multiple()->relationship('roles', 'name'), Role::class, 'Nova função'),
            TextInput::make('program_label')->label('Identificação na programação')->maxLength(255),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Textarea::make('notes')->label('Notas'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('agent.display_name')->label('Agente')->searchable(),
            TextColumn::make('credit_name')->label('Crédito'),
            TextColumn::make('participation_date')->label('Data')->date('d/m/Y'),
            TextColumn::make('languages.name')->label('Linguagens')->badge(),
            TextColumn::make('roles.name')->label('Funções')->badge(),
            TextColumn::make('data_status')->label('Status dos dados')->formatStateUsing(fn (string $state): string => ['draft' => 'Em preenchimento', 'verified' => 'Verificado'][$state] ?? $state),
        ])->headerActions([CreateAction::make()->label('Adicionar participação')->modalHeading('Adicionar participação')])->recordActions([
            EditAction::make(),
            Action::make('excluir')->label('Excluir participação')->modalHeading('Excluir participação criada por engano')->color('danger')->requiresConfirmation()
                ->modalDescription('Excluir esta participação altera o histórico e as consultas derivadas de participação. Suas linguagens e funções serão desvinculadas na mesma operação.')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn ($record) => DeletionFeedback::run(fn () => app(HardDeleteRecord::class)->handle($record, auth()->user()))),
        ]);
    }
}
