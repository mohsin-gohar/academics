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
Route::get('/verify-certificate', [\App\Http\Controllers\Academic\CredentialsController::class, 'verifyPublic'])->middleware('throttle:20,1')->name('public.certificate.verify');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
Route::post('/contact', [PublicSiteController::class, 'submitContact'])->middleware(['throttle:5,1', 'turnstile:contact'])->name('public.contact.store');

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
Route::middleware('guest')->group(function () {
    Route::get('/clerk/sign-in', [\App\Http\Controllers\Auth\ClerkAuthenticationController::class, 'page'])->name('clerk.sign-in');
    Route::post('/clerk/exchange', [\App\Http\Controllers\Auth\ClerkAuthenticationController::class, 'exchange'])->middleware('throttle:10,1')->name('clerk.exchange');
});
Route::middleware('auth')->group(function () {
    Route::get('/clerk/connect', [\App\Http\Controllers\Auth\ClerkAuthenticationController::class, 'connectPage'])->name('clerk.connect-page');
    Route::post('/clerk/connect', [\App\Http\Controllers\Auth\ClerkAuthenticationController::class, 'connect'])->middleware('throttle:5,1')->name('clerk.connect');
    Route::post('/clerk/disconnect', [\App\Http\Controllers\Auth\ClerkAuthenticationController::class, 'disconnect'])->middleware('throttle:5,1')->name('clerk.disconnect');
});
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('turnstile:login')->name('login.store');
Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');
Route::get('/register', [RegisterController::class, 'create'])->middleware('guest')->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware(['guest','throttle:5,1','turnstile:register'])->name('register.store');
Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware(['throttle:5,1', 'turnstile:password-recovery'])->name('password.email');
Route::get('/reset-password', fn () => redirect()->route('password.request'));
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->middleware('throttle:15,1')->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.update');
