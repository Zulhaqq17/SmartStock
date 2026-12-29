<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockEntryController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductionPlanController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ProductionUseController;
use App\Http\Middleware\EnsureRole;
use App\Http\Controllers\ReportController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

/*
| All URLs of the app live here. One line = one URL:
|   Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
|   (HTTP method, URL, controller + method, a name you use in views: route('inventory.index'))
|
| Add your own routes inside YOUR module's block. Don't reorder other people's blocks.
*/

// Role groups (EnsureRole middleware). 'auth' = must be logged in.
$managerOnly = ['auth', EnsureRole::class.':'.Role::MANAGER];
$managerOrWarehouse = ['auth', EnsureRole::class.':'.Role::MANAGER.','.Role::WAREHOUSE];
$productionOnly = ['auth', EnsureRole::class.':'.Role::PRODUCTION];

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// ---------------- Module 1: Authentication and access ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware($managerOnly)->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->whereNumber('user')->name('users.toggle');
    Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->whereNumber('user')->name('users.reset_password');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// ---------------- Module 6: Dashboard and reports ----------------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
Route::middleware($managerOrWarehouse)->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
});
Route::get('/reports', [ReportController::class, 'index'])->name('reports');
Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

// ---------------- Module 2: Inventory and products ----------------
Route::middleware('auth')->group(function () {
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    // whereNumber stops "/inventory/create" from being read as a product id
    Route::get('/inventory/{product}', [InventoryController::class, 'show'])->whereNumber('product')->name('inventory.show');
});
Route::middleware($managerOrWarehouse)->group(function () {
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{product}/edit', [InventoryController::class, 'edit'])->whereNumber('product')->name('inventory.edit');
    Route::put('/inventory/{product}', [InventoryController::class, 'update'])->whereNumber('product')->name('inventory.update');
    Route::delete('/inventory/{product}', [InventoryController::class, 'destroy'])->whereNumber('product')->name('inventory.destroy');

    // Categories: creates categories.index/create/store/edit/update/destroy
    Route::resource('categories', CategoryController::class)->except(['show']);
});

// ---------------- Module 2 sub-module: recipes and daily production quota (Manager) ----------------
Route::middleware($managerOnly)->group(function () {
    Route::resource('recipes', RecipeController::class)->except(['show']);

    Route::get('/production-plans', [ProductionPlanController::class, 'index'])->name('production_plans.index');
    Route::get('/production-plans/create', [ProductionPlanController::class, 'create'])->name('production_plans.create');
    Route::post('/production-plans', [ProductionPlanController::class, 'store'])->name('production_plans.store');
    Route::get('/production-plans/{plan}', [ProductionPlanController::class, 'show'])->whereNumber('plan')->name('production_plans.show');
    Route::get('/production-plans/{plan}/edit', [ProductionPlanController::class, 'edit'])->whereNumber('plan')->name('production_plans.edit');
    Route::put('/production-plans/{plan}', [ProductionPlanController::class, 'update'])->whereNumber('plan')->name('production_plans.update');
    Route::delete('/production-plans/{plan}', [ProductionPlanController::class, 'destroy'])->whereNumber('plan')->name('production_plans.destroy');
    Route::post('/production-plans/{plan}/entries/{transaction}/correct', [ProductionPlanController::class, 'correct'])->whereNumber(['plan', 'transaction'])->name('production_plans.correct');
});

// ---------------- Module 2 sub-module: Production Worker (today's quota) ----------------
Route::middleware($productionOnly)->group(function () {
    Route::get('/production/today', [ProductionUseController::class, 'today'])->name('production.today');
    Route::post('/production/use', [ProductionUseController::class, 'use'])->name('production.use');
});

// ---------------- Module 3: Stock entry and batches ----------------
Route::middleware($managerOrWarehouse)->group(function () {
    Route::get('/stock-entry', [StockEntryController::class, 'index'])->name('stock_entry.index');
    Route::get('/stock-entry/create', [StockEntryController::class, 'create'])->name('stock_entry.create');
    Route::post('/stock-entry', [StockEntryController::class, 'store'])->name('stock_entry.store');
    Route::get('/stock-entry/import', [StockEntryController::class, 'importForm'])->name('stock_entry.import');
    Route::post('/stock-entry/import', [StockEntryController::class, 'import'])->name('stock_entry.import.store');
    Route::get('/stock-entry/{batch}/edit', [StockEntryController::class, 'edit'])->name('stock_entry.edit');
    Route::put('/stock-entry/{batch}', [StockEntryController::class, 'update'])->name('stock_entry.update');
    Route::patch('/stock-entry/{batch}/deactivate', [StockEntryController::class, 'deactivate'])->name('stock_entry.deactivate');
    Route::patch('/stock-entry/{batch}/reactivate', [StockEntryController::class, 'reactivate'])->name('stock_entry.reactivate');
});

// ---------------- Module 4: Stock movement ----------------
Route::middleware('auth')->group(function () {
    Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock_movement.index');
    Route::get('/stock-movements/create', [StockMovementController::class, 'create'])->name('stock_movement.create');
    Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('stock_movement.store');
});

// ---------------- Module 5: FEFO, expiry and low-stock alerts ----------------
Route::middleware($managerOrWarehouse)->group(function () {
    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/run', [AlertController::class, 'run'])->name('alerts.run');
    Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');
});

