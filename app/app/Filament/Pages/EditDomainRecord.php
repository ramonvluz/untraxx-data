<?php

namespace App\Filament\Pages;

use App\Actions\HardDeleteRecord;
use App\Filament\Support\DeletionFeedback;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

abstract class EditDomainRecord extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('hardDelete')->label('Excluir registro criado por engano')
                    ->color('danger')->icon(Heroicon::OutlinedTrash)->requiresConfirmation()
                    ->modalSubmitActionLabel('Excluir definitivamente')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->modalDescription('A exclusão física é excepcional. Vínculos históricos e fontes bloqueiam a operação. Para preservar histórico, prefira corrigir ou arquivar.')
                    ->action(function (): void {
                        if (DeletionFeedback::run(fn () => app(HardDeleteRecord::class)->handle($this->record, auth()->user()))) {
                            $this->redirect(static::getResource()::getUrl('index'));
                        }
                    }),
            ])->label('Mais ações')->icon(Heroicon::OutlinedEllipsisHorizontal)->button()->color('gray')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
        ];
    }
}
