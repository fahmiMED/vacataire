<?php

use App\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', [Controllers\LocaleController::class, 'switch'])->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [Controllers\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Controllers\AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Controllers\AuthController::class, 'logout'])->name('logout');

    Route::get('/', [Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::view('/guide', 'guide')->name('guide');

    // Étape 2 : années et semestres
    Route::get('/years', [Controllers\AcademicYearController::class, 'index'])->name('years.index');
    Route::post('/years', [Controllers\AcademicYearController::class, 'store'])->name('years.store');
    Route::delete('/years/{year}', [Controllers\AcademicYearController::class, 'destroy'])->name('years.destroy');
    Route::put('/semesters/{semester}', [Controllers\AcademicYearController::class, 'updateSemester'])->name('semesters.update');
    Route::post('/semesters/{semester}/current', [Controllers\AcademicYearController::class, 'setCurrent'])->name('semesters.current');

    // Étapes 3 à 6 : structure
    Route::resource('departments', Controllers\DepartmentController::class)->except('show');
    Route::resource('programs', Controllers\ProgramController::class)->except('show');
    Route::post('/groups/bulk', [Controllers\GroupController::class, 'bulk'])->name('groups.bulk');
    Route::post('/groups/copy', [Controllers\GroupController::class, 'copy'])->name('groups.copy');
    Route::resource('groups', Controllers\GroupController::class)->except('show', 'create');
    Route::resource('courses', Controllers\CourseController::class)->except('show');

    // Étapes 7 et 8 : vacataires et attributions
    Route::resource('teachers', Controllers\TeacherController::class);
    Route::get('/assignments/load', [Controllers\AssignmentController::class, 'load'])->name('assignments.load');
    Route::post('/assignments/confirm', [Controllers\AssignmentController::class, 'confirmMany'])->name('assignments.confirm');
    Route::resource('assignments', Controllers\AssignmentController::class)->except('show');
    Route::get('/coverage', [Controllers\CoverageController::class, 'index'])->name('coverage');

    Route::get('/exceptions', [Controllers\LimitExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/exceptions', [Controllers\LimitExceptionController::class, 'store'])->name('exceptions.store');
    Route::delete('/exceptions/{exception}', [Controllers\LimitExceptionController::class, 'destroy'])->name('exceptions.destroy');

    Route::get('/incidents', [Controllers\IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/incidents', [Controllers\IncidentController::class, 'store'])->name('incidents.store');
    Route::delete('/incidents/{incident}', [Controllers\IncidentController::class, 'destroy'])->name('incidents.destroy');

    // Reconduction
    Route::get('/renewal', [Controllers\RenewalController::class, 'index'])->name('renewal.index');
    Route::post('/renewal', [Controllers\RenewalController::class, 'apply'])->name('renewal.apply');

    // Étape 9 : contrats et archives
    Route::get('/contracts', [Controllers\ContractController::class, 'index'])->name('contracts.index');
    Route::post('/contracts', [Controllers\ContractController::class, 'store'])->name('contracts.store');
    Route::post('/contracts/generate-missing', [Controllers\ContractController::class, 'generateMissing'])->name('contracts.missing');
    Route::get('/contracts/{contract}', [Controllers\ContractController::class, 'show'])->name('contracts.show');
    Route::get('/contracts/{contract}/print', [Controllers\ContractController::class, 'print'])->name('contracts.print');
    Route::post('/contracts/{contract}/sign', [Controllers\ContractController::class, 'sign'])->name('contracts.sign');
    Route::post('/contracts/{contract}/cancel', [Controllers\ContractController::class, 'cancel'])->name('contracts.cancel');
    Route::get('/contracts/{contract}/scan', [Controllers\ContractController::class, 'scan'])->name('contracts.scan');

    // Administration
    Route::middleware('admin')->group(function () {
        Route::get('/settings', [Controllers\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Controllers\SettingController::class, 'update'])->name('settings.update');
        Route::resource('users', Controllers\UserController::class)->except('show');
    });
});
