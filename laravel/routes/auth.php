<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

// Public SaaS Marketing & Multi-School Directory Routes
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/schools', [PublicSiteController::class, 'directory'])->name('schools.directory');
Route::get('/school/{identifier}', [PublicSiteController::class, 'school'])->name('school.portal');
Route::get('/events', [PublicSiteController::class, 'events'])->name('public.events');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
// The controller owns the stricter per-IP limit and field-level error response.
Route::post('/contact', [PublicSiteController::class, 'submitContact'])->name('public.contact.store');

// Legacy PHP URL compatibility aliases so existing bookmarks continue working seamlessly
Route::get('/index.php', fn () => redirect()->route('home'));
Route::get('/public/index.php', [PublicSiteController::class, 'directory']);
Route::get('/public/school.php', [PublicSiteController::class, 'school']);
Route::get('/public/school_events.php', [PublicSiteController::class, 'events']);
Route::get('/public_events.php', [PublicSiteController::class, 'events']);
Route::get('/contact.php', [PublicSiteController::class, 'contact']);
Route::get('/register.php', fn () => redirect()->route('register'));
Route::get('/auth/login.php', fn () => redirect()->route('login'));
Route::get('/login.php', fn () => redirect()->route('login'));
Route::get('/dashboard.php', fn () => redirect()->route('dashboard'));

// Authentication routes
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');
Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('throttle:register')->name('register.store');
Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
    ->middleware('throttle:password-email')->name('password.email');
Route::get('/reset-password', fn () => redirect()->route('password.request'));
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])
    ->middleware('throttle:password-reset')->name('password.update');
