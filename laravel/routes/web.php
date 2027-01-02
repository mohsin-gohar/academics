<?php

require __DIR__.'/../routes/auth.php';

use Illuminate\Support\Facades\Route;

// Require authentication; EnforceSession is already installed in the web middleware group.
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');
    Route::prefix('messages')->name('messages.')->controller(\App\Http\Controllers\Messages\MessagesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/read-all', 'markAllRead')->name('read-all');
        Route::post('/{id}/read', 'markRead')->whereNumber('id')->name('read');
    });

    Route::prefix('school-groups')->name('school-groups.')->controller(\App\Http\Controllers\SchoolGroups\SchoolGroupController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}/branches', 'attachBranch')->whereNumber('id')->name('branches.attach');
        Route::post('/{id}/managers', 'grantManager')->whereNumber('id')->name('managers.grant');
        Route::delete('/{id}/managers/{manager}', 'revokeManager')->whereNumber('id')->whereNumber('manager')->name('managers.revoke');
    });

    Route::get('/campus-alerts', [\App\Http\Controllers\SchoolAdmin\EmergencyAlertsController::class, 'index'])->name('campus-alerts.index');
    Route::post('/campus-alerts', [\App\Http\Controllers\SchoolAdmin\EmergencyAlertsController::class, 'store'])->middleware('role:announcements.manage')->name('campus-alerts.store');
    Route::post('/campus-alerts/{id}/revoke', [\App\Http\Controllers\SchoolAdmin\EmergencyAlertsController::class, 'revoke'])->whereNumber('id')->middleware('role:announcements.manage')->name('campus-alerts.revoke');
    Route::get('/timetable', [\App\Http\Controllers\Academic\TimetableController::class, 'index'])->name('timetable.index');
    Route::post('/timetable', [\App\Http\Controllers\Academic\TimetableController::class, 'store'])->middleware('role:academic.manage')->name('timetable.store');
    Route::post('/timetable/{id}/cancel', [\App\Http\Controllers\Academic\TimetableController::class, 'cancel'])->whereNumber('id')->middleware('role:academic.manage')->name('timetable.cancel');
    Route::get('/course-attendance', [\App\Http\Controllers\Academic\CourseAttendanceController::class, 'index'])->name('course-attendance.index');
    Route::post('/course-attendance', [\App\Http\Controllers\Academic\CourseAttendanceController::class, 'store'])->name('course-attendance.store');
    Route::prefix('credentials')->name('credentials.')->controller(\App\Http\Controllers\Academic\CredentialsController::class)->group(function () {
        Route::get('/transcript/{studentId?}', 'transcript')->whereNumber('studentId')->name('transcript');
        Route::get('/id-card/{studentId?}', 'idCard')->whereNumber('studentId')->name('id-card');
        Route::get('/certificates', 'certificates')->name('certificates.index');
        Route::post('/certificates', 'storeCertificate')->name('certificates.store');
        Route::post('/certificates/{id}/revoke', 'revokeCertificate')->whereNumber('id')->name('certificates.revoke');
        Route::get('/certificates/{id}/print', 'printCertificate')->whereNumber('id')->name('certificates.print');
    });
    Route::prefix('curriculum')->name('curriculum.')->controller(\App\Http\Controllers\Academic\CurriculumController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{courseId}/resources','resource')->whereNumber('courseId')->name('resource');
        Route::post('/{courseId}/resources/{id}/archive','archiveResource')->whereNumber('courseId')->whereNumber('id')->name('resource.archive');
        Route::post('/{courseId}/topics','add')->whereNumber('courseId')->name('add');
        Route::post('/{courseId}/topics/{id}/deliver','deliver')->whereNumber('courseId')->whereNumber('id')->name('deliver');
        Route::post('/{courseId}/topics/{id}/archive','archive')->whereNumber('courseId')->whereNumber('id')->name('archive');
    });
    Route::prefix('campus-activities')->name('campus-activities.')->controller(\App\Http\Controllers\Academic\CampusActivitiesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'create')->name('create');
        Route::post('/{id}/reserve','reserve')->whereNumber('id')->name('reserve');
        Route::post('/{id}/release','release')->whereNumber('id')->name('release');
        Route::post('/{id}/bookings/{bookingId}/release','releaseDeparted')->whereNumber('id')->whereNumber('bookingId')->name('release-departed');
        Route::post('/{id}/cancel','cancel')->whereNumber('id')->name('cancel');
        Route::get('/{id}/roster','roster')->whereNumber('id')->name('roster');
    });
    Route::get('/student/fees',[\App\Http\Controllers\Finance\PortalFeesController::class,'statement'])->name('student.fees');
    Route::get('/accountant/ledger',[\App\Http\Controllers\Finance\PortalFeesController::class,'statement'])->middleware('role:fees.manage')->name('accountant.ledger');
    Route::get('/fee-documents/invoices/{id}',[\App\Http\Controllers\Finance\PortalFeesController::class,'voucher'])->whereNumber('id')->name('fee-documents.voucher');
    Route::get('/fee-documents/receipts/{id}',[\App\Http\Controllers\Finance\PortalFeesController::class,'receipt'])->whereNumber('id')->name('fee-documents.receipt');
    Route::prefix('recognition')->name('recognition.')->controller(\App\Http\Controllers\Academic\RecognitionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/badges','create')->name('create');
        Route::post('/awards','award')->name('award');
        Route::post('/awards/{id}/revoke','revoke')->whereNumber('id')->name('revoke');
        Route::post('/settings','settings')->name('settings');
    });
    Route::prefix('career')->name('career.')->controller(\App\Http\Controllers\Academic\CareerPortalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/cv','cv')->name('cv');
        Route::post('/settings','settings')->name('settings');
        Route::post('/profile','profile')->name('profile');
        Route::post('/opportunities','create')->name('create');
        Route::post('/opportunities/{id}/close','close')->whereNumber('id')->name('close');
        Route::post('/opportunities/{id}/apply','apply')->whereNumber('id')->name('apply');
        Route::post('/applications/{id}/withdraw','withdraw')->whereNumber('id')->name('withdraw');
        Route::post('/applications/{id}/decide','decide')->whereNumber('id')->name('decide');
    });
    Route::get('/campus-targets',[\App\Http\Controllers\SchoolAdmin\CampusTargetsController::class,'index'])->name('campus-targets.index');
    Route::post('/campus-targets',[\App\Http\Controllers\SchoolAdmin\CampusTargetsController::class,'store'])->name('campus-targets.store');
    Route::prefix('student-support')->name('student-support.')->controller(\App\Http\Controllers\SchoolAdmin\StudentSupportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'submit')->name('submit');
        Route::patch('/{id}','update')->whereNumber('id')->name('update');
        Route::post('/{id}/cancel','cancel')->whereNumber('id')->name('cancel');
    });
    Route::get('/student/attendance-history',\App\Http\Controllers\Student\AttendanceHistoryController::class)->name('student.attendance-history');
    Route::get('/my-leave', [\App\Http\Controllers\LeaveDeskController::class, 'index'])->name('leave.self');
    Route::post('/my-leave', [\App\Http\Controllers\LeaveDeskController::class, 'submit'])->name('leave.submit');
    Route::get('/contact-inbox', [\App\Http\Controllers\SchoolAdmin\ContactInboxController::class,'index'])->name('contact-inbox.index');
    Route::post('/contact-inbox/{id}/handled', [\App\Http\Controllers\SchoolAdmin\ContactInboxController::class,'handled'])->whereNumber('id')->name('contact-inbox.handled');
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

    // ----- Role workspaces -----
    Route::prefix('principal')->name('principal.')->group(function () {
        Route::get('/', \App\Http\Controllers\Principal\DashboardController::class)->name('dashboard');
        Route::get('/workspace', \App\Http\Controllers\Principal\WorkspaceController::class)->middleware('role:expenses.approve,leave.approve')->name('workspace');
        Route::post('/workspace/decide', [\App\Http\Controllers\Principal\WorkspaceController::class, 'decide'])->middleware('role:expenses.approve,leave.approve')->name('workspace.decide');

        Route::middleware(['role:expenses.manage'])->group(function () {
            Route::get('/expenses', \App\Http\Controllers\Principal\ExpensesController::class)->name('expenses');
            Route::get('/expenses/create', [\App\Http\Controllers\Principal\ExpensesController::class, 'create'])->name('expenses.create');
            Route::post('/expenses', [\App\Http\Controllers\Principal\ExpensesController::class, 'store'])->name('expenses.store');
            Route::get('/expenses/{id}/edit', [\App\Http\Controllers\Principal\ExpensesController::class, 'edit'])->whereNumber('id')->name('expenses.edit');
            Route::put('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'update'])->whereNumber('id')->name('expenses.update');
            Route::post('/expenses/{id}/approve', [\App\Http\Controllers\Principal\ExpensesController::class, 'approve'])->whereNumber('id')->middleware('role:expenses.approve')->name('expenses.approve');
            Route::post('/expenses/{id}/reject', [\App\Http\Controllers\Principal\ExpensesController::class, 'reject'])->whereNumber('id')->middleware('role:expenses.approve')->name('expenses.reject');
            Route::post('/expenses/{id}/mark-paid', [\App\Http\Controllers\Principal\ExpensesController::class, 'markPaid'])->whereNumber('id')->middleware('role:expenses.approve')->name('expenses.mark-paid');
            Route::delete('/expenses/{id}', [\App\Http\Controllers\Principal\ExpensesController::class, 'destroy'])->whereNumber('id')->name('expenses.destroy');
        });
    });

    Route::prefix('accountant')->name('accountant.')->group(function () {
        Route::get('/', \App\Http\Controllers\Accountant\DashboardController::class)->name('dashboard');
        Route::get('/finance-desk', \App\Http\Controllers\Accountant\FinanceDeskController::class)->middleware('role:fees.manage')->name('finance-desk');
        Route::post('/payment', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'storePayment'])->middleware('role:payments.record')->name('payment.store');

        Route::middleware(['role:fees.manage'])->group(function () {
            Route::get('/fees/create', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'create'])->name('fees.create');
            Route::post('/fees', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'store'])->name('fees.store');
            Route::post('/invoices/{id}/cancel', [\App\Http\Controllers\Accountant\FinanceDeskController::class, 'cancelInvoice'])->whereNumber('id')->name('invoices.cancel');
            Route::prefix('fee-structures')->name('fee-structures.')->controller(\App\Http\Controllers\Accountant\FeeStructuresController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{id}/toggle', 'toggle')->whereNumber('id')->name('toggle');
                Route::post('/bulk-invoice', 'bulkInvoice')->name('bulk-invoice');
            });
        });
    });

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', \App\Http\Controllers\Hr\DashboardController::class)->name('dashboard');

        Route::middleware(['role:hr.manage'])->group(function () {
            Route::get('/organization', [\App\Http\Controllers\Hr\OrganizationController::class, 'index'])->name('organization.index');
            Route::post('/organization/departments', [\App\Http\Controllers\Hr\OrganizationController::class, 'department'])->name('organization.departments.store');
            Route::put('/organization/departments/{id}', [\App\Http\Controllers\Hr\OrganizationController::class, 'department'])->whereNumber('id')->name('organization.departments.update');
            Route::post('/organization/departments/{id}/status', [\App\Http\Controllers\Hr\OrganizationController::class, 'departmentStatus'])->whereNumber('id')->name('organization.departments.status');
            Route::post('/organization/designations', [\App\Http\Controllers\Hr\OrganizationController::class, 'designation'])->name('organization.designations.store');
            Route::put('/organization/designations/{id}', [\App\Http\Controllers\Hr\OrganizationController::class, 'designation'])->whereNumber('id')->name('organization.designations.update');
            Route::post('/organization/designations/{id}/status', [\App\Http\Controllers\Hr\OrganizationController::class, 'designationStatus'])->whereNumber('id')->name('organization.designations.status');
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
        Route::get('/payroll/item/{id}/payslip', [\App\Http\Controllers\Hr\PayrollController::class, 'payslip'])->whereNumber('id')->name('payroll.payslip');
        Route::prefix('payroll')->name('payroll.')->middleware('role:payroll.manage')->controller(\App\Http\Controllers\Hr\PayrollController::class)->group(function () {
            Route::post('/salary', 'setSalary')->name('salary');
            Route::post('/period', 'createPeriod')->name('period');
            Route::post('/period/{id}/generate', 'generate')->whereNumber('id')->name('generate');
            Route::post('/period/{id}/approve', 'approve')->whereNumber('id')->name('approve');
            Route::post('/item/{id}/record-paid', 'recordPaid')->whereNumber('id')->name('record-paid');
        });

    });

    Route::prefix('library')->name('library.')->group(function () {
        Route::get('/', \App\Http\Controllers\Library\DashboardController::class)->name('dashboard');
        Route::prefix('catalog')->name('catalog.')->middleware('role:library.manage')->controller(\App\Http\Controllers\Library\CatalogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{id}', 'update')->whereNumber('id')->name('update');
            Route::post('/{id}/copies', 'addCopy')->whereNumber('id')->name('copies.add');
            Route::post('/copies/{id}/status', 'copyStatus')->whereNumber('id')->name('copies.status');
        });

        Route::post('/issues/{issue}/return', [\App\Http\Controllers\Library\LibraryIssuesController::class, 'returnBook'])->middleware('role:library.manage')->name('issues.return');
        Route::post('/issues/{issue}/lost', [\App\Http\Controllers\Library\LibraryIssuesController::class, 'markLost'])->whereNumber('issue')->middleware('role:library.manage')->name('issues.lost');
        Route::resource('issues', \App\Http\Controllers\Library\LibraryIssuesController::class)->middleware('role:library.manage');
    });

    Route::prefix('transport')->name('transport.')->group(function () {
        Route::get('/', \App\Http\Controllers\Transport\DashboardController::class)->name('dashboard');
        Route::prefix('setup')->name('setup.')->middleware('role:transport.manage')->controller(\App\Http\Controllers\Transport\SetupController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/drivers', 'driver')->name('drivers');
            Route::post('/vehicles', 'vehicle')->name('vehicles');
            Route::post('/routes', 'route')->name('routes');
            Route::post('/routes/{id}/assignment', 'assignVehicle')->whereNumber('id')->name('assignment');
            Route::post('/routes/{id}/stops', 'stop')->whereNumber('id')->name('stops');
        });

        Route::resource('allocations', \App\Http\Controllers\Transport\TransportAllocationsController::class)->middleware('role:transport.manage');
    });

    Route::prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', \App\Http\Controllers\Teacher\DashboardController::class)->name('dashboard');

        Route::middleware(['role:courses.manage'])->group(function () {
            Route::resource('courses', \App\Http\Controllers\Teacher\CoursesController::class);
            Route::post('/take-attendance', [\App\Http\Controllers\Teacher\DashboardController::class, 'takeAttendance'])->middleware('role:attendance.manage')->name('take-attendance');
            Route::post('/task-create', [\App\Http\Controllers\Teacher\DashboardController::class, 'taskCreate'])->name('task-create');
            Route::post('/assignment-create', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentCreate'])->middleware('role:courses.manage')->name('assignment-create');
            Route::post('/assignment-submit', [\App\Http\Controllers\Teacher\DashboardController::class, 'assignmentSubmit'])->middleware('role:courses.manage')->name('assignment-submit');
        });
    });

    Route::prefix('teacher/online-assignments')->name('teacher.online-assignments.')->middleware('role:courses.manage')
        ->controller(\App\Http\Controllers\Teacher\OnlineAssignmentsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'publish')->name('publish');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}/submissions/{submission}/release', 'release')->whereNumber('id')->whereNumber('submission')->name('release');
    });
    Route::get('/student/assignments', [\App\Http\Controllers\Student\AssignmentsController::class,'index'])->name('student.assignments.index');
    Route::post('/student/assignments/{id}', [\App\Http\Controllers\Student\AssignmentsController::class,'submit'])->whereNumber('id')->name('student.assignments.submit');

    Route::prefix('school-assets')->name('school-assets.')->middleware('role:school.manage')
        ->controller(\App\Http\Controllers\SchoolAdmin\AssetsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'save')->name('store');
        Route::put('/{id}', 'save')->whereNumber('id')->name('update');
        Route::post('/{id}/retire', 'retire')->whereNumber('id')->name('retire');
        Route::post('/{id}/maintenance', 'openMaintenance')->whereNumber('id')->name('maintenance.open');
        Route::post('/maintenance/{id}/close', 'closeMaintenance')->whereNumber('id')->name('maintenance.close');
    });

    Route::prefix('admission-followups')->name('admission-followups.')->middleware('role:students.manage')
        ->controller(\App\Http\Controllers\SchoolAdmin\AdmissionFollowupsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/contact/{id}', 'fromContact')->whereNumber('id')->name('from-contact');
            Route::patch('/{id}', 'update')->whereNumber('id')->name('update');
            Route::post('/{id}/application', 'convert')->whereNumber('id')->name('convert');
        });

    Route::prefix('admissions')->name('admissions.')->middleware('role:students.manage')
        ->controller(\App\Http\Controllers\SchoolAdmin\AdmissionsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/status', 'transition')->whereNumber('id')->name('transition');
        Route::post('/{id}/enroll', 'enroll')->whereNumber('id')->name('enroll');
    });

    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/', \App\Http\Controllers\Student\DashboardController::class)->name('dashboard');
        Route::post('/tasks/{id}/complete', [\App\Http\Controllers\Student\DashboardController::class, 'completeTask'])->whereNumber('id')->name('tasks.complete');
        Route::get('/students-export', [\App\Http\Controllers\Student\StudentsController::class, 'exportCsv'])->middleware('role:students.manage')->name('students.export');
        Route::resource('students', \App\Http\Controllers\Student\StudentsController::class)->middleware('role:students.manage');
    });

    Route::prefix('parent')->name('parent.')->middleware('parent.only')->group(function () {
        Route::get('/', \App\Http\Controllers\Parent\DashboardController::class)->name('dashboard');
        Route::get('/children', [\App\Http\Controllers\Parent\ParentController::class, 'index'])->name('children');
        Route::get('/children/{studentId}', [\App\Http\Controllers\Parent\ParentController::class, 'child'])->name('child');
        Route::get('/attendance', [\App\Http\Controllers\Parent\ParentController::class, 'attendance'])->name('attendance');
        Route::get('/grades', [\App\Http\Controllers\Parent\ParentController::class, 'grades'])->name('grades');
        Route::get('/fees', [\App\Http\Controllers\Parent\ParentController::class, 'fees'])->name('fees');
        Route::post('/leave-requests', [\App\Http\Controllers\LeaveDeskController::class, 'submitForChild'])->name('leave-requests.submit');
        Route::get('/leave-requests', [\App\Http\Controllers\Parent\ParentController::class, 'leaveRequests'])->name('leave-requests');
        Route::get('/messages', [\App\Http\Controllers\Parent\ParentController::class, 'messages'])->name('messages');
        Route::post('/messages', [\App\Http\Controllers\Parent\ParentController::class, 'sendMessage'])->name('messages.send');
        Route::post('/messages/{id}/read', [\App\Http\Controllers\Parent\ParentController::class, 'markRead'])->whereNumber('id')->name('messages.read');
    });

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Notifications\NotificationsController::class, 'index'])->name('index');
        Route::post('/mark-read/{id}', [\App\Http\Controllers\Notifications\NotificationsController::class, 'markAsRead'])->whereNumber('id')->name('mark-read');
        Route::post('/mark-unread/{id}', [\App\Http\Controllers\Notifications\NotificationsController::class, 'markAsUnread'])->whereNumber('id')->name('mark-unread');
        Route::post('/mark-all-read', [\App\Http\Controllers\Notifications\NotificationsController::class, 'markAllAsRead'])->name('mark-all-read');
    });

    Route::prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SuperAdmin\DashboardController::class)->name('dashboard');
        Route::prefix('schools')->name('schools.')->controller(\App\Http\Controllers\SuperAdmin\SchoolManagementController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{id}/access', 'access')->whereNumber('id')->name('access');
        });
    });

    Route::prefix('school-admin')->name('school-admin.')->group(function () {
        Route::get('/', \App\Http\Controllers\SchoolAdmin\DashboardController::class)->name('dashboard');
        Route::prefix('settings')->name('settings.')->controller(\App\Http\Controllers\SchoolAdmin\SchoolSettingsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
            Route::post('/event','event')->name('event');
            Route::post('/event/{event}/visibility','eventVisibility')->whereNumber('event')->name('event-visibility');
            Route::post('/event/{event}/cancel','cancelEvent')->whereNumber('event')->name('event-cancel');
        });
        Route::get('/reports', [\App\Http\Controllers\SchoolAdmin\ReportsController::class,'index'])->name('reports.index');
        Route::get('/reports/export', [\App\Http\Controllers\SchoolAdmin\ReportsController::class,'export'])->name('reports.export');
        Route::prefix('accounts')->name('accounts.')->controller(\App\Http\Controllers\SchoolAdmin\AccountsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{id}/access', 'access')->whereNumber('id')->name('access');
            Route::post('/guardian-link', 'link')->name('link');
            Route::delete('/guardian-link/{id}', 'unlink')->whereNumber('id')->name('unlink');
        });
        Route::get('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'index'])->middleware('role:announcements.manage')->name('announcements');
        Route::get('/announcements/create', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'create'])->middleware('role:announcements.manage')->name('announcements.create');
        Route::post('/announcements', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'store'])->middleware('role:announcements.manage')->name('announcements.store');
        Route::post('/announcements/{id}/visibility', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'visibility'])->middleware('role:announcements.manage')->whereNumber('id')->name('announcements.visibility');
        Route::post('/announcements/{id}/archive', [\App\Http\Controllers\SchoolAdmin\AnnouncementsController::class, 'archive'])->middleware('role:announcements.manage')->name('announcements.archive');
    });

    // ----- Academic: Classes & Sections -----
    // School administration permissions apply to academic records.
    Route::prefix('academic')->name('academic.')->group(function () {
        Route::prefix('structure')->name('structure.')->middleware('role:academic.manage')->controller(\App\Http\Controllers\Academic\AcademicStructureController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/terms', 'storeTerm')->name('terms.store');
            Route::post('/terms/{id}/current', 'setCurrentTerm')->whereNumber('id')->name('terms.current');
            Route::post('/terms/{id}/status', 'termStatus')->whereNumber('id')->name('terms.status');
            Route::post('/programs', 'storeProgram')->name('programs.store');
            Route::post('/programs/{id}/status', 'programStatus')->whereNumber('id')->name('programs.status');
            Route::post('/grading-scales', 'storeScale')->name('scales.store');
            Route::post('/grading-scales/preset', 'applyPreset')->name('scales.preset');
            Route::delete('/grading-scales/{id}', 'destroyScale')->whereNumber('id')->name('scales.destroy');
        });
        Route::middleware('role:academic.manage')->controller(\App\Http\Controllers\Academic\EnrollmentsController::class)->group(function () {
            Route::get('/enrollments', 'index')->name('enrollments.index');
            Route::post('/enrollments', 'store')->name('enrollments.store');
            Route::post('/enrollments/{id}/close', 'close')->whereNumber('id')->name('enrollments.close');
        });
        Route::prefix('exam-desk')->name('exam-desk.')->middleware('role:academic.manage')->controller(\App\Http\Controllers\Academic\ExamDeskController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/assign', 'assign')->name('assign');
            Route::post('/membership/{id}/close', 'closeMembership')->whereNumber('id')->name('close-membership');
            Route::post('/subject', 'subject')->name('subject');
            Route::post('/subject/{id}/status', 'subjectStatus')->whereNumber('id')->name('subject-status');
            Route::post('/schedule', 'schedule')->name('schedule');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::post('/{id}/result/{resultId}', 'record')->whereNumber(['id','resultId'])->name('record');
            Route::post('/{id}/publish', 'publish')->whereNumber('id')->name('publish');
        });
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
