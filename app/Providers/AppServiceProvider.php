<?php

    namespace App\Providers;

    use Filament\Schemas\Components\Fieldset;
    use Filament\Schemas\Components\Grid;
    use Filament\Schemas\Components\Section;
    use Filament\Support\Colors\Color;
    use Filament\Support\Facades\FilamentColor;
    use Filament\Tables\Table;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Database\Eloquent\Relations\Relation;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\ServiceProvider;

    class AppServiceProvider extends ServiceProvider
    {
        /**
         * Register any application services.
         *
         * @return void
         */
        public function register()
        {
        }

        /**
         * Bootstrap any application services.
         *
         * @return void
         */
        public function boot()
        {
            FilamentColor::register([
                'primary' => Color::hex('#0c6600'),
            ]);

            Grid::configureUsing(fn (Grid $grid) => $grid->columnSpanFull());
            Section::configureUsing(fn (Section $section) => $section->columnSpanFull());
            Fieldset::configureUsing(fn (Fieldset $fieldset) => $fieldset->columnSpanFull());
            Table::configureUsing(fn (Table $table) => $table->deferFilters(false)->defaultKeySort(false));

            Schema::defaultStringLength(191);
            Relation::morphMap([
                'dv' => \App\Models\DisbursementVoucher::class,
                'lr' => \App\Models\LiquidationReport::class,
                'to' => \App\Models\TravelOrder::class,
            ]);
            Model::unguard();
        }
    }
