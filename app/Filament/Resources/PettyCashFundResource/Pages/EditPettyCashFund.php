<?php

namespace App\Filament\Resources\PettyCashFundResource\Pages;

use App\Filament\Resources\PettyCashFundResource;
use Filament\Resources\Pages\EditRecord;

class EditPettyCashFund extends EditRecord
{
    protected static string $resource = PettyCashFundResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
