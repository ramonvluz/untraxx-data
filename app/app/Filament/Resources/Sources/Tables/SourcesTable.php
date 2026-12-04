<?php

namespace App\Filament\Resources\Sources\Tables;

use Carbon\Carbon;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Título')->searchable()->sortable(),
            TextColumn::make('type.name')->label('Tipo de fonte')->searchable(),
            TextColumn::make('source_date')->label('Data')->date('d/m/Y'),
            TextColumn::make('updated_at')->label('Alterado em')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([
            SelectFilter::make('source_type_id')->label('Tipo de fonte')->relationship('type', 'name')->searchable()->preload(),
            Filter::make('source_date')->label('Período da fonte')
                ->schema([DatePicker::make('from')->label('A partir de'), DatePicker::make('until')->label('Até')->afterOrEqual('from')])
                ->query(fn ($query, array $data) => $query->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('source_date', '>=', $date))->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('source_date', '<=', $date)))
                ->indicateUsing(fn (array $data): array => array_filter([filled($data['from'] ?? null) ? 'Fonte a partir de '.Carbon::parse($data['from'])->format('d/m/Y') : null, filled($data['until'] ?? null) ? 'Fonte até '.Carbon::parse($data['until'])->format('d/m/Y') : null])),
        ])->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
