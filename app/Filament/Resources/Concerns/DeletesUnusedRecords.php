<?php

namespace App\Filament\Resources\Concerns;

use App\Models\DisbursementVoucher;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait DeletesUnusedRecords
{
    abstract protected static function referenceNames(): array;

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->before(fn (DeleteAction $action, Model $record) => static::cancelIfInUse($action, $record->newCollection([$record])));
    }

    public static function deleteBulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->before(fn (DeleteBulkAction $action, EloquentCollection $records) => static::cancelIfInUse($action, $records));
    }

    private static function cancelIfInUse(DeleteAction|DeleteBulkAction $action, EloquentCollection $records): void
    {
        $usedIds = static::usedIds($records->modelKeys());
        $used = $records->only($usedIds->all());

        if ($used->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Nothing was deleted')
            ->body('Other records still use: '.e($used->map(fn (Model $record) => static::getRecordTitle($record))->join(', ')))
            ->danger()
            ->send();

        $action->cancel();
    }

    private static function usedIds(array $ids): Collection
    {
        return static::idsInColumns($ids)
            ->merge(static::idsInVoucherDetails())
            ->map(fn ($id) => (int) $id)
            ->unique();
    }

    private static function idsInColumns(array $ids): Collection
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', DB::getDatabaseName())
            ->whereIn('column_name', static::referenceNames())
            ->selectRaw('table_name as source_table, column_name as source_column')
            ->get()
            ->flatMap(fn (object $column) => DB::table($column->source_table)
                ->whereIn($column->source_column, $ids)
                ->distinct()
                ->pluck($column->source_column));
    }

    private static function idsInVoucherDetails(): Collection
    {
        return collect(static::referenceNames())->flatMap(fn (string $key) => DisbursementVoucher::query()
            ->where('other_details', 'like', '%"'.$key.'"%')
            ->pluck('other_details')
            ->flatMap(fn (array $details) => data_get($details, "details.*.$key", [])));
    }
}
