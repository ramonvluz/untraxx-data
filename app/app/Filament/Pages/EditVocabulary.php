<?php

namespace App\Filament\Pages;

use App\Actions\DeleteVocabulary;
use App\Filament\Support\DeletionFeedback;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

abstract class EditVocabulary extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('excluir')->label('Excluir valor')->color('danger')->requiresConfirmation()
                    ->modalDescription('Excluir apenas se este valor não estiver em uso.')
                    ->action(function (): void {
                        if (DeletionFeedback::run(fn () => app(DeleteVocabulary::class)->handle($this->record, auth()->user()))) {
                            $this->redirect(static::getResource()::getUrl('index'));
                        }
                    }),
            ])->label('Mais ações')->icon(Heroicon::OutlinedEllipsisHorizontal)->button()->color('gray'),
        ];
    }
}
