<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Pages;

use App\Filament\Employee\Resources\ActivityDesigns\Actions\ActivityDesignActions;
use App\Filament\Employee\Resources\ActivityDesigns\ActivityDesignResource;
use Filament\Resources\Pages\ViewRecord;

class ViewActivityDesign extends ViewRecord
{
    protected static string $resource = ActivityDesignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActivityDesignActions::submit(),
        ];
    }
}
