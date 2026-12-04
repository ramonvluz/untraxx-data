<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class DeletionFeedback
{
    public static function run(callable $operation): bool
    {
        try {
            $operation();
            Notification::make()->title('Registro excluído')->success()->send();

            return true;
        } catch (ValidationException $exception) {
            Notification::make()->title('Exclusão bloqueada')
                ->body(collect($exception->errors())->flatten()->implode(' '))
                ->warning()->persistent()->send();

            return false;
        }
    }
}
