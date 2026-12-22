<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Pages;

use App\Filament\Employee\Resources\ActivityDesigns\ActivityDesignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListActivityDesigns extends ListRecords
{
    protected static string $resource = ActivityDesignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
