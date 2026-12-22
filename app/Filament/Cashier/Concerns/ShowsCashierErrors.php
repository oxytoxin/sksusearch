<?php

namespace App\Filament\Cashier\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

trait ShowsCashierErrors
{
    protected function showCashierErrors(Closure $post): mixed
    {
        try {
            return $post();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Nothing was posted.')
                ->body(implode("\n", Arr::flatten($exception->errors())))
                ->danger()
                ->send();

            throw ValidationException::withMessages(Arr::prependKeysWith($exception->errors(), $this->form->getStatePath().'.'));
        }
    }
}
