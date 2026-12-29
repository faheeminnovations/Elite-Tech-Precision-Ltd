<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ResponseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EngineerActivityController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DeletedItemsController;
use App\Http\Controllers\CustomerSiteController;
use App\Http\Controllers\DoorController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\QuickEntryController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ReminderPortalController;
use App\Http\Controllers\PpmReportController;
use App\Http\Controllers\Api\HierarchyApiController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Customer Reminder Portal (no login required — accessible directly from email links)
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/reminder/{contract}', [ReminderPortalController::class, 'show'])->name('reminder.show');
    Route::post('/reminder/{contract}/respond', [ReminderPortalController::class, 'respond'])->name('reminder.respond');
    Route::get('/reminder/{contract}/action/{action}', [ReminderPortalController::class, 'respondDirect'])->name('reminder.action');
});

// Auth routes are now handled in routes/auth.php

Route::middleware(['auth', 'role:admin|engineer'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Unified All-in-One Quick Entry & Schedule & Reminders
    Route::get('/quick-entry', [QuickEntryController::class, 'create'])->name('quick-entry.create');
    Route::post('/quick-entry', [QuickEntryController::class, 'store'])->name('quick-entry.store');
    Route::post('/quick-entry/region', [QuickEntryController::class, 'storeRegion'])->name('quick-entry.region.store');
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/schedule/contracts/{contract}/toggle-status', [ScheduleController::class, 'toggleContractStatus'])->name('schedule.contract.toggle');

    Route::resource('customers', CustomerController::class);
    Route::post('/customers/{customer}/ppm-reports', [PpmReportController::class, 'store'])->name('customers.ppm-reports.store');
    Route::post('/engineers/quick-add', [UserController::class, 'quickAddEngineer'])->name('engineers.quick-add');
    Route::post('/contracts/quick-add', [ContractController::class, 'quickAdd'])->name('contracts.quick-add');
    Route::put('/ppm-reports/{ppmReport}', [PpmReportController::class, 'update'])->name('ppm-reports.update');
    Route::get('/ppm-reports/{ppmReport}/download', [PpmReportController::class, 'download'])->name('ppm-reports.download');
    Route::get('/ppm-report-attachments/{attachment}/download', [PpmReportController::class, 'downloadAttachment'])->name('ppm-reports.attachments.download');
    Route::delete('/ppm-report-attachments/{attachment}', [PpmReportController::class, 'destroyAttachment'])->name('ppm-reports.attachments.destroy');
    Route::delete('/ppm-reports/{ppmReport}', [PpmReportController::class, 'destroy'])->name('ppm-reports.destroy');
    Route::get('/customers/{customer}/sites/{site}', [CustomerSiteController::class, 'show'])->name('customers.sites.show');
    Route::post('/customers/quick-create', [CustomerController::class, 'quickCreate'])->name('customers.quick-create');
    Route::resource('sites', CustomerSiteController::class);
    Route::resource('doors', DoorController::class);
    Route::resource('contracts', ContractController::class);
    Route::resource('services', ServiceController::class);
    Route::resource('responses', ResponseController::class);

    // Cascading Hierarchy JSON API (auth protected)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/regions/{region}/customers', [HierarchyApiController::class, 'customersByRegion'])->name('regions.customers');
        Route::get('/customers/{customer}/sites', [HierarchyApiController::class, 'sitesByCustomer'])->name('customers.sites');
        Route::get('/sites/{site}/doors', [HierarchyApiController::class, 'doorsBySite'])->name('sites.doors');
        Route::get('/sites/{site}/contracts', [HierarchyApiController::class, 'contractsBySite'])->name('sites.contracts');
    });

    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::get('/export/customers', [ExportController::class, 'customers'])->name('export.customers');
    Route::get('/export/contracts', [ExportController::class, 'contracts'])->name('export.contracts');
    Route::get('/export/services', [ExportController::class, 'services'])->name('export.services');
    Route::get('/export/responses', [ExportController::class, 'responses'])->name('export.responses');
    Route::get('/export/reports', [ExportController::class, 'reports'])->name('export.reports');

    Route::get('/data-entry', function () {
        return view('data-entry', [
            'customers' => \App\Models\Customer::orderBy('name')->get(['name', 'region', 'email', 'job_ref']),
            'engineers' => \App\Models\User::engineers()->active()->orderBy('name')->get(),
        ]);
    })->name('data-entry');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/email', [SettingsController::class, 'getEmailSettings'])->name('settings.email');
    Route::put('/settings/email/{emailType}', [SettingsController::class, 'updateEmailSetting'])->name('settings.email.update');

    // Deleted Items (Trash / Recycle Bin — 6-month retention with restore)
    Route::get('/settings/deleted-items', [DeletedItemsController::class, 'index'])->name('settings.deleted-items');
    Route::post('/settings/deleted-items/{type}/{id}/restore', [DeletedItemsController::class, 'restore'])->name('settings.deleted-items.restore');
    Route::delete('/settings/deleted-items/{type}/{id}', [DeletedItemsController::class, 'forceDelete'])->name('settings.deleted-items.destroy');

    Route::resource('users', UserController::class);
    Route::post('/users/quick-create', [UserController::class, 'quickCreate'])->name('users.quick-create');
    Route::resource('regions', RegionController::class)->except(['create', 'show', 'edit']);

    Route::get('/admin/engineer-activity', [EngineerActivityController::class, 'index'])
        ->name('admin.engineer-activity');
});

require __DIR__.'/auth.php';
