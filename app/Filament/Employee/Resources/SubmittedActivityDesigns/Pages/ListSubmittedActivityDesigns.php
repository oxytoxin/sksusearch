<?php

namespace App\Filament\Employee\Resources\SubmittedActivityDesigns\Pages;

use App\Filament\Employee\Resources\SubmittedActivityDesigns\SubmittedActivityDesignResource;
use Filament\Resources\Pages\ListRecords;

class ListSubmittedActivityDesigns extends ListRecords
{
    protected static string $resource = SubmittedActivityDesignResource::class;
}
