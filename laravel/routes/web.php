<?php

require __DIR__.'/../routes/auth.php';

use Illuminate\Support\Facades\Route;

// Require authentication + enforced session for all authenticated ERP routes.
Route::middleware(['auth', 'enforce.session'])->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');

    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

    // ----- Role workspaces -----
    Route::prefix('principal')->name('principal.')->group(function () {
        Route::get('/', \App\Http\Controllers\Principal\DashboardController::class)->name('dashboard');
        Route::middleware('role.only:principal')->group(function () {
            Route::get('/workspace', \App\Http\Controllers\Principal\WorkspaceController::class)->name('workspace');
            Route::post('/workspace/decide', [\App\Http\Controllers\Principal\WorkspaceController::class, 'decide'])->name('workspace.decide');
        });

        Route::middleware(['role'])->group(function () {
            Route::get('/expenses', \App\Http\Controllers\Principal\ExpensesController::class)->name('expenses');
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
        Route::get('/', \App\Http\Controllers\Accountant\DashboardController::class)
            ->middleware('role.only:accountant,school_admin,admin,principal')->name('dashboard');
        Route::middleware('role.only:accountant,school_admin,admin,principal')->group(function () {
            Route::get('/finance-desk', \App\Http\Controllers\Accountant\FinanceDeskController::class)->name('finance-desk');
            Route::post('/payment', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'storePayment'])->name('payment.store');
        });

        Route::middleware(['role'])->group(function () {
            Route::get('/fees/create', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'create'])->name('fees.create');
            Route::post('/fees', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'store'])->name('fees.store');
        });
    });

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', \App\Http\Controllers\Hr\DashboardController::class)
            ->middleware('role.only:hr_manager,school_admin,admin,principal')->name('dashboard');

        Route::middleware(['role'])->group(function () {
            Route::get('/employees', \App\Http\Controllers\Hr\EmployeeController::class)->name('employees');
            Route::get('/employees/create', [\App\Http\Controllers\Hr\EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/employees', [\App\Http\Controllers\Hr\EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{id}/edit', [\App\Http\Controllers\Hr\EmployeeController::class, 'edit'])->name('employees.edit');
            Route::put('/employees/{id}', [\App\Http\Controllers\Hr\EmployeeController::class, 'update'])->name('employees.update');
            Route::delete('/employees/{id}', [\App\Http\Controllers\Hr\EmployeeController::class, 'destroy'])->name('employees.destroy');
        });

        Route::middleware('role.only:hr_manager,school_admin,admin,principal')->group(function () {
            Route::get('/leave', \App\Http\Controllers\Hr\LeaveController::class)->name('leave');
            Route::post('/leave/decide', [\App\Http\Controllers\Hr\LeaveController::class, 'decide'])->name('leave.decide');
            Route::get('/payroll', \App\Http\Controllers\Hr\PayrollController::class)->name('payroll');
            // Financial payroll actions re-check the payroll.manage gate
            // server-side (principal can view but not run payroll).
            Route::post('/payroll/salary-structures', [\App\Http\Controllers\Hr\PayrollController::class, 'storeStructure'])->name('payroll.structure');
            Route::post('/payroll/periods', [\App\Http\Controllers\Hr\PayrollController::class, 'generate'])->name('payroll.generate');
            Route::post('/payroll/periods/{id}/pay', [\App\Http\Controllers\Hr\PayrollController::class, 'pay'])->name('payroll.pay');
        });
    });

    Route::prefix('library')->name('library.')->middleware('role.only:librarian,school_admin,admin,principal')->group(function () {
        Route::get('/', \App\Http\Controllers\Library\DashboardController::class)->name('dashboard');
        Route::post('/issues/{issue}/return', [\App\Http\Controllers\Library\LibraryIssuesController::class, 'returnBook'])->name('issues.return');
        Route::resource('issues', \App\Http\Controllers\Library\LibraryIssuesController::class);
    });

    Route::prefix('transport')->name('transport.')->middleware('role.only:transport_manager,school_admin,admin,principal')->group(function () {
        Route::get('/', \App\Http\Controllers\Transport\DashboardController::class)->name('dashboard');
        Route::resource('allocations', \App\Http\Controllers\Transport\TransportAllocationsController::class);
    });

    Route::prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', \App\Http\Controllers\Teacher\DashboardController::class)->name('dashboard');

        Route::middleware(['role'])->group(function () {
            Route::resource('courses', \App\Http\Controllers\Teacher\CoursesController::class);
            Route::post('/take-attendance', [\App\Http\Controllers\Teacher\DashboardController::class, 'takeAttendance'])->name('take-attendance');
            Route::post('/assignment-create', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentCreate'])->name('assignment-create');
            Route::post('/assignment-submit', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentSubmit'])->name('assignment-submit');
        });
    });

    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/', \App\Http\Controllers\Student\DashboardController::class)->name('dashboard');
        Route::resource('students', \App\Http\Controllers\Student\StudentsController::class);
    });

    Route::prefix('parent')->name('parent.')->middleware('role.only:parent')->group(function () {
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

        // Platform school lifecycle management. Server-side double gate:
        // role allowlist plus the platform.manage permission check inside
        // the controller (see SuperAdmin\SchoolsController).
        Route::middleware('role.only:super_admin')->group(function () {
            Route::get('/schools', [\App\Http\Controllers\SuperAdmin\SchoolsController::class, 'index'])->name('schools.index');
            Route::get('/schools/{id}', [\App\Http\Controllers\SuperAdmin\SchoolsController::class, 'show'])->name('schools.show');
            Route::post('/schools/{id}/suspend', [\App\Http\Controllers\SuperAdmin\SchoolsController::class, 'suspend'])->name('schools.suspend');
            Route::post('/schools/{id}/reactivate', [\App\Http\Controllers\SuperAdmin\SchoolsController::class, 'reactivate'])->name('schools.reactivate');
        });
    });

    Route::prefix('school-admin')->name('school-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SchoolAdmin\DashboardController::class)->name('dashboard');
        Route::middleware('role.only:school_admin,admin,principal')->group(function () {
            Route::get('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'index'])->name('announcements');
            Route::get('/announcements/create', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'create'])->name('announcements.create');
            Route::post('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'store'])->name('announcements.store');
        });
    });

    // ----- Staff messaging inbox -----
    Route::prefix('messaging')->name('messaging.')->middleware(['role'])->group(function () {
        Route::get('/', [\App\Http\Controllers\MessagingController::class, 'index'])->name('index');
        Route::post('/send', [\App\Http\Controllers\MessagingController::class, 'send'])->name('send');
        Route::post('/{id}/mark-read', [\App\Http\Controllers\MessagingController::class, 'markRead'])->name('mark-read');
    });

    // ----- Task assignment (staff assign tasks to students) -----
    Route::prefix('tasks')->name('tasks.')->middleware(['role'])->group(function () {
        Route::get('/', [\App\Http\Controllers\TasksController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\TasksController::class, 'store'])->name('store');
        Route::post('/{id}/complete', [\App\Http\Controllers\TasksController::class, 'complete'])->name('complete');
    });

    // ----- Leave intake (any staff member applies for their own leave) -----
    Route::prefix('leave')->name('leave.')->middleware(['role'])->group(function () {
        Route::get('/', [\App\Http\Controllers\LeaveController::class, 'my'])->name('my');
        Route::post('/', [\App\Http\Controllers\LeaveController::class, 'store'])->name('store');
    });

    // ----- Grades: assessments & marks entry (staff with grades.enter) -----
    Route::prefix('grades')->name('academic.grades.')->middleware(['role:grades.enter'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Academic\GradesController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Academic\GradesController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Academic\GradesController::class, 'store'])->name('store');
        Route::get('/{id}/enter', [\App\Http\Controllers\Academic\GradesController::class, 'enter'])->name('enter');
        Route::post('/{id}/enter', [\App\Http\Controllers\Academic\GradesController::class, 'saveMarks'])->name('save-marks');
    });

    // ----- Academic: Classes & Sections -----
    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/subjects', [\App\Http\Controllers\Academic\SubjectsController::class, 'index'])
            ->middleware('role.only:school_admin,admin,principal,teacher')->name('subjects.index');
        Route::middleware('role.only:school_admin,admin,principal')->group(function () {
            Route::get('/subjects/create', [\App\Http\Controllers\Academic\SubjectsController::class, 'create'])->name('subjects.create');
            Route::post('/subjects', [\App\Http\Controllers\Academic\SubjectsController::class, 'store'])->name('subjects.store');
            Route::get('/subjects/{id}/edit', [\App\Http\Controllers\Academic\SubjectsController::class, 'edit'])->whereNumber('id')->name('subjects.edit');
            Route::put('/subjects/{id}', [\App\Http\Controllers\Academic\SubjectsController::class, 'update'])->whereNumber('id')->name('subjects.update');
        });

        // Students and parents are not allowed into the academic administration
        // screens (see AcademicClassesTest / AcademicSectionsTest).
        Route::middleware(['role'])->group(function () {
            Route::get('/classes', [\App\Http\Controllers\Academic\ClassesController::class, 'index'])->name('classes.index');
            Route::get('/sections', [\App\Http\Controllers\Academic\SectionsController::class, 'index'])->name('sections.index');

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
