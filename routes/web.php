<?php

use App\Http\Controllers\Administrator\ConfigurationController;
use App\Http\Controllers\Administrator\PermissionController;
use App\Http\Controllers\Administrator\RoleController;
use App\Http\Controllers\Administrator\UserController;
use App\Http\Controllers\ApplicationMenuController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MasterData\AlumniController;
use App\Http\Controllers\MasterData\EmployerController;
use App\Http\Controllers\MasterData\FacultyController;
use App\Http\Controllers\MasterData\UnitController;
use App\Http\Controllers\MasterData\StudyProgramController;
use App\Http\Controllers\Portal\AlumniSurveyController;
use App\Http\Controllers\Portal\EmployerSurveyController;
use App\Http\Controllers\Portal\JobVacancyController;
use App\Http\Controllers\Portal\MessageTemplateController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Reports\AnalyticsController;
use App\Http\Controllers\Reports\EmployerAnalyticsController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Tracer\ActionPlanController;
use App\Http\Controllers\Tracer\InvitationController;
use App\Http\Controllers\Tracer\MonitoringController;
use App\Http\Controllers\Tracer\QuestionnaireController;
use App\Http\Controllers\Tracer\ResponseController;
use App\Http\Controllers\Tracer\TracerPeriodController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Tracer Study UBT
|--------------------------------------------------------------------------
| Pola sama dengan SIA: satu modul = prefix dengan route '/', '/read', '/write'.
*/

// =========================================================
// PUBLIK: PORTAL & SURVEI
// =========================================================
// Halaman depan. Pola SIA/SIAKAD: tidak ada halaman login; bila token SSO SI-DARA ada
// langsung masuk otomatis (pengelola terdaftar -> dashboard, alumni -> portal alumni).
Route::get('/', [PortalController::class, 'landing'])->middleware('check-access')->name('landing');

// Tautan undangan alumni & pengguna lulusan
Route::get('/survei/{token}', [PortalController::class, 'invitation'])->name('portal.invitation');

Route::prefix('pengguna-lulusan/{token}')->group(function () {
    Route::get('/', EmployerSurveyController::class)->name('employer-survey');
    Route::get('/read', [EmployerSurveyController::class, 'read'])->name('employer-survey.read');
    Route::post('/write', [EmployerSurveyController::class, 'write'])->name('employer-survey.write')->middleware('throttle:60,1');
});

// Portal alumni
Route::prefix('alumni-portal')->group(function () {
    // "masuk" = diarahkan ke SSO SI-DARA (tanpa form login sendiri)
    Route::get('/masuk', [AuthController::class, 'login'])->name('portal.login');
    Route::get('/keluar', [PortalController::class, 'logout'])->name('portal.logout');

    Route::middleware('alumni.portal')->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('portal.home');
        Route::get('/read', [PortalController::class, 'read'])->name('portal.read');
        Route::post('/write', [PortalController::class, 'write'])->name('portal.write');

        Route::prefix('survei/{period}')->group(function () {
            Route::get('/', AlumniSurveyController::class)->name('portal.survey');
            Route::get('/read', [AlumniSurveyController::class, 'read'])->name('portal.survey.read');
            Route::post('/write', [AlumniSurveyController::class, 'write'])->name('portal.survey.write');
        });
    });
});

// =========================================================
// LOGIN ADMIN (SSO SI-DARA)
// =========================================================
// Tombol "Masuk" hanya mengarahkan ke https://sidara.ubtsu.ac.id/sso/login?redirect_uri=...&state=...
Route::get('/login', [AuthController::class, 'login'])->name('login');

