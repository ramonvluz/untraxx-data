<?php

namespace App\Filament\Resources\Agents\Schemas;

use App\Filament\Forms\VocabularyFields;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Language;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class AgentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('display_name')->label('Nome público')->required()->maxLength(255)->live(onBlur: true)
                ->helperText(fn (Get $get, ?Model $record): string => filled($get('display_name')) && Agent::query()
                    ->where('display_name', $get('display_name'))
                    ->when($record, fn ($query) => $query->where('id', '!=', $record->getKey()))->exists()
                    ? 'Já existe um agente com este nome. Confira o cadastro; homônimos são permitidos.'
                    : 'Confira nomes existentes antes de criar outro agente.'),
            VocabularyFields::select(Select::make('agent_type_id')->label('Tipo')->relationship('type', 'name')->required(), AgentType::class, 'Novo tipo de agente'),
            Textarea::make('bio')->label('Biografia')->columnSpanFull(),
            VocabularyFields::select(Select::make('languages')->label('Linguagens')->multiple()->relationship('languages', 'name'), Language::class, 'Nova linguagem'),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Toggle::make('is_active')->label('Ativo para novos vínculos')->default(true),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
