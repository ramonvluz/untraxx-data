<?php

namespace App\Filament\Resources\Sources\Schemas;

use App\Models\Source;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class SourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Título')->required()->maxLength(255)->live(onBlur: true)
                ->helperText(fn (Get $get, ?Model $record): string => filled($get('title')) && Source::query()
                    ->where('title', $get('title'))->when($record, fn ($query) => $query->where('id', '!=', $record->getKey()))->exists()
                    ? 'Já existe uma fonte com este título. Confira antes de continuar.'
                    : 'Confira fontes existentes antes de criar outra.'),
            TextInput::make('source_type')->label('Tipo')->maxLength(160),
            DatePicker::make('source_date')->label('Data completa conhecida')
                ->helperText('Se só o ano for conhecido, deixe a data vazia e registre o ano nas notas.'),
            Textarea::make('reference')->label('Referência')->columnSpanFull(),
            Textarea::make('notes')->label('Notas')->columnSpanFull(),
        ]);
    }
}
