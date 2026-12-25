<?php

namespace App\Filament\Employee\Resources\SubmittedActivityDesigns;

use App\Enums\ActivityDesignStatus;
use App\Filament\Employee\Resources\ActivityDesigns\Schemas\ActivityDesignInfolist;
use App\Filament\Employee\Resources\ActivityDesigns\Tables\ActivityDesignsTable;
use App\Models\ActivityDesign;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SubmittedActivityDesignResource extends Resource
{
    protected static ?string $model = ActivityDesign::class;

    protected static ?string $pluralModelLabel = 'Submitted Activity Designs';

    protected static ?string $navigationLabel = 'Submitted';

    protected static string|\UnitEnum|null $navigationGroup = 'Activity Designs';

    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('requisitioner_id', Auth::id())
            ->whereNot('status', ActivityDesignStatus::DRAFT);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityDesignInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityDesignsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubmittedActivityDesigns::route('/'),
            'view' => Pages\ViewSubmittedActivityDesign::route('/{record}'),
        ];
    }
}
