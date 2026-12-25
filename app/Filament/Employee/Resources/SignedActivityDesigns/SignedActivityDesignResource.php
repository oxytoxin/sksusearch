<?php

namespace App\Filament\Employee\Resources\SignedActivityDesigns;

use App\Enums\ActivityDesignSignatoryStatus;
use App\Filament\Employee\Resources\ActivityDesigns\Schemas\ActivityDesignInfolist;
use App\Filament\Employee\Resources\ActivityDesigns\Tables\ActivityDesignsTable;
use App\Models\ActivityDesign;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SignedActivityDesignResource extends Resource
{
    protected static ?string $model = ActivityDesign::class;

    protected static ?string $pluralModelLabel = 'Signed Activity Designs';

    protected static ?string $navigationLabel = 'Signed';

    protected static string|\UnitEnum|null $navigationGroup = 'Activity Designs';

    protected static ?int $navigationSort = 40;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('signatories', fn (Builder $query) => $query
                ->where('signatory_id', Auth::id())
                ->where('activity_design_signatories.status', ActivityDesignSignatoryStatus::APPROVED));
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
            'index' => Pages\ListSignedActivityDesigns::route('/'),
            'view' => Pages\ViewSignedActivityDesign::route('/{record}'),
        ];
    }
}
