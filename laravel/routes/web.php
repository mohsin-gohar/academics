<?php

require __DIR__.'/../routes/auth.php';

use Illuminate\Support\Facades\Route;

// Require authentication; EnforceSession is already installed in the web middleware group.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');

    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('campus')->name('campus.')->group(function () {
        $league = \App\Http\Controllers\Campus\LeagueController::class;
        $labs = \App\Http\Controllers\Campus\LabController::class;
        $jobs = \App\Http\Controllers\Campus\CareerController::class;
        Route::get('league', $league)->name('league');
        Route::get('labs', [$labs, 'index'])->name('labs');
        Route::post('labs', [$labs, 'store'])->name('slots.store');
        Route::post('labs/{slot}/book', [$labs, 'book'])->whereNumber('slot')->name('book');
        Route::delete('labs/{slot}', [$labs, 'cancel'])->whereNumber('slot')->name('cancel');
        Route::get('careers', [$jobs, 'index'])->name('careers');
        Route::put('cv', [$jobs, 'save'])->name('cv');
        Route::post('careers', [$jobs, 'store'])->name('post');
        Route::post('careers/{post}/apply', [$jobs, 'apply'])->whereNumber('post')->name('apply');
        Route::post('careers/{post}/close', [$jobs, 'close'])->whereNumber('post')->name('close');
        Route::get('careers/{post}/applications', [$jobs, 'applications'])->whereNumber('post')->name('applications');
        Route::patch('applications/{application}', [$jobs, 'review'])->whereNumber('application')->name('review');
    });

    // ----- Role workspaces -----
    Route::prefix('principal')->name('principal.')->group(function () {
        Route::get('/', \App\Http\Controllers\Principal\DashboardController::class)->name('dashboard');
        Route::get('/workspace', \App\Http\Controllers\Principal\WorkspaceController::class)->middleware('role:expenses.approve,leave.approve')->name('workspace');
        Route::post('/workspace/decide', [\App\Http\Controllers\Principal\WorkspaceController::class, 'decide'])->middleware('role:expenses.approve,leave.approve')->name('workspace.decide');

        Route::middleware(['role:expenses.manage'])->group(function () {
            Route::get('/expenses', \App\Http\Controllers\Principal\ExpensesController::class)->name('expenses');
            Route::get('/expenses/create', [\App\Http\Controllers\Principal\ExpensesController::class, 'create'])->name('expenses.create');
            Route::post('/expenses', [\App\Http\Controllers\Principal\ExpensesController::class, 'store'])->name('expenses.store');
            Route::get('/expenses/{id}/edit', [\App\Http\Controllers\Principal\ExpensesController::class, 'edit'])->name('expenses.edit');
            Route::put('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'update'])->name('expenses.update');
            Route::post('/expenses/{id}/approve', [\App\Http\Controllers\Principal\ExpensesController::class, 'approve'])->middleware('role:expenses.approve')->name('expenses.approve');
            Route::post('/expenses/{id}/reject', [\App\Http\Controllers\Principal\ExpensesController::class, 'reject'])->middleware('role:expenses.approve')->name('expenses.reject');
            Route::delete('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'destroy'])->name('expenses.destroy');
        });
    });

    Route::prefix('accountant')->name('accountant.')->group(function () {
        Route::get('/', \App\Http\Controllers\Accountant\DashboardController::class)->name('dashboard');
        Route::get('/finance-desk', \App\Http\Controllers\Accountant\FinanceDeskController::class)->middleware('role:fees.manage')->name('finance-desk');
        Route::post('/payment', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'storePayment'])->middleware('role:payments.record')->name('payment.store');

        Route::middleware(['role:fees.manage'])->group(function () {
            Route::get('/fees/create', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'create'])->name('fees.create');
            Route::post('/fees', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'store'])->name('fees.store');
        });
    });

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', \App\Http\Controllers\Hr\DashboardController::class)->name('dashboard');

        Route::middleware(['role:hr.manage'])->group(function () {
            Route::get('/employees', \App\Http\Controllers\Hr\EmployeeController::class)->name('employees');
            Route::get('/employees/create', [\App\Http\Controllers\Hr\EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/employees', [\App\Http\Controllers\Hr\EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{id}/edit', [\App\Http\Controllers\Hr\EmployeeController::class, 'edit'])->name('employees.edit');
            Route::put('/employees/{id}', [\App\Http\Controllers\Hr\EmployeeController::class, 'update'])->name('employees.update');
            Route::delete('/employees/{id}', [\App\Http\Controllers\Hr\EmployeeController::class, 'destroy'])->name('employees.destroy');
        });

        Route::get('/leave', \App\Http\Controllers\Hr\LeaveController::class)->middleware('role:leave.approve')->name('leave');
        Route::post('/leave/decide', [\App\Http\Controllers\Hr\LeaveController::class, 'decide'])->middleware('role:leave.approve')->name('leave.decide');
        Route::get('/payroll', \App\Http\Controllers\Hr\PayrollController::class)->middleware('role:payroll.manage')->name('payroll');
    });

    Route::prefix('library')->name('library.')->group(function () {
        Route::get('/', \App\Http\Controllers\Library\DashboardController::class)->name('dashboard');
        Route::post('/issues/{issue}/return', [\App\Http\Controllers\Library\LibraryIssuesController::class, 'returnBook'])->middleware('role:library.manage')->name('issues.return');
        Route::resource('issues', \App\Http\Controllers\Library\LibraryIssuesController::class)->middleware('role:library.manage');
    });

    Route::prefix('transport')->name('transport.')->group(function () {
        Route::get('/', \App\Http\Controllers\Transport\DashboardController::class)->name('dashboard');
        Route::resource('allocations', \App\Http\Controllers\Transport\TransportAllocationsController::class)->middleware('role:transport.manage');
    });

    Route::prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', \App\Http\Controllers\Teacher\DashboardController::class)->name('dashboard');

        Route::middleware(['role:courses.manage'])->group(function () {
            Route::resource('courses', \App\Http\Controllers\Teacher\CoursesController::class);
            Route::post('/take-attendance', [\App\Http\Controllers\Teacher\DashboardController::class, 'takeAttendance'])->middleware('role:attendance.manage')->name('take-attendance');
            Route::post('/assignment-create', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentCreate'])->middleware('role:courses.manage')->name('assignment-create');
            Route::post('/assignment-submit', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentSubmit'])->middleware('role:courses.manage')->name('assignment-submit');
        });
    });

    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/', \App\Http\Controllers\Student\DashboardController::class)->name('dashboard');
        Route::resource('students', \App\Http\Controllers\Student\StudentsController::class)->middleware('role:students.manage');
    });

    Route::prefix('parent')->name('parent.')->middleware('parent.only')->group(function () {
        Route::get('/', \App\Http\Controllers\Parent\DashboardController::class)->name('dashboard');
        Route::get('/children', [\App\Http\Controllers\Parent\ParentController::class, 'index'])->name('children');
        Route::get('/children/{studentId}', [\App\Http\Controllers\Parent\ParentController::class, 'child'])->name('child');
        Route::get('/attendance', [\App\Http\Controllers\Parent\ParentController::class, 'attendance'])->name('attendance');
        Route::get('/grades', [\App\Http\Controllers\Parent\ParentController::class, 'grades'])->name('grades');
        Route::get('/fees', [\App\Http\Controllers\Parent\ParentController::class, 'fees'])->name('fees');
        Route::get('/leave-requests', [\App\Http\Controllers\Parent\ParentController::class, 'leaveRequests'])->name('leave-requests');
        Route::get('/messages', [\App\Http\Controllers\Parent\ParentController::class, 'messages'])->name('messages');
        Route::post('/messages', [\App\Http\Controllers\Parent\ParentController::class, 'sendMessage'])->name('messages.send');
    });

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Notifications\NotificationsController::class, 'index'])->name('index');
        Route::post('/mark-read/{id}', [\App\Http\Controllers\Notifications\NotificationsController::class, 'markAsRead'])->name('mark-read');
        Route::post('/mark-all-read', [\App\Http\Controllers\Notifications\NotificationsController::class, 'markAllAsRead'])->name('mark-all-read');
    });

    Route::prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SuperAdmin\DashboardController::class)->name('dashboard');
    });

    Route::prefix('school-admin')->name('school-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SchoolAdmin\DashboardController::class)->name('dashboard');
        Route::get('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'index'])->middleware('role:announcements.manage')->name('announcements');
        Route::get('/announcements/create', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'create'])->middleware('role:announcements.manage')->name('announcements.create');
        Route::post('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'store'])->middleware('role:announcements.manage')->name('announcements.store');
    });

    // ----- Academic: Classes & Sections -----
    // School administration permissions apply to academic records.
    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/classes', [\App\Http\Controllers\Academic\ClassesController::class, 'index'])->middleware('role:academic.manage')->name('classes.index');
        Route::get('/sections', [\App\Http\Controllers\Academic\SectionsController::class, 'index'])->middleware('role:academic.manage')->name('sections.index');

        // Write operations require an administrative role (not student/parent).
        Route::middleware(['role:academic.manage'])->group(function () {
            Route::get('/classes/create', [\App\Http\Controllers\Academic\ClassesController::class, 'create'])->name('classes.create');
            Route::post('/classes', [\App\Http\Controllers\Academic\ClassesController::class, 'store'])->name('classes.store');
            Route::get('/classes/{id}/edit', [\App\Http\Controllers\Academic\ClassesController::class, 'edit'])->name('classes.edit');
            Route::put('/classes/{id}', [\App\Http\Controllers\Academic\ClassesController::class, 'update'])->name('classes.update');
            Route::delete('/classes/{id}', [\App\Http\Controllers\Academic\ClassesController::class, 'destroy'])->name('classes.destroy');

            Route::get('/sections/create', [\App\Http\Controllers\Academic\SectionsController::class, 'create'])->name('sections.create');
            Route::post('/sections', [\App\Http\Controllers\Academic\SectionsController::class, 'store'])->name('sections.store');
            Route::get('/sections/{id}/edit', [\App\Http\Controllers\Academic\SectionsController::class, 'edit'])->name('sections.edit');
            Route::put('/sections/{id}', [\App\Http\Controllers\Academic\SectionsController::class, 'update'])->name('sections.update');
            Route::delete('/sections/{id}', [\App\Http\Controllers\Academic\SectionsController::class, 'destroy'])->name('sections.destroy');
        });
    });
});
