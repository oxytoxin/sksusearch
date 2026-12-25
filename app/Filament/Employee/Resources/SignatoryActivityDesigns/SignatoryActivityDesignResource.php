<?php

namespace App\Filament\Employee\Resources\SignatoryActivityDesigns;

use App\Enums\ActivityDesignSignatoryStatus;
use App\Enums\ActivityDesignStatus;
use App\Filament\Employee\Resources\ActivityDesigns\Schemas\ActivityDesignInfolist;
use App\Filament\Employee\Resources\ActivityDesigns\Tables\ActivityDesignsTable;
use App\Models\ActivityDesign;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SignatoryActivityDesignResource extends Resource
{
    protected static ?string $model = ActivityDesign::class;

    protected static ?string $pluralModelLabel = 'Activity Designs For Signature';

    protected static ?string $navigationLabel = 'For Signature';

    protected static string|\UnitEnum|null $navigationGroup = 'Activity Designs';

    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', ActivityDesignStatus::IN_APPROVAL)
            ->whereRelation('signatories', 'signatory_id', Auth::id())
            ->whereRelation('signatories', 'activity_design_signatories.status', ActivityDesignSignatoryStatus::IN_APPROVAL);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityDesignInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityDesignsTable::configure($table)
            ->recordActions([
                Action::make('view_approvals')
                    ->url(fn (ActivityDesign $record) => static::getUrl('view', ['record' => $record, 'tab' => 'approvals::tab']))
                    ->outlined()
                    ->button(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getEloquentQuery()->count() ?: null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSignatoryActivityDesigns::route('/'),
            'view' => Pages\ViewSignatoryActivityDesign::route('/{record}'),
        ];
    }
}
