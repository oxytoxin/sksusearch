<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityDesignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->wrap(),
                TextColumn::make('start_date')->date(),
                TextColumn::make('end_date')->date(),
                TextColumn::make('total_amount')->numeric(2),
                TextColumn::make('status'),
            ]);
    }
}
