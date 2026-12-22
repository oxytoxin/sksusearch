<?php

use App\Http\Livewire\Cashier\CashierDashboard;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'ensure.signature',
])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/dashboard', CashierDashboard::class)->name('dashboard');
});
