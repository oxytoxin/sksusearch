<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Pages;

use App\Filament\Employee\Resources\ActivityDesigns\ActivityDesignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateActivityDesign extends CreateRecord
{
    protected static string $resource = ActivityDesignResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
