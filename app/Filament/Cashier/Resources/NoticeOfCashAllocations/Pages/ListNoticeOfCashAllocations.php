<?php

namespace App\Filament\Cashier\Resources\NoticeOfCashAllocations\Pages;

use App\Filament\Cashier\Resources\NoticeOfCashAllocations\NoticeOfCashAllocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNoticeOfCashAllocations extends ListRecords
{
    protected static string $resource = NoticeOfCashAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
