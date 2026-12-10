<?php

require __DIR__.'/../routes/auth.php';

use Illuminate\Support\Facades\Route;

// Require authentication + enforced session for all authenticated routes.
Route::middleware(['auth', 'enforce.session'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    })->name('home');

    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)
        ->name('dashboard');

    // ----- Role workspaces -----
    Route::prefix('principal')->name('principal.')->group(function () {
        Route::get('/', \App\Http\Controllers\Principal\DashboardController::class)->name('dashboard');
        Route::get('/workspace', \App\Http\Controllers\Principal\WorkspaceController::class)->name('workspace');
        Route::post('/workspace/decide', \App\Http\Controllers\Principal\WorkspaceController::class . '@decide')->name('workspace.decide');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::get('/expenses', \App\Http\Controllers\Principal\ExpensesController::class . '@__invoke')->name('expenses');
            Route::get('/expenses/create', [\App\Http\Controllers\Principal\ExpensesController::class, 'create'])->name('expenses.create');
            Route::post('/expenses', [\App\Http\Controllers\Principal\ExpensesController::class, 'store'])->name('expenses.store');
            Route::get('/expenses/{id}/edit', [\App\Http\Controllers\Principal\ExpensesController::class, 'edit'])->name('expenses.edit');
            Route::put('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'update'])->name('expenses.update');
            Route::post('/expenses/{id}/approve', [\App\Http\Controllers\Principal\ExpensesController::class, 'approve'])->name('expenses.approve');
            Route::post('/expenses/{id}/reject', [\App\Http\Controllers\Principal\ExpensesController::class, 'reject'])->name('expenses.reject');
            Route::delete('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'destroy'])->name('expenses.destroy');
        });
    });

    Route::prefix('accountant')->name('accountant.')->group(function () {
        Route::get('/', \App\Http\Controllers\Accountant\DashboardController::class)->name('dashboard');
        Route::get('/finance-desk', \App\Http\Controllers\Accountant\FinanceDeskController::class)->name('finance-desk');
        Route::post('/payment', \App\Http\Controllers\Accountant\FinanceDeskController::class . '@storePayment')->name('payment.store');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::get('/fees/create', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'create'])->name('fees.create');
            Route::post('/fees', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'store'])->name('fees.store');
        });
    });

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', \App\Http\Controllers\Hr\DashboardController::class)->name('dashboard');
        Route::get('/employees', \App\Http\Controllers\Hr\EmployeeController::class)->name('employees');
        Route::get('/leave', \App\Http\Controllers\Hr\LeaveController::class)->name('leave');
        Route::post('/leave/decide', \App\Http\Controllers\Hr\LeaveController::class . '@decide')->name('leave.decide');
        Route::get('/payroll', \App\Http\Controllers\Hr\PayrollController::class)->name('payroll');
    });

    Route::prefix('library')->name('library.')->group(function () {
        Route::get('/', \App\Http\Controllers\Library\DashboardController::class)->name('dashboard');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::resource('issues', \App\Http\Controllers\Library\LibraryIssuesController::class);
        });
    });

    Route::prefix('transport')->name('transport.')->group(function () {
        Route::get('/', \App\Http\Controllers\Transport\DashboardController::class)->name('dashboard');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::resource('allocations', \App\Http\Controllers\Transport\TransportAllocationsController::class);
        });
    });

    Route::prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', \App\Http\Controllers\Teacher\DashboardController::class)->name('dashboard');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::resource('courses', \App\Http\Controllers\Teacher\CoursesController::class);
        });
    });

    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/', \App\Http\Controllers\Student\DashboardController::class)->name('dashboard');

        Route::middleware(['auth', 'enforce.session'])->group(function () {
            Route::resource('students', \App\Http\Controllers\Student\StudentsController::class);
        });
    });

    Route::prefix('parent')->name('parent.')->group(function () {
        Route::get('/', \App\Http\Controllers\Parent\DashboardController::class)->name('dashboard');
    });

    Route::prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SuperAdmin\DashboardController::class)->name('dashboard');
    });

    Route::prefix('school-admin')->name('school-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SchoolAdmin\DashboardController::class)->name('dashboard');
    });
});
