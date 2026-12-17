<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModulePlaceholderController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;

Route::redirect('/', '/login');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::view('profile', 'profile')->name('profile');

    Volt::route('users', 'pages.users.index')
        ->middleware('can:users.view')
        ->name('users.index');

    Volt::route('roles', 'pages.roles.index')
        ->middleware('can:roles.view')
        ->name('roles.index');

    Volt::route('products', 'pages.products.index')
        ->middleware('can:setup.products')
        ->name('products.index');

    $builtRoutes = ['dashboard', 'users.index', 'roles.index', 'products.index'];

    foreach (config('modules') as $module) {
        foreach ($module['features'] as $permission => $feature) {
            if (! isset($feature['route']) || in_array($feature['route'], $builtRoutes, true)) {
                continue;
            }

            Route::get(Str::of($feature['route'])->replaceEnd('.index', '')->replace('.', '/'), ModulePlaceholderController::class)
                ->middleware("can:{$permission}")
                ->defaults('module', $module['label'])
                ->defaults('feature', $feature['label'])
                ->name($feature['route']);
        }
    }
});

require __DIR__.'/auth.php';
