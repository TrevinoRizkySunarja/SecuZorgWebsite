<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\Manager;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PayslipDownloadController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publieke website
|--------------------------------------------------------------------------
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/diensten', 'services')->name('services');
    Route::get('/over-ons', 'about')->name('about');
    Route::get('/werken-bij', 'careers')->name('careers');
    Route::get('/privacy', 'privacy')->name('privacy');
});

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

/*
|--------------------------------------------------------------------------
| Portaal (ingelogd)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('portaal')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profiel', [ProfileController::class, 'edit'])->name('profile.edit');

    // Inbox (iedereen): autorisatie via MessagePolicy (alleen afzender/ontvangers).
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/inbox/{message}', [InboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/{message}/antwoord', [InboxController::class, 'reply'])->middleware('throttle:10,1')->name('inbox.reply');

    // Loonstrook openen/downloaden: autorisatie via PayslipPolicy (eigen strook of leidinggevende).
    Route::get('/loonstroken/{payslip}/bestand', PayslipDownloadController::class)
        ->middleware('throttle:downloads')
        ->name('payslips.file');

    // Medewerker
    Route::middleware('role:employee')->name('employee.')->group(function () {
        Route::get('/mijn-rooster', [Employee\ScheduleController::class, 'index'])->name('schedule');
        Route::get('/mijn-loonstroken', [Employee\PayslipController::class, 'index'])->name('payslips');

        Route::get('/verlof', [Employee\LeaveController::class, 'index'])->name('leave.index');
        Route::get('/verlof/aanvragen', [Employee\LeaveController::class, 'create'])->name('leave.create');
        Route::post('/verlof', [Employee\LeaveController::class, 'store'])->middleware('throttle:10,1')->name('leave.store');
        Route::post('/verlof/{leave}/intrekken', [Employee\LeaveController::class, 'cancel'])->name('leave.cancel');
    });

    // Leidinggevende
    Route::middleware('role:manager')->prefix('beheer')->name('manager.')->group(function () {
        Route::get('/medewerkers', [Manager\EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/medewerkers/nieuw', [Manager\EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/medewerkers', [Manager\EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/medewerkers/importeren', [Manager\EmployeeImportController::class, 'create'])->name('employees.import');
        Route::post('/medewerkers/importeren', [Manager\EmployeeImportController::class, 'store'])->middleware('throttle:uploads')->name('employees.import.store');
        Route::get('/medewerkers/importeren/voorbeeld.csv', [Manager\EmployeeImportController::class, 'template'])->name('employees.import.template');
        Route::get('/medewerkers/{employee}', [Manager\EmployeeController::class, 'show'])->name('employees.show');
        Route::get('/medewerkers/{employee}/bewerken', [Manager\EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/medewerkers/{employee}', [Manager\EmployeeController::class, 'update'])->name('employees.update');
        Route::patch('/medewerkers/{employee}/status', [Manager\EmployeeController::class, 'toggle'])->name('employees.toggle');
        Route::post('/medewerkers/{employee}/uitnodiging', [Manager\EmployeeController::class, 'invite'])->middleware('throttle:6,1')->name('employees.invite');

        Route::get('/rooster', [Manager\ScheduleController::class, 'index'])->name('schedule.index');
        Route::get('/rooster/dag', [Manager\ScheduleController::class, 'day'])->name('schedule.day');
        Route::post('/rooster/publiceren', [Manager\ScheduleController::class, 'publish'])->name('schedule.publish');
        Route::post('/rooster/kopieer-vorige-week', [Manager\ScheduleController::class, 'copyPreviousWeek'])->name('schedule.copy');

        Route::get('/diensten/nieuw', [Manager\ShiftController::class, 'create'])->name('shifts.create');
        Route::post('/diensten', [Manager\ShiftController::class, 'store'])->name('shifts.store');
        Route::get('/diensten/{shift}/bewerken', [Manager\ShiftController::class, 'edit'])->name('shifts.edit');
        Route::put('/diensten/{shift}', [Manager\ShiftController::class, 'update'])->name('shifts.update');
        Route::delete('/diensten/{shift}', [Manager\ShiftController::class, 'destroy'])->name('shifts.destroy');
        // Drag & drop (JSON): verplaatsen, verlengen/inkorten per halfuur, andere medewerker of dag.
        Route::patch('/diensten/{shift}/verplaatsen', Manager\ShiftMoveController::class)->middleware('throttle:120,1')->name('shifts.move');

        Route::get('/locaties', [Manager\LocationController::class, 'index'])->name('locations.index');
        Route::post('/locaties', [Manager\LocationController::class, 'store'])->name('locations.store');
        Route::get('/locaties/{location}/bewerken', [Manager\LocationController::class, 'edit'])->name('locations.edit');
        Route::put('/locaties/{location}', [Manager\LocationController::class, 'update'])->name('locations.update');

        Route::get('/loonstroken', [Manager\PayslipController::class, 'index'])->name('payslips.index');
        Route::get('/loonstroken/nieuw', [Manager\PayslipController::class, 'create'])->name('payslips.create');
        Route::post('/loonstroken', [Manager\PayslipController::class, 'store'])->middleware('throttle:uploads')->name('payslips.store');
        Route::delete('/loonstroken/{payslip}', [Manager\PayslipController::class, 'destroy'])->name('payslips.destroy');

        Route::get('/verlof', [Manager\LeaveController::class, 'index'])->name('leave.index');
        Route::get('/verlof/{leave}', [Manager\LeaveController::class, 'show'])->name('leave.show');
        Route::post('/verlof/{leave}/goedkeuren', [Manager\LeaveController::class, 'approve'])->name('leave.approve');
        Route::post('/verlof/{leave}/afwijzen', [Manager\LeaveController::class, 'reject'])->name('leave.reject');

        // Aanvragen via het contactformulier van de website.
        Route::get('/website-aanvragen', [Manager\MessageController::class, 'index'])->name('messages.index');
        Route::get('/website-aanvragen/{message}', [Manager\MessageController::class, 'show'])->name('messages.show');

        // Interne berichten naar de inbox van medewerkers.
        Route::get('/berichten/verzonden', [Manager\OutboxController::class, 'index'])->name('outbox.index');
        Route::get('/berichten/nieuw', [Manager\OutboxController::class, 'create'])->name('outbox.create');
        Route::post('/berichten', [Manager\OutboxController::class, 'store'])->middleware('throttle:20,1')->name('outbox.store');
        Route::get('/berichten/verzonden/{message}', [Manager\OutboxController::class, 'show'])->name('outbox.show');

        Route::get('/logboek', [Manager\AuditLogController::class, 'index'])->name('audit.index');
    });
});

/*
|--------------------------------------------------------------------------
| Admin (IT-support of leidinggevende met adminrechten)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('portaal/admin')->name('admin.')->group(function () {
    Route::get('/accounts', [Admin\AccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/nieuw', [Admin\AccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts', [Admin\AccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{account}/bewerken', [Admin\AccountController::class, 'edit'])->name('accounts.edit');
    Route::put('/accounts/{account}', [Admin\AccountController::class, 'update'])->name('accounts.update');
    Route::post('/accounts/{account}/uitnodiging', [Admin\AccountController::class, 'invite'])->middleware('throttle:6,1')->name('accounts.invite');
    // Definitief verwijderen vereist een recente wachtwoordbevestiging.
    Route::delete('/accounts/{account}', [Admin\AccountController::class, 'destroy'])->middleware('password.confirm')->name('accounts.destroy');

    Route::delete('/locaties/{location}', [Manager\LocationController::class, 'destroy'])->name('locations.destroy');
});

require __DIR__.'/auth.php';
