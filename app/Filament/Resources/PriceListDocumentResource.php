<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceListDocumentResource\Pages;
use App\Models\PriceListDocument;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriceListDocumentResource extends Resource
{
    protected static ?string $model = PriceListDocument::class;

    protected static ?string $recordTitleAttribute = 'description';

    protected static ?string $modelLabel = 'Price List Document';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 38;

    protected static ?string $navigationLabel = 'Price List Document';

    protected static string | \UnitEnum | null $navigationGroup = 'Work & Financial Plan';


    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(1)
                ->schema([
                    TextInput::make('description')->required(),
                ]),
                Grid::make(2)
                ->schema([
                    DatePicker::make('revised_date')->required(),
                    DatePicker::make('effective_date')->required(),
                ]),
                Grid::make(1)
                ->schema([
                FileUpload::make('path')->directory('pricelist-attachments')->preserveFilenames()->required(),
                ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('description')->searchable()->sortable(),
                TextColumn::make('revised_date')->formatStateUsing(fn($record) => Carbon::parse($record->revised_date)->format('F d, Y'))->searchable()->sortable(),
                TextColumn::make('effective_date')->formatStateUsing(fn($record) => Carbon::parse($record->effective_date)->format('F d, Y'))->searchable()->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->color('success'),
                DeleteAction::make()->button(),
            ])
            ->toolbarActions([
                // Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceListDocuments::route('/'),
            'create' => Pages\CreatePriceListDocument::route('/create'),
            'edit' => Pages\EditPriceListDocument::route('/{record}/edit'),
        ];
    }
}
