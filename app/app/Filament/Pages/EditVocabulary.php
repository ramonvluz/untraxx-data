<?php

namespace App\Filament\Pages;

use App\Actions\DeleteVocabulary;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

abstract class EditVocabulary extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('excluir')->label('Excluir valor')->color('danger')->requiresConfirmation()
                ->modalDescription('Excluir apenas se este valor não estiver em uso.')
                ->action(function (): void {
                    app(DeleteVocabulary::class)->handle($this->record, auth()->user());
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }
}
