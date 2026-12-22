<?php

    namespace App\Providers;

    use Filament\Facades\Filament;
    use Filament\Forms\Components\RichEditor;
    use Illuminate\Contracts\View\View;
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
            Schema::defaultStringLength(191);
            Relation::morphMap([
                'dv' => \App\Models\DisbursementVoucher::class,
                'lr' => \App\Models\LiquidationReport::class,
                'to' => \App\Models\TravelOrder::class,
            ]);
            Model::unguard();
            Filament::registerRenderHook(
                'body.end',
                fn(): View => view('additional-scripts'),
            );
            // Cloudflare R2 rejects the per-file visibility calls Filament makes by default.
            RichEditor::configureUsing(fn(RichEditor $editor) => $editor
                ->fileAttachmentsVisibility('private')
                ->getUploadedAttachmentUrlUsing(fn($file) => $file ? $editor->getFileAttachmentsDisk()->url($file) : null));

        }
    }
