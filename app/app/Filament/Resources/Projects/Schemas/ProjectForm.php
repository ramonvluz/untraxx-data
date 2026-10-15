<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Models\Project;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255)->live(onBlur: true)
                ->helperText(fn (Get $get, ?Model $record): string => filled($get('name')) && Project::query()
                    ->where('name', $get('name'))->when($record, fn ($query) => $query->where('id', '!=', $record->getKey()))->exists()
                    ? 'Já existe um projeto com este nome. Confira antes de continuar.'
                    : 'Nomes iguais são permitidos quando representam projetos distintos.'),
            Textarea::make('description')->label('Descrição')->columnSpanFull(),
            Select::make('categories')->label('Categorias')->multiple()->relationship('categories', 'name')->searchable()->preload(),
            Select::make('data_status')->label('Curadoria')->options(['draft' => 'Em preenchimento', 'verified' => 'Verificado'])->required()->default('draft'),
            Toggle::make('is_active')->label('Ativo para novos vínculos')->default(true),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
