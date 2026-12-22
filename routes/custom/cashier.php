<?php

use App\Http\Livewire\Cashier\CashierDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'ensure.signature',
])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/dashboard', CashierDashboard::class)->name('dashboard');
});

Route::get('{panel}/{path?}', function (Request $request, string $panel, string $path = 'dashboard') {
    return redirect("/requisitioner/$path".($request->getQueryString() ? '?'.$request->getQueryString() : ''));
})->whereIn('panel', ['cashier', 'employee'])->where('path', '.*');