// =========================================================
// AUTHENTICATED USER (ADMIN)
// =========================================================
Route::middleware(['sso', 'check.menu'])->group(function () {

    // =========================================================
    // UMUM
    // =========================================================
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [HomeController::class, '__invoke'])->name('dashboard');
        Route::get('/read', [HomeController::class, 'read'])->name('dashboard.read');
    });

    Route::prefix('user-profile')->group(function () {
        Route::get('/', [UserProfileController::class, '__invoke'])->name('user-profile');
        Route::get('/read', [UserProfileController::class, 'read'])->name('user-profile.read');
        Route::post('/write', [UserProfileController::class, 'write'])->name('user-profile.write');
    });

    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

    // =========================================================
    // MODUL MASTER DATA
    // =========================================================
    Route::prefix('units')->group(function () {
        Route::get('/', [UnitController::class, '__invoke'])->name('units');
        Route::get('/read', [UnitController::class, 'read'])->name('units.read');
        Route::post('/write', [UnitController::class, 'write'])->name('units.write');
    });

    Route::prefix('faculties')->group(function () {
        Route::get('/', [FacultyController::class, '__invoke'])->name('faculties');
        Route::get('/read', [FacultyController::class, 'read'])->name('faculties.read');
        Route::post('/write', [FacultyController::class, 'write'])->name('faculties.write');
    });

    Route::prefix('study-programs')->group(function () {
        Route::get('/', [StudyProgramController::class, '__invoke'])->name('study-programs');
        Route::get('/read', [StudyProgramController::class, 'read'])->name('study-programs.read');
        Route::post('/write', [StudyProgramController::class, 'write'])->name('study-programs.write');
    });

    Route::prefix('alumni')->group(function () {
        Route::get('/', [AlumniController::class, '__invoke'])->name('alumni');
        Route::get('/read', [AlumniController::class, 'read'])->name('alumni.read');
        Route::post('/write', [AlumniController::class, 'write'])->name('alumni.write');
        Route::get('/excel', [AlumniController::class, 'excel'])->name('alumni.excel');
        Route::get('/template', [AlumniController::class, 'template'])->name('alumni.template');
    });

    Route::prefix('employers')->group(function () {
        Route::get('/', [EmployerController::class, '__invoke'])->name('employers');
        Route::get('/read', [EmployerController::class, 'read'])->name('employers.read');
        Route::post('/write', [EmployerController::class, 'write'])->name('employers.write');
    });

    // =========================================================
    // MODUL TRACER STUDY
    // =========================================================
    Route::prefix('questionnaires')->group(function () {
        Route::get('/', [QuestionnaireController::class, '__invoke'])->name('questionnaires');
        Route::get('/read', [QuestionnaireController::class, 'read'])->name('questionnaires.read');
        Route::post('/write', [QuestionnaireController::class, 'write'])->name('questionnaires.write');
        Route::get('/preview/{id}', [QuestionnaireController::class, 'preview'])->name('questionnaires.preview');
    });

    Route::prefix('tracer-periods')->group(function () {
        Route::get('/', [TracerPeriodController::class, '__invoke'])->name('tracer-periods');
        Route::get('/read', [TracerPeriodController::class, 'read'])->name('tracer-periods.read');
        Route::post('/write', [TracerPeriodController::class, 'write'])->name('tracer-periods.write');
    });

    Route::prefix('invitations')->group(function () {
        Route::get('/', [InvitationController::class, '__invoke'])->name('invitations');
        Route::get('/read', [InvitationController::class, 'read'])->name('invitations.read');
        Route::post('/write', [InvitationController::class, 'write'])->name('invitations.write');
        Route::get('/excel', [InvitationController::class, 'excel'])->name('invitations.excel');
    });

    Route::prefix('responses')->group(function () {
        Route::get('/', [ResponseController::class, '__invoke'])->name('responses');
        Route::get('/read', [ResponseController::class, 'read'])->name('responses.read');
        Route::post('/write', [ResponseController::class, 'write'])->name('responses.write');
        Route::get('/excel', [ResponseController::class, 'excel'])->name('responses.excel');
    });

    Route::prefix('monitoring')->group(function () {
        Route::get('/', [MonitoringController::class, '__invoke'])->name('monitoring');
        Route::get('/read', [MonitoringController::class, 'read'])->name('monitoring.read');
    });

    // =========================================================
    // MODUL ANALISIS & LAPORAN
    // =========================================================
    Route::prefix('analytics')->group(function () {
        Route::get('/', [AnalyticsController::class, '__invoke'])->name('analytics');
        Route::get('/read', [AnalyticsController::class, 'read'])->name('analytics.read');
    });

    Route::prefix('employer-analytics')->group(function () {
        Route::get('/', [EmployerAnalyticsController::class, '__invoke'])->name('employer-analytics');
        Route::get('/read', [EmployerAnalyticsController::class, 'read'])->name('employer-analytics.read');
    });

    Route::prefix('reports')->group(function () {
        Route::get('/', [ReportController::class, '__invoke'])->name('reports');
        Route::get('/read', [ReportController::class, 'read'])->name('reports.read');
        Route::get('/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/excel', [ReportController::class, 'excel'])->name('reports.excel');
        Route::get('/dikti', [ReportController::class, 'dikti'])->name('reports.dikti');
    });

    Route::prefix('action-plans')->group(function () {
        Route::get('/', [ActionPlanController::class, '__invoke'])->name('action-plans');
        Route::get('/read', [ActionPlanController::class, 'read'])->name('action-plans.read');
        Route::post('/write', [ActionPlanController::class, 'write'])->name('action-plans.write');
    });

    // =========================================================
    // MODUL PORTAL ALUMNI
    // =========================================================
    Route::prefix('job-vacancies')->group(function () {
        Route::get('/', [JobVacancyController::class, '__invoke'])->name('job-vacancies');
        Route::get('/read', [JobVacancyController::class, 'read'])->name('job-vacancies.read');
        Route::post('/write', [JobVacancyController::class, 'write'])->name('job-vacancies.write');
    });

    Route::prefix('message-templates')->group(function () {
        Route::get('/', [MessageTemplateController::class, '__invoke'])->name('message-templates');
        Route::get('/read', [MessageTemplateController::class, 'read'])->name('message-templates.read');
        Route::post('/write', [MessageTemplateController::class, 'write'])->name('message-templates.write');
    });

    // =========================================================
    // MODUL ADMINISTRATOR
    // =========================================================
    Route::prefix('application-menus')->group(function () {
        Route::get('/', [ApplicationMenuController::class, '__invoke'])->name('application-menus');
        Route::get('/read', [ApplicationMenuController::class, 'read'])->name('application-menus.read');
        Route::post('/write', [ApplicationMenuController::class, 'write'])->name('application-menus.write');
    });

    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, '__invoke'])->name('users');
        Route::get('/read', [UserController::class, 'read'])->name('users.read');
        Route::post('/write', [UserController::class, 'write'])->name('users.write');
    });

    Route::prefix('permissions')->group(function () {
        Route::get('/', [PermissionController::class, '__invoke'])->name('permissions');
        Route::get('/read', [PermissionController::class, 'read'])->name('permissions.read');
        Route::post('/write', [PermissionController::class, 'write'])->name('permissions.write');
    });

    Route::prefix('roles')->group(function () {
        Route::get('/', [RoleController::class, '__invoke'])->name('roles');
        Route::get('/read', [RoleController::class, 'read'])->name('roles.read');
        Route::post('/write', [RoleController::class, 'write'])->name('roles.write');
    });

    Route::prefix('configurations')->group(function () {
        Route::get('/', [ConfigurationController::class, '__invoke'])->name('configurations');
        Route::get('/read', [ConfigurationController::class, 'read'])->name('configurations.read');
        Route::post('/write', [ConfigurationController::class, 'write'])->name('configurations.write');
    });
});

// GLOBAL FALLBACK 404
Route::fallback(function () {
    $vue = '<not-found/>';

    return response()->view('layouts.portal', compact('vue'), 404);
});
