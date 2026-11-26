<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ResourceController as AdminResourceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SavedController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

Route::controller(BrowseController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/map', 'map')->name('map');
    Route::get('/colleges/{college}', 'college')->name('colleges.show');
    Route::get('/degrees', 'degrees')->name('degrees.index');
    Route::get('/degrees/{degree}', 'degree')->name('degrees.show');
    Route::get('/careers', 'careers')->name('careers.index');
    Route::get('/careers/{career}', 'career')->name('careers.show');
    Route::get('/search', 'search')->name('search');
    Route::get('/credits', 'credits')->name('credits');
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/terms', 'terms')->name('terms');
});

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots']);

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:auth');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:auth');
});

Route::middleware('guest')->controller(PasswordResetController::class)->group(function () {
    Route::get('/forgot-password', 'create')->name('password.request');
    Route::post('/forgot-password', 'store')->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password/{token}', 'edit')->name('password.reset');
    Route::post('/reset-password', 'update')->middleware('throttle:auth')->name('password.update');
});

// From reminder emails: signed links that work without signing in
Route::middleware('signed:relative')->controller(UnsubscribeController::class)->group(function () {
    Route::get('/unsubscribe/{user}/{kind}', 'show')->name('unsubscribe');
    Route::post('/unsubscribe/{user}/{kind}', 'store');
});

// Save works signed out too: it parks the pick and sends them to register.
Route::post('/saved/colleges/{college}', [SavedController::class, 'toggleCollege'])->name('saved.colleges.toggle');
Route::post('/saved/degrees/{degree}', [SavedController::class, 'toggleDegree'])->name('saved.degrees.toggle');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/saved/colleges', [SavedController::class, 'colleges'])->name('saved.colleges');
    Route::get('/saved/degrees', [SavedController::class, 'degrees'])->name('saved.degrees');

    Route::get('/plan', [PlanController::class, 'show'])->name('plan');
    Route::put('/plan', [PlanController::class, 'update'])->name('plan.update');
    Route::post('/plan/tasks/{task}', [PlanController::class, 'toggleTask'])->name('plan.tasks.toggle');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/password', [SettingsController::class, 'password'])->middleware('throttle:password-check')->name('settings.password');
    Route::delete('/settings', [SettingsController::class, 'destroy'])->middleware('throttle:password-check')->name('settings.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::controller(AdminResourceController::class)->group(function () {
        Route::get('/{slug}', 'index')->name('index');
        Route::get('/{slug}/create', 'create')->name('create');
        Route::post('/{slug}', 'store')->name('store');
        Route::get('/{slug}/{key}/edit', 'edit')->name('edit');
        Route::put('/{slug}/{key}', 'update')->name('update');
        Route::delete('/{slug}/{key}', 'destroy')->name('destroy');
    });
});

// A mistyped URL still runs the web middleware, so the 404 page knows who's
// signed in. Must stay last.
Route::fallback(fn () => abort(404));
