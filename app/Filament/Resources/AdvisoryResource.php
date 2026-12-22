<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdvisoryResource\Pages;
use App\Models\Advisory;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class AdvisoryResource extends Resource
{
    protected static ?string $model = Advisory::class;

    protected static ?string $modelLabel = 'Advisory';

    protected static ?string $pluralModelLabel = 'Advisories';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Advisories';

    protected static string | \UnitEnum | null $navigationGroup = 'Others';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(1)
                    ->schema([
                        TextInput::make('title')->required()->maxLength(255),
                    ]),
                Grid::make(2)
                    ->schema([
                        DatePicker::make('published_at')
                            ->label('Date Uploaded')
                            ->default(now())
                            ->required(),
                    ]),
                Grid::make(1)
                    ->schema([
                        Textarea::make('description')
                            ->label('Short Description')
                            ->rows(3)
                            ->required()
                            ->maxLength(500),
                        FileUpload::make('file_path')
                            ->label('Advisory PDF')
                            ->disk('public')
                            ->directory('advisories')
                            ->acceptedFileTypes(['application/pdf'])
                            ->preserveFilenames()
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('published_at')
                    ->label('Date Uploaded')
                    ->formatStateUsing(fn ($record) => Carbon::parse($record->published_at)->format('F d, Y'))
                    ->sortable(),
                TextColumn::make('description')->label('Short Description')->limit(60)->wrap(),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                Action::make('view_pdf')
                    ->label('View PDF')
                    ->icon('heroicon-o-eye')
                    ->color('primary')
                    ->url(fn ($record) => Storage::disk('public')->url($record->file_path))
                    ->openUrlInNewTab(),
                EditAction::make()->color('success'),
                DeleteAction::make(),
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
            'index' => Pages\ListAdvisories::route('/'),
            'create' => Pages\CreateAdvisory::route('/create'),
            'edit' => Pages\EditAdvisory::route('/{record}/edit'),
        ];
    }
}
