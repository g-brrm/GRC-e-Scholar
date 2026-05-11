<?php

use App\Livewire\AcademicYearSemester;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::view('system-settings', 'pages.super-admin.placeholder')->name('system-settings');
    Route::livewire('academic-year-semester', AcademicYearSemester::class)->name('academic-year-semester');
    Route::view('departments', 'pages.super-admin.placeholder')->name('departments');
    Route::view('administrators', 'pages.super-admin.placeholder')->name('administrators');
    Route::view('user-access', 'pages.super-admin.placeholder')->name('user-access');
    Route::view('roles', 'pages.super-admin.placeholder')->name('roles');
    Route::view('permissions', 'pages.super-admin.placeholder')->name('permissions');
    Route::view('students', 'pages.super-admin.placeholder')->name('students');
    Route::view('employees', 'pages.super-admin.placeholder')->name('employees');
    Route::view('department-terminal-access', 'pages.super-admin.placeholder')->name('department-terminal-access');
    Route::view('attendance-terminal', 'pages.super-admin.placeholder')->name('attendance-terminal');
    Route::view('attendance-logs', 'pages.super-admin.placeholder')->name('attendance-logs');
});

require __DIR__.'/settings.php';
