<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\RecordStatusController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;


Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('overview')
        : redirect()->route('login');
});

Route::get('/dashboard', fn () => redirect()->route('overview'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Every company, driver and vehicle route checks the role's permission
    Route::middleware(\App\Http\Middleware\EnsureRecordPermission::class)->group(function () {
        Route::resource('companies', \App\Http\Controllers\CompanyController::class);
        Route::resource('drivers', \App\Http\Controllers\DriverController::class);
        Route::resource('vehicles', \App\Http\Controllers\VehicleController::class);

        Route::patch('companies/{company}/status', [RecordStatusController::class, 'company'])->name('companies.status');
        Route::patch('drivers/{driver}/status', [RecordStatusController::class, 'driver'])->name('drivers.status');
        Route::patch('vehicles/{vehicle}/status', [RecordStatusController::class, 'vehicle'])->name('vehicles.status');
    });

    // Documents, Milestone 3
    Route::post('companies/{company}/documents', [DocumentController::class, 'storeForCompany'])->name('companies.documents.store');
    Route::post('drivers/{driver}/documents', [DocumentController::class, 'storeForDriver'])->name('drivers.documents.store');
    Route::post('vehicles/{vehicle}/documents', [DocumentController::class, 'storeForVehicle'])->name('vehicles.documents.store');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::patch('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
});
Route::middleware(['auth', 'verified'])->group(function () {
Route::get('/overview', function () {
    $needsAttention = fn ($query) => $query->needsAttention();

    $driverAlerts = \App\Models\Driver::whereHas('documents', $needsAttention)->count();
    $vehicleAlerts = \App\Models\Vehicle::whereHas('documents', $needsAttention)->count();
    $otherAlerts = \App\Models\Company::whereHas('documents', $needsAttention)->count();

    $companiesWithAlerts = \App\Models\Company::where(function ($q) use ($needsAttention) {
        $q->whereHas('documents', $needsAttention)
          ->orWhereHas('drivers.documents', $needsAttention)
          ->orWhereHas('vehicles.documents', $needsAttention);
    })->count();

    return Inertia::render('Portal/Overview', [
        'stats' => [
            'companies' => \App\Models\Company::count(),
            'alerts' => $companiesWithAlerts,
            'drivers' => $driverAlerts,
            'vehicles' => $vehicleAlerts,
            'other' => $otherAlerts,
        ],
        'totals' => [
            'companies' => \App\Models\Company::count(),
            'drivers' => \App\Models\Driver::count(),
            'vehicles' => \App\Models\Vehicle::count(),
        ],
    ]);
})->name('overview');

    // Placeholders so the sidebar links do not 404 before Phase 2
    Route::get('/users', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->hasPermission('users.view'), 403);

        return Inertia::render('Portal/Users');
    })->name('users');
    Route::get('/roles', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->hasPermission('roles.view'), 403);

        return Inertia::render('Portal/Roles');
    })->name('roles');
    // Notifications, Milestone 3
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::patch('/notifications/{alert}/acknowledge', [NotificationController::class, 'acknowledge'])->name('notifications.acknowledge');
    Route::patch('/notifications/{alert}/reopen', [NotificationController::class, 'unacknowledge'])->name('notifications.reopen');
    Route::post('/notifications/acknowledge-all', [NotificationController::class, 'acknowledgeAll'])->name('notifications.acknowledge-all');
});

require __DIR__.'/auth.php';
