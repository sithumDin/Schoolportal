<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AccountSetupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarkController;
use App\Http\Controllers\ReportController;
use App\Livewire\Admin;
use App\Livewire\Students;
use Illuminate\Support\Facades\Route;

Route::post('/locale/{locale}', [HomeController::class, 'locale'])->whereIn('locale', ['si', 'en'])->name('locale');
Route::get('/logo', [HomeController::class, 'logo'])->name('logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/setup', [AccountSetupController::class, 'create'])->name('setup');
    Route::post('/setup', [AccountSetupController::class, 'check'])->middleware('throttle:setup');
    Route::get('/setup/details', [AccountSetupController::class, 'details'])->name('setup.details');
    Route::post('/setup/details', [AccountSetupController::class, 'store'])->middleware('throttle:setup');
    Route::view('/setup/done', 'auth.setup-done')->name('setup.done');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/', [HomeController::class, 'dashboard'])->name('dashboard');
        Route::get('/menu', [HomeController::class, 'menu'])->name('menu');

        Route::get('/marks', [MarkController::class, 'index'])->name('marks.index');
        Route::get('/marks/{class}/{subject}/{term}', [MarkController::class, 'edit'])->name('marks.edit');
        Route::post('/marks/{class}/{subject}/{term}', [MarkController::class, 'save'])->name('marks.save');
        Route::post('/marks/{class}/{subject}/{term}/submit', [MarkController::class, 'submit'])->name('marks.submit');
        Route::post('/marks/{class}/{subject}/{term}/approve', [MarkController::class, 'approve'])->name('marks.approve');
        Route::post('/marks/{class}/{subject}/{term}/return', [MarkController::class, 'sendBack'])->name('marks.return');

        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/monthly', [AttendanceController::class, 'monthly'])->name('attendance.monthly');
        Route::get('/attendance/annual', [AttendanceController::class, 'annual'])->name('attendance.annual');
        Route::post('/attendance/{class}', [AttendanceController::class, 'store'])->name('attendance.store');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/workbook', [ReportController::class, 'workbook'])->name('reports.workbook');
        Route::get('/reports/workbooks', [ReportController::class, 'workbooks'])->name('reports.workbooks');
        Route::get('/reports/{report}', [ReportController::class, 'show'])
            ->whereIn('report', ReportController::REPORTS)->name('reports.show');

        Route::get('/students', Students\Index::class)->name('students.index');
        Route::get('/students/create', Students\Form::class)->name('students.create');
        Route::get('/students/{student}/edit', Students\Form::class)->name('students.edit');

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/teachers', Admin\Teachers::class)->name('teachers');
            Route::get('/years', Admin\Years::class)->name('years');
            Route::get('/classes', Admin\Classes::class)->name('classes');
            Route::get('/subjects', Admin\Subjects::class)->name('subjects');
            Route::get('/assignments', Admin\Assignments::class)->name('assignments');
            Route::get('/import', Admin\Import::class)->name('import');
            Route::get('/import/template/{type}', [HomeController::class, 'importTemplate'])
                ->whereIn('type', ['teachers', 'students', 'assignments'])->name('import.template');
            Route::get('/holidays', Admin\Holidays::class)->name('holidays');
            Route::get('/settings', Admin\Settings::class)->name('settings');
            Route::get('/audit', Admin\AuditViewer::class)->name('audit');
        });
    });
});
