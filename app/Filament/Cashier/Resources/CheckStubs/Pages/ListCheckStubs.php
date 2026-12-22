<?php

namespace App\Filament\Cashier\Resources\CheckStubs\Pages;

use App\Filament\Cashier\Resources\CheckStubs\CheckStubResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCheckStubs extends ListRecords
{
    protected static string $resource = CheckStubResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
