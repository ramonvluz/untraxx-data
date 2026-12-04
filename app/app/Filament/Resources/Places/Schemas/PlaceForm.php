<?php

namespace App\Filament\Resources\Places\Schemas;

use App\Filament\Forms\VocabularyFields;
use App\Models\Place;
use App\Models\PlaceType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class PlaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255)->live(onBlur: true)
                ->helperText(fn (Get $get, ?Model $record): string => filled($get('name')) && Place::query()
                    ->where('name', $get('name'))->when($record, fn ($query) => $query->where('id', '!=', $record->getKey()))->exists()
                    ? 'Já existe um lugar com este nome. Confira antes de continuar.'
                    : 'Nomes iguais são permitidos quando representam lugares distintos.'),
            VocabularyFields::select(Select::make('place_type_id')->label('Tipo')->relationship('type', 'name'), PlaceType::class, 'Novo tipo de lugar'),
            Textarea::make('address')->label('Endereço')->columnSpanFull(),
            TextInput::make('city')->label('Cidade')->maxLength(160),
            TextInput::make('state')->label('Estado')->maxLength(120),
            TextInput::make('country')->label('País')->maxLength(120),
            Select::make('data_status')->label('Status dos dados')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Toggle::make('is_active')->label('Ativo para novos vínculos')->default(true),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
