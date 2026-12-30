<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:6,1']);

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'password'])->name('password');
    Route::post('/password', [AuthController::class, 'updatePassword']);

    Route::view('/help', 'help')->name('help');

    // العمل بلا إنترنت
    Route::get('/sync/hello', [SyncController::class, 'hello'])->name('sync.hello');
    Route::get('/sync/data', [SyncController::class, 'data'])->name('sync.data');
    Route::post('/sync', [SyncController::class, 'push'])->name('sync');

    // الجدول والحضور
    Route::get('/schedule', [ScheduleController::class, 'index'])->middleware('can:schedule.view')->name('schedule');
    Route::get('/schedule/create', [ScheduleController::class, 'create'])->middleware('can:schedule.manage')->name('schedule.create');
    Route::post('/schedule', [ScheduleController::class, 'store'])->middleware('can:schedule.manage')->name('schedule.store');
    Route::get('/sessions/{session}', [ScheduleController::class, 'show'])->middleware('can:attendance.manage')->name('sessions.show');
    Route::post('/sessions/{session}/attendance', [ScheduleController::class, 'attendance'])->middleware('can:attendance.manage')->name('sessions.attendance');
    Route::get('/sessions/{session}/edit', [ScheduleController::class, 'edit'])->middleware('can:schedule.manage')->name('sessions.edit');
    Route::put('/sessions/{session}', [ScheduleController::class, 'update'])->middleware('can:schedule.manage')->name('sessions.update');
    Route::post('/sessions/{session}/status', [ScheduleController::class, 'status'])->middleware('can:schedule.manage')->name('sessions.status');
    Route::delete('/sessions/{session}', [ScheduleController::class, 'destroy'])->middleware('can:schedule.manage')->name('sessions.destroy');

    Route::middleware('can:rooms.manage')->group(function () {
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    });

    // الدورات والطلاب
    Route::middleware('can:courses.manage')->group(function () {
        Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
        Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
        Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        Route::post('/courses/{course}/archive', [CourseController::class, 'archive'])->name('courses.archive');
    });
    Route::get('/courses', [CourseController::class, 'index'])->middleware('can:courses.view')->name('courses');
    Route::get('/courses/{course}', [CourseController::class, 'show'])->middleware('can:courses.view')->name('courses.show');

    Route::middleware('can:students.manage')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/archive', [StudentController::class, 'archive'])->name('students.archive');
        Route::post('/enrollments', [StudentController::class, 'enroll'])->name('enrollments.store');
        Route::put('/enrollments/{enrollment}', [StudentController::class, 'updateEnrollment'])->name('enrollments.update');
        Route::delete('/enrollments/{enrollment}', [StudentController::class, 'deleteEnrollment'])->name('enrollments.destroy');
    });
    Route::post('/students/export', [StudentController::class, 'export'])->middleware(['can:students.view', 'can:students.export'])->name('students.export');
    Route::get('/students', [StudentController::class, 'index'])->middleware('can:students.view')->name('students');
    Route::get('/students/{student}', [StudentController::class, 'show'])->middleware('can:students.view')->name('students.show');

    // الرسائل
    Route::get('/messages', [MessageController::class, 'index'])->middleware(['can:students.view', 'can:messages.send'])->name('messages');
    Route::put('/messages/dial', [MessageController::class, 'dial'])->middleware('can:settings.manage')->name('messages.dial');

    // المال
    Route::get('/payments', [PaymentController::class, 'index'])->middleware('can:payments.view')->name('payments');
    Route::post('/payments', [PaymentController::class, 'store'])->middleware('can:payments.manage')->name('payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'receipt'])->middleware('can:payments.view')->name('payments.receipt');
    Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->middleware('can:payments.manage')->name('payments.void');

    Route::middleware('can:teachers.manage')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
    });
    Route::get('/payouts', [PayoutController::class, 'index'])->middleware('can:payouts.view')->name('payouts');
    Route::post('/payouts', [PayoutController::class, 'store'])->middleware('can:payouts.manage')->name('payouts.store');
    Route::post('/payouts/{payout}/void', [PayoutController::class, 'void'])->middleware('can:payouts.manage')->name('payouts.void');

    Route::middleware('can:expenses.manage')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    Route::get('/reports', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports');
    Route::get('/reports/export', [ReportController::class, 'center'])->middleware('can:reports.export')->name('reports.center');
    Route::get('/reports/download', [ReportController::class, 'download'])->middleware('can:reports.export')->name('reports.download');

    // الإدارة
    Route::get('/settings', [SettingController::class, 'edit'])->middleware('can:settings.manage')->name('settings');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('can:settings.manage')->name('settings.update');
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/lists', [ListController::class, 'index'])->name('lists');
        Route::post('/lists/{list}', [ListController::class, 'store'])->name('lists.store');
        Route::put('/lists/items/{item}', [ListController::class, 'update'])->name('lists.update');
        Route::delete('/lists/items/{item}', [ListController::class, 'destroy'])->name('lists.destroy');
    });
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
