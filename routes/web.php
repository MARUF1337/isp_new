<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\RouterController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\MediaLinkController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\SyncLogController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ZoneController;
use App\Http\Controllers\Admin\SubZoneController;
use App\Http\Controllers\Admin\ResellerController;
use App\Http\Controllers\Admin\OltController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerPortalController;

Route::middleware(['installed', 'guest'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [CustomerPortalController::class, 'show'])->name('show');
    Route::post('login', [CustomerPortalController::class, 'login'])->middleware('throttle:6,1')->name('login');
    Route::post('merchant', [CustomerPortalController::class, 'merchant'])->middleware('throttle:10,1')->name('merchant');
    Route::post('renew', [CustomerPortalController::class, 'renew'])->middleware('throttle:10,1')->name('renew');
    Route::post('logout', [CustomerPortalController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Installer (runs only until app is installed)
|--------------------------------------------------------------------------
*/
Route::post('merchant/sslcommerz', [CustomerPortalController::class, 'callback'])
    ->middleware(['installed', 'throttle:120,1'])->name('merchant.callback');
Route::post('merchant/cancel', fn () => to_route('portal.show'))->name('merchant.cancel');

Route::get('/install', [InstallerController::class, 'welcome'])->name('installer.welcome');
Route::get('/install/requirements', [InstallerController::class, 'requirements'])->name('installer.requirements');
Route::get('/install/database', [InstallerController::class, 'databaseForm'])->name('installer.database');
Route::post('/install/database', [InstallerController::class, 'testDatabase'])->name('installer.database.test');
Route::get('/install/admin', [InstallerController::class, 'adminForm'])->name('installer.admin');
Route::post('/install/admin', [InstallerController::class, 'createAdmin'])->name('installer.admin.create');
Route::get('/install/finish', [InstallerController::class, 'finish'])->name('installer.finish');

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Admin area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'installed', \App\Http\Middleware\OperatorSession::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('operator', [\App\Http\Controllers\Admin\UserAccessController::class, 'home'])->name('operator');
    Route::get('operator/clients/{customer}/{action}', [\App\Http\Controllers\Admin\UserAccessController::class, 'client'])->whereIn('action',['print','log'])->name('operator.view');
    Route::post('operator/clients/{customer}/{action}', [\App\Http\Controllers\Admin\UserAccessController::class, 'client'])->whereIn('action',['enable','disable','disconnect','update'])->name('operator.change');
    Route::post('return-admin', [\App\Http\Controllers\Admin\UserAccessController::class, 'restore'])->name('return-admin');
    // Dashboard
    Route::middleware(\App\Http\Middleware\ManageUserAccounts::class)->group(function () {
        Route::get('users/{user}/access/{section}', [\App\Http\Controllers\Admin\UserAccessController::class, 'edit'])->whereIn('section',['permissions','plans','zones'])->name('users.access');
        Route::put('users/{user}/access/{section}', [\App\Http\Controllers\Admin\UserAccessController::class, 'update'])->whereIn('section',['permissions','plans','zones'])->name('users.access.save');
        Route::post('users/{user}/login', [\App\Http\Controllers\Admin\UserAccessController::class, 'login'])->name('users.login');
        Route::get('users/export', [\App\Http\Controllers\Admin\UserManagerController::class, 'export'])->name('users.export');
        Route::resource('users', \App\Http\Controllers\Admin\UserManagerController::class);
        Route::post('users/{user}/recharge', [\App\Http\Controllers\Admin\UserManagerController::class, 'recharge'])->name('users.recharge');
    });
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/widgets/poll', [DashboardController::class, 'poll'])->name('dashboard.poll');

    // MikroTik server management (list, ping, maintenance actions)
    Route::post('routers/ping', [RouterController::class, 'ping'])->name('routers.ping');
    Route::post('routers/{router}/dns-flush', [RouterController::class, 'dnsFlush'])->name('routers.dns-flush');
    Route::post('routers/{router}/backup', [RouterController::class, 'backup'])->name('routers.backup');
    Route::post('routers/{router}/api-password', [RouterController::class, 'changeApiPassword'])->name('routers.api-password');
    Route::post('routers/{router}/mac-bind-all', [RouterController::class, 'macBindAll'])->name('routers.mac-bind-all');
    Route::post('routers/{router}/sync-accounts', [RouterController::class, 'syncAccounts'])->name('routers.sync-accounts');

    // Routers
    Route::resource('routers', RouterController::class);
    Route::post('routers/{router}/test', [RouterController::class, 'testConnection'])->name('routers.test');
    Route::get('routers/{router}/diagnose', [RouterController::class, 'diagnose'])->name('routers.diagnose');
    Route::get('routers/{router}/profiles', [RouterController::class, 'profiles'])->name('routers.profiles');
    Route::post('routers/{router}/sync-profiles', [RouterController::class, 'syncProfiles'])->name('routers.sync-profiles');
    Route::get('routers/{router}/secrets', [RouterController::class, 'secrets'])->name('routers.secrets');
    Route::get('routers/{router}/sessions', [RouterController::class, 'sessions'])->name('routers.sessions');
    Route::get('routers/{router}/interfaces', [RouterController::class, 'interfaces'])->name('routers.interfaces');
    Route::get('routers/{router}/dhcp', [RouterController::class, 'dhcp'])->name('routers.dhcp');
    Route::post('routers/{router}/reboot', [RouterController::class, 'reboot'])->name('routers.reboot');
    Route::get('routers/{router}/sync-preview', [RouterController::class, 'syncPreview'])->name('routers.sync-preview');
    Route::post('routers/{router}/sync-push', [RouterController::class, 'syncPush'])->name('routers.sync-push');
    Route::get('routers/{router}/mismatches', [RouterController::class, 'mismatches'])->name('routers.mismatches');
    Route::get('routers/{router}/logs', [RouterController::class, 'logs'])->name('routers.logs');

    // Packages (mandatory workflow: router -> type -> fetched profiles -> map)
    Route::post('packages/fetch-profiles', [PackageController::class, 'fetchProfiles'])->name('packages.fetch-profiles');
    Route::post('packages/{package}/fetch-profiles', [PackageController::class, 'fetchProfiles'])->name('packages.fetch-profiles.for');
    Route::resource('packages', PackageController::class);
    Route::post('packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');

    // Customers
    Route::get('customers/{customer}/renew/{mode}', [\App\Http\Controllers\Admin\ClientRenewController::class, 'show'])
        ->whereIn('mode', ['online','special'])->name('customers.renew-form');
    Route::post('customers/{customer}/renew/online', [\App\Http\Controllers\Admin\ClientRenewController::class, 'online'])
        ->middleware('throttle:10,1')->name('customers.renew-online');
    Route::post('bulk-renew/preview', [\App\Http\Controllers\Admin\BulkRenewController::class, 'preview'])->name('customers.renew-preview');
    Route::post('bulk-renew/confirm', [\App\Http\Controllers\Admin\BulkRenewController::class, 'confirm'])->name('customers.renew-confirm');
    Route::post('pending-accounts/renew', [CustomerController::class, 'renewPending'])->name('customers.renew-pending');
    Route::get('bulk-sms', [CustomerController::class, 'composeSms'])->name('customers.sms');
    Route::resource('customers', CustomerController::class)->except('destroy');
    Route::post('customers/{customer}/activate', [CustomerController::class, 'activate'])->name('customers.activate');
    Route::post('customers/{customer}/suspend', [CustomerController::class, 'suspend'])->name('customers.suspend');
    Route::post('customers/{customer}/unsuspend', [CustomerController::class, 'unsuspend'])->name('customers.unsuspend');
    Route::post('customers/{customer}/disable', [CustomerController::class, 'disable'])->name('customers.disable');
    Route::patch('customers/{customer}/location', [CustomerController::class, 'updateLocation'])->name('customers.location');
    Route::post('customers/{customer}/renew', [CustomerController::class, 'renew'])->name('customers.renew');
    Route::post('customers/{customer}/recharge', [CustomerController::class, 'recharge'])->name('customers.recharge');
    Route::get('customers/{customer}/traffic', [CustomerController::class, 'traffic'])->middleware('throttle:90,1')->name('customers.traffic');
    Route::get('customers/{customer}/mac', [CustomerController::class, 'mac'])->name('customers.mac');
    Route::post('customers/{customer}/mac/{action}', [CustomerController::class, 'mac'])->whereIn('action', ['bind','unbind'])->name('customers.mac-change');
    Route::post('customers/{customer}/disconnect', [CustomerController::class, 'disconnect'])->name('customers.disconnect');
    Route::post('customers/{customer}/change-package', [CustomerController::class, 'changePackage'])->name('customers.change-package');
    Route::post('customers/{customer}/change-password', [CustomerController::class, 'changePassword'])->name('customers.change-password');
    Route::post('customers/{customer}/mark-left', [CustomerController::class, 'markLeft'])->name('customers.mark-left');
    Route::post('customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore');
    Route::get('customers/{customer}/logs/{tab?}', [\App\Http\Controllers\Admin\ClientHistoryController::class, 'logs'])->name('customers.logs');
    Route::get('customers/{customer}/agreement', [\App\Http\Controllers\Admin\ClientHistoryController::class, 'agreement'])->name('customers.agreement');
    Route::get('customers/{customer}/print', [CustomerController::class, 'print'])->name('customers.print');
    Route::get('customers-export', [CustomerController::class, 'export'])->name('customers.export');
    Route::post('customers/bulk-action', [CustomerController::class, 'bulkAction'])->name('customers.bulk');

    // Billing
    Route::resource('invoices', BillingController::class)->only(['index', 'show', 'create', 'store']);
    Route::post('invoices/{invoice}/pay', [BillingController::class, 'pay'])->name('invoices.pay');
    Route::post('invoices/{invoice}/cancel', [BillingController::class, 'cancel'])->name('invoices.cancel');
    Route::get('invoices/{invoice}/pdf', [BillingController::class, 'pdf'])->name('invoices.pdf');
    Route::get('invoices/{invoice}/print', [BillingController::class, 'printInvoice'])->name('invoices.print');
    Route::get('invoices/{invoice}/thermal', [BillingController::class, 'thermal'])->name('invoices.thermal');
    Route::get('payments', [BillingController::class, 'payments'])->name('payments.index');
    Route::post('payments/{payment}/reverse', [BillingController::class, 'reversePayment'])->name('payments.reverse');

    // Transactions / Expenses
    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::resource('expenses', ExpenseController::class);

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/collection', [ReportController::class, 'collection'])->name('reports.collection');
    Route::get('reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('reports/due', [ReportController::class, 'due'])->name('reports.due');
    Route::get('reports/package-sales', [ReportController::class, 'packageSales'])->name('reports.package-sales');
    Route::get('reports/pop-clients', [ReportController::class, 'index'])->name('reports.pop-clients');
    Route::get('reports/subzone-clients', [ReportController::class, 'index'])->name('reports.subzone-clients');
    Route::get('reports/server-online', [ReportController::class, 'index'])->name('reports.server-online');
    Route::get('reports/merchant-payments', [ReportController::class, 'collection'])->name('reports.merchant-payments');
    Route::get('reports/monthisesales', [ReportController::class, 'revenue'])->name('reports.monthisesales');
    Route::get('reports/month-sales', fn() => redirect()->route('reports.monthisesales'))->name('reports.month-sales');
    Route::get('reports/server-wise-sales', [ReportController::class, 'revenue'])->name('reports.server-wise-sales');
    Route::get('reports/pop-sales', [ReportController::class, 'packageSales'])->name('reports.pop-sales');
    Route::get('reports/package-sales-history', [ReportController::class, 'packageSales'])->name('reports.package-sales-history');
    Route::get('reports/active-users', [ReportController::class, 'index'])->name('reports.active-users');
    Route::get('reports/recharge-history', [BillingController::class, 'payments'])->name('reports.recharge-history');

    // Zones / Branches / Resellers
    Route::get('zones/export', [ZoneController::class, 'export'])->name('zones.export');
    Route::post('zones/import', [ZoneController::class, 'import'])->name('zones.import');
    Route::get('zones/{zone}/customers', [ZoneController::class, 'zoneCustomers'])->name('zones.customers');
    Route::resource('zones', ZoneController::class);

    // Sub Zones
    Route::get('subzones/export', [SubZoneController::class, 'export'])->name('subzones.export');
    Route::post('subzones/import', [SubZoneController::class, 'import'])->name('subzones.import');
    Route::get('subzones/{subZone}/customers', [SubZoneController::class, 'subZoneCustomers'])->name('subzones.customers');
    Route::resource('subzones', SubZoneController::class)->parameters(['subzones' => 'subZone'])->only(['index', 'store', 'update', 'destroy']);
    Route::resource('resellers', ResellerController::class);

    // OLT / ONU
    Route::resource('olt', OltController::class);
    Route::get('onu', [OltController::class, 'onus'])->name('onu.index');

    // Payment gateways
    Route::post('gateways/review/{order}', [PaymentGatewayController::class, 'review'])->name('gateways.review');
    Route::get('gateways', [PaymentGatewayController::class, 'index'])->name('gateways.index');
    Route::put('gateways/{gateway}', [PaymentGatewayController::class, 'update'])->name('gateways.update');

    // Settings
    Route::get('settings/{group?}', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingsController::class, 'save'])->name('settings.save');

    // Account Setup Settings
    Route::get('setup', [SettingsController::class, 'setup'])->name('settings.setup');
    Route::post('setup', [SettingsController::class, 'saveSetup'])->name('settings.save-setup');

    // Media Links (FTP / TV)
    Route::get('media-links', [MediaLinkController::class, 'index'])->name('media-links.index');
    Route::post('media-links', [MediaLinkController::class, 'store'])->name('media-links.store');
    Route::put('media-links/{mediaLink}', [MediaLinkController::class, 'update'])->name('media-links.update');
    Route::delete('media-links/{mediaLink}', [MediaLinkController::class, 'destroy'])->name('media-links.destroy');
    Route::post('media-links/{mediaLink}/toggle', [MediaLinkController::class, 'toggle'])->name('media-links.toggle');

    // Sync logs
    Route::get('sync-logs', [SyncLogController::class, 'index'])->name('sync-logs.index');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/create', [NotificationController::class, 'create'])->name('notifications.create');
    Route::post('notifications', [NotificationController::class, 'store'])->name('notifications.store');
    Route::get('notifications/{notification}/edit', [NotificationController::class, 'edit'])->name('notifications.edit');
    Route::put('notifications/{notification}', [NotificationController::class, 'update'])->name('notifications.update');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('notifications/{notification}/toggle', [NotificationController::class, 'toggle'])->name('notifications.toggle');
    Route::get('notifications/expiry-settings', [NotificationController::class, 'expirySettings'])->name('notifications.expiry-settings');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::get('/', fn () => redirect()->route(auth()->check() ? 'admin.dashboard' : 'login'));
