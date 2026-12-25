<?php

namespace App\Filament\Employee\Resources\ActivityDesigns;

use App\Enums\ActivityDesignStatus;
use App\Filament\Employee\Resources\ActivityDesigns\Actions\ActivityDesignActions;
use App\Filament\Employee\Resources\ActivityDesigns\Schemas\ActivityDesignForm;
use App\Filament\Employee\Resources\ActivityDesigns\Schemas\ActivityDesignInfolist;
use App\Filament\Employee\Resources\ActivityDesigns\Tables\ActivityDesignsTable;
use App\Models\ActivityDesign;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ActivityDesignResource extends Resource
{
    protected static ?string $model = ActivityDesign::class;

    protected static ?string $pluralModelLabel = 'Draft Activity Designs';

    protected static ?string $navigationLabel = 'Drafts';

    protected static string|\UnitEnum|null $navigationGroup = 'Activity Designs';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('requisitioner_id', Auth::id())
            ->whereIn('status', [ActivityDesignStatus::DRAFT, ActivityDesignStatus::RETURNED]);
    }

    public static function form(Schema $schema): Schema
    {
        return ActivityDesignForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityDesignInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityDesignsTable::configure($table)
            ->recordActions([
                ActivityDesignActions::submit()->button()->outlined(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityDesigns::route('/'),
            'create' => Pages\CreateActivityDesign::route('/create'),
            'view' => Pages\ViewActivityDesign::route('/{record}'),
            'edit' => Pages\EditActivityDesign::route('/{record}/edit'),
        ];
    }
}
