<?php

namespace App\Filament\Pages;

use App\Actions\HardDeleteRecord;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

abstract class EditDomainRecord extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('hardDelete')->label('Excluir registro criado por engano')
                ->color('danger')->requiresConfirmation()
                ->modalDescription('A exclusão física é excepcional. Vínculos históricos e fontes bloqueiam a operação. Para preservar histórico, prefira corrigir ou arquivar.')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(function (): void {
                    app(HardDeleteRecord::class)->handle($this->record, auth()->user());
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }
}
