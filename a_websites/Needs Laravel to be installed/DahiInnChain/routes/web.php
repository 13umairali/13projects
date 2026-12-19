<?php
// Dahiinn P8.S14 ID-0009 LOCKED R1

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SensitiveLogController;
use App\Http\Controllers\ShellExtrasController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HotelSettingsController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\Platform\AccountController;
use App\Http\Controllers\Platform\ActivityController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\Platform\SubscriptionController as PlatformSubscriptionController;
use App\Http\Controllers\Platform\NetworkController as PlatformNetworkController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\SettingsController;
use App\Http\Controllers\Platform\SignInController;
use App\Http\Controllers\Platform\UserController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\StructureController;
use App\Http\Controllers\UserAccessController;
use Illuminate\Support\Facades\Route;

// Ids in the address are UUIDs.
Route::pattern('id', '[0-9a-fA-F\-]{36}');
Route::pattern('register', '[a-z_]+');

// ---- Public: front page, registration availability check, sign in -------------------------------------------
Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/register', [PublicController::class, 'registerForm'])->name('public.register');
Route::post('/register/check', [PublicController::class, 'registerCheck'])->middleware('throttle:20,1')->name('public.register.check');

// Supplier portal: a private link per supplier, no login. The link code is the only key (see PurchasingService::portalFor).
Route::get('/supplier/{token}', [\App\Http\Controllers\SupplierPortalController::class, 'show'])->where('token', '[A-Za-z0-9]{30,64}')->middleware('throttle:60,1')->name('supplier.portal');
Route::post('/supplier/{token}/confirm', [\App\Http\Controllers\SupplierPortalController::class, 'confirm'])->where('token', '[A-Za-z0-9]{30,64}')->middleware('throttle:20,1')->name('supplier.portal.confirm');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
// The page the service worker shows when there is no connection (public, holds no hotel data).
Route::get('/offline', [ShellExtrasController::class, 'offline'])->name('offline');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
// The Demo tab of the Login page: a private copy of the demo hotel for each visitor.
Route::get('/demo', [\App\Http\Controllers\DemoController::class, 'index'])->name('demo');
Route::post('/demo/enter', [\App\Http\Controllers\DemoController::class, 'enter'])->middleware('throttle:8,10')->name('demo.enter');

// Public operating guide, its download, and the demo people / staff lists (no passwords in them).
// The read-only data address of the Power BI / Excel connector: no session, only a key (120 requests a minute per key).
Route::get('/api/powerbi', [\App\Http\Controllers\PowerBiController::class, 'tables'])->name('api.powerbi');
Route::get('/api/powerbi/{table}.{format}', [\App\Http\Controllers\PowerBiController::class, 'table'])->where(['table' => '[a-z_]{2,40}', 'format' => 'csv|json'])->name('api.powerbi.table');

Route::get('/guide', [\App\Http\Controllers\GuideController::class, 'page'])->name('public.guide');
Route::get('/license', [\App\Http\Controllers\LicenseController::class, 'show'])->name('license.show');
Route::post('/license', [\App\Http\Controllers\LicenseController::class, 'apply'])->middleware('throttle:10,1')->name('license.apply');
Route::get('/guide/download', [\App\Http\Controllers\GuideController::class, 'file'])->middleware('throttle:20,1')->name('public.guide.file');
Route::get('/guide/demo-people.csv', [\App\Http\Controllers\GuideController::class, 'demoPeople'])->middleware('throttle:20,1')->name('public.demo.people');
Route::get('/guide/demo-staff.csv', [\App\Http\Controllers\GuideController::class, 'demoStaff'])->middleware('throttle:20,1')->name('public.demo.staff');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Signed in: idle timeout, forced password change, tenant context, then the permission of each screen ---------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.locale', 'dahiinn.password', \App\Http\Middleware\DemoGuard::class])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/demo/restore', [\App\Http\Controllers\DemoController::class, 'restore'])->name('demo.restore');
    Route::get('/demo/expired', [\App\Http\Controllers\DemoController::class, 'expired'])->name('demo.expired');
    // Copy the demo hotel's setup, customers, staff and logins into the signed-in owner's or manager's own hotel.
    Route::get('/demo-data', [\App\Http\Controllers\DemoImportController::class, 'index'])->name('demo.import');
    Route::post('/demo-data', [\App\Http\Controllers\DemoImportController::class, 'run'])->name('demo.import.run');
    // Power BI / Excel connector: owners and managers make and revoke read-only keys.
    Route::get('/powerbi', [\App\Http\Controllers\PowerBiController::class, 'index'])->name('powerbi');
    Route::post('/powerbi', [\App\Http\Controllers\PowerBiController::class, 'create'])->name('powerbi.create');
    Route::post('/powerbi/{id}/revoke', [\App\Http\Controllers\PowerBiController::class, 'revoke'])->whereUuid('id')->name('powerbi.revoke');
    Route::get('/chain-csv', [\App\Http\Controllers\ChainCsvController::class, 'index'])->name('chaincsv');
    Route::get('/chain-csv/export', [\App\Http\Controllers\ChainCsvController::class, 'export'])->name('chaincsv.export');
    Route::get('/chain-csv/template', [\App\Http\Controllers\ChainCsvController::class, 'template'])->name('chaincsv.template');
    Route::post('/chain-csv/import', [\App\Http\Controllers\ChainCsvController::class, 'import'])->name('chaincsv.import');
    // Dahiinn Assistant (sub-phase 10.1)
    Route::get('/assistant', [\App\Http\Controllers\AgentController::class, 'index'])->name('agent');
    Route::post('/assistant/ask', [\App\Http\Controllers\AgentController::class, 'ask'])->middleware('throttle:20,1')->name('agent.ask');
    Route::delete('/assistant/c/{id}', [\App\Http\Controllers\AgentController::class, 'destroy'])->name('agent.delete');
    Route::get('/assistant/settings', [\App\Http\Controllers\AgentController::class, 'settings'])->name('agent.settings');
    Route::put('/assistant/settings', [\App\Http\Controllers\AgentController::class, 'saveSettings'])->name('agent.settings.save');
    // Dahiinn Assistant drafts (sub-phase 10.3)
    Route::get('/assistant/drafts', [\App\Http\Controllers\AgentController::class, 'drafts'])->name('agent.drafts');
    Route::post('/assistant/drafts/{id}/{decision}', [\App\Http\Controllers\AgentController::class, 'decide'])->where('decision', 'approve|reject')->middleware('throttle:30,1')->name('agent.draft.decide');
    // Dahiinn Assistant documents (sub-phase 10.4)
    Route::get('/assistant/documents', [\App\Http\Controllers\AgentController::class, 'documents'])->name('agent.documents');
    Route::get('/assistant/documents/{id}', [\App\Http\Controllers\AgentController::class, 'document'])->name('agent.document');
    Route::put('/assistant/documents/{id}', [\App\Http\Controllers\AgentController::class, 'documentSave'])->name('agent.document.save');
    Route::delete('/assistant/documents/{id}', [\App\Http\Controllers\AgentController::class, 'documentDelete'])->name('agent.document.delete');
    Route::get('/assistant/documents/{id}/print', [\App\Http\Controllers\AgentController::class, 'documentPrint'])->name('agent.document.print');
    // Dahiinn Assistant phone receptionist, staff pages (sub-phase 10.5)
    Route::get('/assistant/phone', [\App\Http\Controllers\PhoneController::class, 'index'])->name('agent.phone');
    Route::post('/assistant/phone/line', [\App\Http\Controllers\PhoneController::class, 'saveLine'])->name('agent.phone.line');
    Route::delete('/assistant/phone/line/{id}', [\App\Http\Controllers\PhoneController::class, 'deleteLine'])->name('agent.phone.line.delete');
    Route::post('/assistant/phone/message/{id}/done', [\App\Http\Controllers\PhoneController::class, 'done'])->name('agent.phone.done');
    Route::get('/assistant/phone/call/{id}', [\App\Http\Controllers\PhoneController::class, 'call'])->name('agent.phone.call');
    Route::post('/assistant/phone/try', [\App\Http\Controllers\PhoneController::class, 'tryCall'])->middleware('throttle:40,1')->name('agent.phone.try');
    // Cameras (sub-phase 10.7)
    Route::get('/security/cameras', [\App\Http\Controllers\CameraController::class, 'index'])->name('cameras');
    Route::post('/security/cameras', [\App\Http\Controllers\CameraController::class, 'save'])->name('cameras.save');
    Route::delete('/security/cameras/{id}', [\App\Http\Controllers\CameraController::class, 'delete'])->name('cameras.delete');
    Route::post('/security/cameras/{id}/token', [\App\Http\Controllers\CameraController::class, 'token'])->name('cameras.token');
    Route::post('/security/cameras/{id}/live', [\App\Http\Controllers\CameraController::class, 'live'])->middleware('throttle:120,1')->name('cameras.live');
    Route::get('/security/cameras/event/{id}/snapshot', [\App\Http\Controllers\CameraController::class, 'snapshot'])->name('cameras.snapshot');
    Route::post('/security/cameras/event/{id}/incident', [\App\Http\Controllers\CameraController::class, 'incident'])->name('cameras.incident');
    // Kitchen > Drive-Through (sub-phase 10.8)
    Route::get('/kitchen/drive-through', [\App\Http\Controllers\DriveThroughController::class, 'index'])->name('drive_through');
    Route::post('/kitchen/drive-through', [\App\Http\Controllers\DriveThroughController::class, 'open'])->name('drive_through.open');
    Route::post('/kitchen/drive-through/settings', [\App\Http\Controllers\DriveThroughController::class, 'settings'])->name('drive_through.settings');
    Route::get('/kitchen/drive-through/board', [\App\Http\Controllers\DriveThroughController::class, 'board'])->name('drive_through.board');
    Route::get('/kitchen/drive-through/board.json', [\App\Http\Controllers\DriveThroughController::class, 'boardJson'])->name('drive_through.board_json');
    Route::post('/kitchen/drive-through/{id}/hand-over', [\App\Http\Controllers\DriveThroughController::class, 'hand'])->name('drive_through.hand');
    Route::post('/kitchen/drive-through/{id}/left', [\App\Http\Controllers\DriveThroughController::class, 'left'])->name('drive_through.left');
    // HR > Selfie attendance (sub-phase 10.10)
    Route::get('/hr/attendance/live', [\App\Http\Controllers\AttendanceController::class, 'live'])->name('attendance.live');
    Route::post('/hr/attendance/close', [\App\Http\Controllers\AttendanceController::class, 'close'])->name('attendance.close');
    Route::post('/hr/attendance/correct', [\App\Http\Controllers\AttendanceController::class, 'correct'])->name('attendance.correct');
    Route::get('/hr/attendance/setup', [\App\Http\Controllers\AttendanceController::class, 'setup'])->name('attendance.setup');
    Route::post('/hr/attendance/settings', [\App\Http\Controllers\AttendanceController::class, 'settings'])->name('attendance.settings');
    Route::post('/hr/attendance/off', [\App\Http\Controllers\AttendanceController::class, 'off'])->name('attendance.off');
    Route::post('/hr/attendance/code', [\App\Http\Controllers\AttendanceController::class, 'code'])->middleware('throttle:30,1')->name('attendance.code');
    Route::post('/hr/attendance/device/{id}/revoke', [\App\Http\Controllers\AttendanceController::class, 'revoke'])->name('attendance.revoke');
    Route::get('/hr/attendance/selfie/{id}', [\App\Http\Controllers\AttendanceController::class, 'selfie'])->middleware('throttle:300,1')->name('attendance.selfie');
    Route::post('/switch-property', [HomeController::class, 'switchProperty'])->name('property.switch');

    // Your own account: every signed-in person, no permission needed (nobody manages himself anywhere else).
    Route::get('/account', [MyAccountController::class, 'show'])->name('account.show');
    Route::put('/account', [MyAccountController::class, 'update'])->name('account.update');
    Route::get('/account/password', [MyAccountController::class, 'passwordForm'])->name('account.password');
    Route::put('/account/password', [MyAccountController::class, 'passwordUpdate'])->name('account.password.update');
    Route::post('/account/theme', [MyAccountController::class, 'theme'])->name('account.theme');
    Route::post('/account/layout', [MyAccountController::class, 'layout'])->name('account.layout');
    // Dark/Light and Tile/Web view for the whole platform: Super Admin (Original) and Super Admin (Owner) only, checked in the controller (sub-phase 10.11)
    Route::post('/account/theme-all', [\App\Http\Controllers\PlatformLookController::class, 'theme'])->name('account.theme.all');
    Route::post('/account/layout-all', [\App\Http\Controllers\PlatformLookController::class, 'layout'])->name('account.layout.all');

    // Help assistant (the switch, the plan and the cleaning of the question are checked inside)
    Route::post('/assistant', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');

    // Module dashboards and sub-feature pages: tile, plan, permission and Settings tree are checked by dahiinn.module
    Route::get('/m/{module}', [ModuleController::class, 'show'])->where('module', '[a-z_]+')->middleware('dahiinn.module')->name('module.show');
    Route::get('/m/{module}/{feature}', [ModuleController::class, 'feature'])->where(['module' => '[a-z_]+', 'feature' => '[a-z0-9_]+'])->middleware('dahiinn.module')->name('module.feature');

    // Settings of the hotel or chain
    Route::get('/settings', [HotelSettingsController::class, 'index'])->middleware('dahiinn.can:settings,view')->name('settings.index');
    Route::put('/settings', [HotelSettingsController::class, 'update'])->middleware('dahiinn.can:settings,edit')->name('settings.update');

    // Chain & Properties
    Route::middleware('dahiinn.can:properties,view')->group(function () {
        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    });
    Route::middleware('dahiinn.can:properties,add')->group(function () {
        Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    });
    Route::middleware('dahiinn.can:properties,edit')->group(function () {
        Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::post('/properties/{property}/structure/{type}', [StructureController::class, 'store'])
            ->where('type', 'outlets|departments|stores')->name('structure.store');
        Route::delete('/structure/{type}/{id}', [StructureController::class, 'destroy'])
            ->where('type', 'outlets|departments|stores')->name('structure.destroy');
    });
    Route::post('/properties/{property}/status', [PropertyController::class, 'status'])->middleware('dahiinn.can:properties,approve')->name('properties.status');
    Route::middleware('dahiinn.can:properties,delete')->group(function () {
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
        Route::post('/properties/{id}/restore', [PropertyController::class, 'restore'])->name('properties.restore');
    });

    // Users & Access
    Route::get('/access/users', [UserAccessController::class, 'index'])->middleware('dahiinn.can:users,view')->name('access.users.index');
    Route::middleware('dahiinn.can:users,add')->group(function () {
        Route::get('/access/users/create', [UserAccessController::class, 'create'])->name('access.users.create');
        Route::post('/access/users', [UserAccessController::class, 'store'])->name('access.users.store');
    });
    Route::middleware('dahiinn.can:users,edit')->group(function () {
        Route::get('/access/users/{id}/edit', [UserAccessController::class, 'edit'])->name('access.users.edit');
        Route::put('/access/users/{id}', [UserAccessController::class, 'update'])->name('access.users.update');
        Route::post('/access/users/{id}/status', [UserAccessController::class, 'status'])->name('access.users.status');
        Route::post('/access/users/{id}/reset-password', [UserAccessController::class, 'resetPassword'])->name('access.users.reset');
        Route::get('/access/users/{id}/permissions', [PermissionController::class, 'user'])->name('access.users.permissions');
        Route::put('/access/users/{id}/permissions', [PermissionController::class, 'updateUser'])->name('access.users.permissions.update');
        Route::post('/access/users/{id}/permissions/reset', [PermissionController::class, 'resetUser'])->name('access.users.permissions.reset');
    });
    Route::middleware('dahiinn.can:users,delete')->group(function () {
        Route::delete('/access/users/{id}', [UserAccessController::class, 'destroy'])->name('access.users.destroy');
        Route::post('/access/users/{id}/restore', [UserAccessController::class, 'restore'])->name('access.users.restore');
    });

    // Roles & Permissions
    Route::middleware('dahiinn.can:roles,view')->group(function () {
        Route::get('/access/roles', [PermissionController::class, 'roles'])->name('access.roles.index');
        Route::get('/access/roles/{role}', [PermissionController::class, 'role'])->where('role', '[a-z_]+')->name('access.roles.show');
    });
    Route::middleware('dahiinn.can:roles,edit')->group(function () {
        Route::put('/access/roles/{role}', [PermissionController::class, 'updateRole'])->where('role', '[a-z_]+')->name('access.roles.update');
        Route::post('/access/roles/{role}/reset', [PermissionController::class, 'resetRole'])->where('role', '[a-z_]+')->name('access.roles.reset');
    });

    // Sign-in history
    Route::get('/access/history', [LoginHistoryController::class, 'index'])->middleware('dahiinn.can:login_history,view')->name('access.history.index');
    Route::get('/access/history/export', [LoginHistoryController::class, 'export'])->middleware('dahiinn.can:login_history,export')->name('access.history.export');

    // ---- Sub-phase 1.4 ----------------------------------------------------------------------------------------
    // Notifications and the sync endpoint: every signed-in person (each one sees only his own messages).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/sync/token', [SyncController::class, 'token'])->name('sync.token');
    Route::post('/sync', [SyncController::class, 'push'])->middleware('throttle:60,1')->name('sync.push');

    // Activity: audit log, sensitive-access log, approvals, document templates
    Route::get('/activity/log', [AuditLogController::class, 'index'])->middleware('dahiinn.can:audit_log,view')->name('activity.index');
    Route::get('/activity/log/print', [AuditLogController::class, 'print'])->middleware('dahiinn.can:audit_log,print')->name('activity.print');
    Route::get('/activity/log/export', [AuditLogController::class, 'export'])->middleware('dahiinn.can:audit_log,export')->name('activity.export');
    Route::post('/activity/log/verify', [AuditLogController::class, 'verify'])->middleware('dahiinn.can:audit_log,approve')->name('activity.verify');
    Route::get('/activity/sensitive', [SensitiveLogController::class, 'index'])->middleware('dahiinn.can:sensitive_log,view')->name('sensitive.index');
    Route::get('/activity/sensitive/export', [SensitiveLogController::class, 'export'])->middleware('dahiinn.can:sensitive_log,export')->name('sensitive.export');
    Route::get('/approvals', [ApprovalController::class, 'index'])->middleware('dahiinn.can:approvals,view')->name('approvals.index');
    Route::post('/approvals/{id}/decide', [ApprovalController::class, 'decide'])->middleware('dahiinn.can:approvals,approve')->name('approvals.decide');
    Route::get('/templates', [TemplateController::class, 'index'])->middleware('dahiinn.can:templates,view')->name('templates.index');
    Route::get('/templates/create', [TemplateController::class, 'create'])->middleware('dahiinn.can:templates,add')->name('templates.create');
    Route::post('/templates', [TemplateController::class, 'store'])->middleware('dahiinn.can:templates,add')->name('templates.store');
    Route::get('/templates/{id}/edit', [TemplateController::class, 'edit'])->middleware('dahiinn.can:templates,edit')->name('templates.edit');
    Route::put('/templates/{id}', [TemplateController::class, 'update'])->middleware('dahiinn.can:templates,edit')->name('templates.update');
    Route::delete('/templates/{id}', [TemplateController::class, 'destroy'])->middleware('dahiinn.can:templates,delete')->name('templates.destroy');
    Route::get('/templates/{id}/preview', [TemplateController::class, 'preview'])->middleware('dahiinn.can:templates,view')->name('templates.preview');
    Route::get('/profile/details', [ShellExtrasController::class, 'details'])->middleware('dahiinn.can:mod_profile,view')->name('profile.details');

    // Registers built on the form engine. The list page of each register has its own name (reg.<register>.index);
    // everything else is one set of routes, guarded inside RecordController by the register's own permission screen.
    foreach (array_keys(array_filter(\App\Support\Registers::all(), fn ($r) => empty($r['internal']))) as $registerKey) {
        Route::get('/r/' . $registerKey, [RecordController::class, 'index'])->defaults('register', $registerKey)->name('reg.' . $registerKey . '.index');
    }
    // Rooms & Rates: the inventory calendar and the price check (permissions are checked inside RoomsController)
    Route::get('/rooms/calendar', [\App\Http\Controllers\RoomsController::class, 'calendar'])->name('rooms.calendar');
    Route::post('/rooms/calendar', [\App\Http\Controllers\RoomsController::class, 'calendarSave'])->name('rooms.calendar.save');
    Route::get('/rooms/quote', [\App\Http\Controllers\RoomsController::class, 'quote'])->name('rooms.quote');

    // Reservations: status buttons and the pages that are not plain lists (permissions are checked inside ReservationsController)
    Route::post('/reservations/{id}/confirm', [\App\Http\Controllers\ReservationsController::class, 'confirm'])->name('reservations.confirm');
    Route::post('/reservations/{id}/cancel', [\App\Http\Controllers\ReservationsController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{id}/no-show', [\App\Http\Controllers\ReservationsController::class, 'noShow'])->name('reservations.no_show');
    Route::post('/reservations/{id}/reinstate', [\App\Http\Controllers\ReservationsController::class, 'reinstate'])->name('reservations.reinstate');
    Route::get('/reservations/cancellations', [\App\Http\Controllers\ReservationsController::class, 'cancellations'])->name('reservations.cancellations');
    Route::get('/reservations/online', [\App\Http\Controllers\ReservationsController::class, 'online'])->name('reservations.online');
    Route::get('/reservations/waitlist-match', [\App\Http\Controllers\ReservationsController::class, 'waitlistMatch'])->name('reservations.waitlist_match');
    Route::get('/reservations/booking-engine', [\App\Http\Controllers\ReservationsController::class, 'engine'])->name('reservations.engine');
    Route::post('/reservations/booking-engine', [\App\Http\Controllers\ReservationsController::class, 'engineSave'])->name('reservations.engine.save');

    // Guests & CRM: Blacklist / VIP and loyalty balances (permissions are checked inside GuestsController)
    Route::get('/guests/flags', [\App\Http\Controllers\GuestsController::class, 'flags'])->name('guests.flags');
    Route::post('/guests/flags', [\App\Http\Controllers\GuestsController::class, 'flagSave'])->name('guests.flags.save');
    Route::get('/guests/loyalty', [\App\Http\Controllers\GuestsController::class, 'loyalty'])->name('guests.loyalty');

    // Front Desk: arrivals, departures, in-house, check-in, check-out, room move, walk-in, night audit (permissions are checked inside FrontDeskController)
    Route::get('/front-desk/arrivals', [\App\Http\Controllers\FrontDeskController::class, 'arrivals'])->name('front_desk.arrivals');
    Route::get('/front-desk/departures', [\App\Http\Controllers\FrontDeskController::class, 'departures'])->name('front_desk.departures');
    Route::get('/front-desk/in-house', [\App\Http\Controllers\FrontDeskController::class, 'inHouse'])->name('front_desk.in_house');
    Route::get('/front-desk/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInFind'])->name('front_desk.check_in');
    Route::get('/front-desk/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutFind'])->name('front_desk.check_out');
    Route::get('/front-desk/room-move', [\App\Http\Controllers\FrontDeskController::class, 'moveFind'])->name('front_desk.room_move');
    Route::get('/front-desk/walk-in', [\App\Http\Controllers\FrontDeskController::class, 'walkIn'])->name('front_desk.walk_in');
    Route::post('/front-desk/walk-in', [\App\Http\Controllers\FrontDeskController::class, 'walkInSave'])->name('front_desk.walk_in.save');
    Route::get('/front-desk/night-audit', [\App\Http\Controllers\FrontDeskController::class, 'nightAudit'])->name('front_desk.night_audit');
    Route::post('/front-desk/night-audit', [\App\Http\Controllers\FrontDeskController::class, 'nightAuditClose'])->name('front_desk.night_audit.close');
    Route::get('/front-desk/{id}/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInForm'])->name('front_desk.check_in.form');
    Route::post('/front-desk/{id}/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInSave'])->name('front_desk.check_in.save');
    Route::get('/front-desk/{id}/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutForm'])->name('front_desk.check_out.form');
    Route::post('/front-desk/{id}/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutSave'])->name('front_desk.check_out.save');
    Route::get('/front-desk/{id}/move', [\App\Http\Controllers\FrontDeskController::class, 'moveForm'])->name('front_desk.move.form');
    Route::post('/front-desk/{id}/move', [\App\Http\Controllers\FrontDeskController::class, 'moveSave'])->name('front_desk.move.save');
    Route::post('/front-desk/handovers/{id}/acknowledge', [\App\Http\Controllers\FrontDeskController::class, 'acknowledge'])->name('front_desk.handover.ack');

    // Kitchen & Restaurant (permissions are checked inside KitchenController)
    $kc = \App\Http\Controllers\KitchenController::class;
    Route::get('/kitchen/pos', [$kc, 'pos'])->name('kitchen.pos');
    Route::get('/kitchen/tables', [$kc, 'tables'])->name('kitchen.tables');
    Route::get('/kitchen/room-service', [$kc, 'roomService'])->name('kitchen.room_service');
    Route::get('/kitchen/take-away', [$kc, 'takeAway'])->name('kitchen.take_away');
    Route::post('/kitchen/orders', [$kc, 'openOrder'])->name('kitchen.order.open');
    Route::get('/kitchen/orders/{id}', [$kc, 'order'])->name('kitchen.order');
    Route::post('/kitchen/orders/{id}/line', [$kc, 'lineAdd'])->name('kitchen.order.line');
    Route::post('/kitchen/orders/{id}/send', [$kc, 'send'])->name('kitchen.order.send');
    Route::post('/kitchen/orders/{id}/settle', [$kc, 'settle'])->name('kitchen.order.settle');
    Route::post('/kitchen/orders/{id}/cancel', [$kc, 'orderCancel'])->name('kitchen.order.cancel');
    Route::post('/kitchen/lines/{id}/remove', [$kc, 'lineRemove'])->name('kitchen.line.remove');
    Route::post('/kitchen/lines/{id}/cancel', [$kc, 'lineCancel'])->name('kitchen.line.cancel');
    Route::post('/kitchen/lines/{id}/serve', [$kc, 'lineServe'])->name('kitchen.line.serve');
    Route::post('/kitchen/lines/{id}/start', [$kc, 'lineStart'])->name('kitchen.line.start');
    Route::post('/kitchen/lines/{id}/ready', [$kc, 'lineReady'])->name('kitchen.line.ready');
    Route::get('/kitchen/display', [$kc, 'display'])->name('kitchen.display');
    Route::get('/kitchen/waste', [$kc, 'waste'])->name('kitchen.waste');
    Route::post('/kitchen/waste', [$kc, 'wastePost'])->name('kitchen.waste.post');
    Route::get('/kitchen/food-cost', [$kc, 'foodCost'])->name('kitchen.food_cost');
    Route::post('/kitchen/recipes/{id}/line', [$kc, 'recipeLineAdd'])->name('kitchen.recipe.line');
    Route::post('/kitchen/recipe-lines/{id}/remove', [$kc, 'recipeLineRemove'])->name('kitchen.recipe.line.remove');

    // Purchasing & Suppliers (permissions are checked inside PurchasingController)
    $ac = \App\Http\Controllers\AccountingController::class;
    Route::get('/accounting/chart', [$ac, 'chart'])->name('accounting.chart');
    Route::post('/accounting/chart/seed', [$ac, 'seed'])->name('accounting.chart.seed');
    Route::get('/accounting/ledger', [$ac, 'ledger'])->name('accounting.ledger');
    Route::get('/accounting/bank-book', [$ac, 'bankBook'])->name('accounting.bank_book');
    Route::get('/accounting/trial-balance', [$ac, 'trialBalance'])->name('accounting.trial_balance');
    Route::get('/accounting/journal', [$ac, 'journal'])->name('accounting.journal');
    Route::post('/accounting/journal', [$ac, 'journalPost'])->name('accounting.journal.post');
    Route::get('/accounting/receipts', [$ac, 'receipts'])->name('accounting.receipts');
    Route::get('/accounting/payments', [$ac, 'payments'])->name('accounting.payments');
    Route::get('/accounting/expenses', [$ac, 'expenses'])->name('accounting.expenses');
    Route::post('/accounting/cash/{kind}', [$ac, 'cashPost'])->name('accounting.cash.post');
    Route::post('/accounting/vouchers/{id}/reverse', [$ac, 'reverse'])->name('accounting.reverse');
    Route::get('/accounting/period', [$ac, 'period'])->name('accounting.period');
    Route::post('/accounting/period/close', [$ac, 'periodClose'])->name('accounting.period.close');
    Route::post('/accounting/period/reopen', [$ac, 'periodReopen'])->name('accounting.period.reopen');
    Route::get('/accounting/profit-loss', [$ac, 'profitLoss'])->name('accounting.profit_loss');
    Route::get('/accounting/income-expenditure', [$ac, 'incomeExpenditure'])->name('accounting.income_expenditure');
    Route::get('/accounting/balance-sheet', [$ac, 'balanceSheet'])->name('accounting.balance_sheet');
    Route::get('/accounting/tax', [$ac, 'tax'])->name('accounting.tax');
    Route::get('/accounting/budget-report', [$ac, 'budgetReport'])->name('accounting.budget_report');
    Route::get('/accounting/cash-flow-1-year', [$ac, 'cashFlow1'])->name('accounting.cash_flow_1');
    Route::get('/accounting/cash-flow-3-year', [$ac, 'cashFlow3'])->name('accounting.cash_flow_3');
    Route::get('/accounting/invoices', [$ac, 'invoices'])->name('accounting.invoices');
    Route::get('/accounting/credit-notes', [$ac, 'creditNotes'])->name('accounting.credit_notes');
    Route::get('/accounting/supplier-bills', [$ac, 'supplierBills'])->name('accounting.supplier_bills');
    Route::post('/accounting/post', [$ac, 'postDocuments'])->name('accounting.post');
    Route::get('/accounting/city-ledger', [$ac, 'cityLedger'])->name('accounting.city_ledger');
    Route::post('/accounting/city-ledger/receipt', [$ac, 'cityReceipt'])->name('accounting.city_receipt');
    Route::get('/accounting/assets', [$ac, 'assets'])->name('accounting.assets');
    Route::post('/accounting/assets/depreciate', [$ac, 'depreciateAll'])->name('accounting.assets.depreciate_all');
    Route::post('/accounting/assets/{id}/purchase', [$ac, 'assetPurchase'])->name('accounting.assets.purchase');
    Route::post('/accounting/assets/{id}/depreciate', [$ac, 'assetDepreciate'])->name('accounting.assets.depreciate');
    Route::post('/accounting/assets/{id}/dispose', [$ac, 'assetDispose'])->name('accounting.assets.dispose');
    Route::get('/accounting/consolidation', [$ac, 'consolidation'])->name('accounting.consolidation');
    $hr = \App\Http\Controllers\HrController::class;
    Route::post('/hr/ads/{id}/{do}', [$hr, 'adMove'])->where('do', 'open|close|filled|reopen')->name('hr.ad.move');
    Route::post('/hr/applications/{id}/move', [$hr, 'applicationMove'])->name('hr.application.move');
    Route::post('/hr/applications/{id}/staff', [$hr, 'addToStaff'])->name('hr.application.staff');
    Route::post('/hr/interviews/{id}/close', [$hr, 'interviewClose'])->name('hr.interview.close');
    Route::post('/hr/offers/{id}/{do}', [$hr, 'offerDo'])->where('do', 'send|accept|decline|withdraw|letter')->name('hr.offer.do');
    Route::post('/hr/letters/{id}/cancel', [$hr, 'letterCancel'])->name('hr.letter.cancel');
    Route::get('/hr/letters/{id}/print', [$hr, 'letterPrint'])->name('hr.letter.print');
    Route::post('/hr/contracts/{id}/activate', [$hr, 'contractActivate'])->name('hr.contract.activate');
    Route::post('/hr/contracts/{id}/end', [$hr, 'contractEnd'])->name('hr.contract.end');
    Route::get('/hr/contracts/{id}/print', [$hr, 'contractPrint'])->name('hr.contract.print');
    $hp = \App\Http\Controllers\HrPeopleController::class;
    Route::get('/hr/attendance/month', [$hp, 'attendanceMonth'])->name('hr.attendance.month');
    Route::post('/hr/leave/{id}/{do}', [$hp, 'leaveDo'])->whereIn('do', ['approve', 'reject', 'cancel'])->name('hr.leave.do');
    Route::post('/hr/payroll/{id}/{do}', [$hp, 'runDo'])->whereIn('do', ['calculate', 'approve', 'pay'])->name('hr.payroll.do');
    Route::post('/hr/payslips/{id}/adjust', [$hp, 'payslipAdjust'])->name('hr.payslip.adjust');
    Route::get('/hr/payslips/{id}/print', [$hp, 'payslipPrint'])->name('hr.payslip.print');
    Route::post('/hr/training/{id}/{do}', [$hp, 'trainingDo'])->whereIn('do', ['finish', 'cancel'])->name('hr.training.do');
    Route::post('/hr/appraisals/{id}/{do}', [$hp, 'appraisalDo'])->whereIn('do', ['submit', 'final', 'reopen'])->name('hr.appraisal.do');
    Route::post('/hr/discipline/{id}/{do}', [$hp, 'disciplineDo'])->whereIn('do', ['close', 'withdraw'])->name('hr.discipline.do');
    Route::post('/hr/exits/{id}/{do}', [$hp, 'exitDo'])->whereIn('do', ['approve', 'complete', 'cancel'])->name('hr.exit.do');

    $tr = \App\Http\Controllers\TransportController::class;
    Route::get('/transport/board', [$tr, 'board'])->name('transport.board');
    Route::post('/transport/trips/{id}/{do}', [$tr, 'tripDo'])->whereIn('do', ['start', 'complete', 'cancel', 'charge'])->name('transport.trip.do');
    Route::post('/transport/pickups/{id}/{do}', [$tr, 'pickupDo'])->whereIn('do', ['landed', 'no_show', 'cancel', 'trip'])->name('transport.pickup.do');

    $mt = \App\Http\Controllers\MaintenanceController::class;
    Route::get('/maintenance/due', [$mt, 'due'])->name('maintenance.due');
    Route::post('/maintenance/due/make', [$mt, 'dueMake'])->name('maintenance.due.make');
    Route::get('/maintenance/warranty', [$mt, 'warranty'])->name('maintenance.warranty');
    Route::post('/maintenance/orders/{id}/{do}', [$mt, 'orderDo'])->whereIn('do', ['start', 'hold', 'complete', 'cancel'])->name('maintenance.order.do');
    Route::post('/maintenance/schedules/{id}/make', [$mt, 'scheduleMake'])->name('maintenance.schedule.make');

    $sc = \App\Http\Controllers\SecurityController::class;
    Route::get('/security/inside', [$sc, 'inside'])->name('security.inside');
    Route::get('/security/keys', [$sc, 'keys'])->name('security.keys');
    Route::post('/security/{register}/{id}/{do}', [$sc, 'act'])->whereIn('register', ['visitors', 'incidents', 'patrols', 'access_log'])->name('security.act');

    $mk = \App\Http\Controllers\MarketingController::class;
    Route::get('/marketing/promo', [$mk, 'promo'])->name('marketing.promo');
    Route::get('/marketing/widget', [$mk, 'widget'])->name('marketing.widget');
    Route::get('/marketing/segments/{id}', [$mk, 'segment'])->name('marketing.segment');
    Route::post('/marketing/campaigns/{id}/{do}', [$mk, 'campaignDo'])->whereIn('do', ['schedule', 'send', 'cancel'])->name('marketing.campaign.do');
    Route::post('/marketing/posts/{id}/{do}', [$mk, 'postDo'])->whereIn('do', ['schedule', 'posted', 'cancel'])->name('marketing.post.do');

    $ms = \App\Http\Controllers\MessagesController::class;
    Route::get('/messages/chat', [$ms, 'chat'])->name('messages.chat');
    Route::get('/messages/chat/{id}', [$ms, 'thread'])->name('messages.thread');
    Route::post('/messages/chat/{id}', [$ms, 'send'])->name('messages.send');
    Route::get('/messages/transfers', [$ms, 'transfers'])->name('messages.transfers');
    Route::post('/messages/transfers/{id}/{do}', [$ms, 'transferDo'])->whereIn('do', ['receive', 'return', 'resend'])->name('messages.transfer.do');
    Route::post('/messages/calls/{id}/done', [$ms, 'callDone'])->name('messages.call.done');
    Route::post('/messages/notices/{id}/send', [$ms, 'noticeSend'])->name('messages.notice.send');
    Route::get('/messages/reminders', [$ms, 'reminders'])->name('messages.reminders');
    Route::post('/messages/reminders/notify', [$ms, 'remindersNotify'])->name('messages.reminders.notify');
    Route::post('/messages/reminders/{id}/{do}', [$ms, 'reminderDo'])->whereIn('do', ['done', 'snooze', 'cancel'])->name('messages.reminder.do');
    $cn = \App\Http\Controllers\ChainController::class;
    Route::get('/chain/dashboard', [$cn, 'dashboard'])->name('chain.dashboard');
    Route::get('/chain/compare', [$cn, 'compare'])->name('chain.compare');

    $ch = \App\Http\Controllers\ChartsController::class;
    Route::get('/charts', [$ch, 'hub'])->name('charts.hub');
    Route::get('/charts/overview', [$ch, 'overview'])->name('charts.overview');
    Route::get('/charts/gallery', [$ch, 'gallery'])->name('charts.gallery');
    Route::get('/charts/data/{id}', [$ch, 'data'])->where('id', '[a-z0-9_-]+')->name('charts.data');

    $rp = \App\Http\Controllers\ReportsController::class;
    foreach (['occupancy', 'departments', 'flash', 'pace', 'costs', 'ageing'] as $rpt) {
        Route::get('/reports/' . $rpt, [$rp, 'show'])->defaults('report', $rpt)->name('reports.' . $rpt);
    }
    Route::get('/reports/export', [$rp, 'export'])->name('reports.export');
    Route::get('/reports/csv/{report}', [$rp, 'csv'])->name('reports.csv');

    $sd = \App\Http\Controllers\StandardsController::class;
    Route::get('/standards/inspect', [$sd, 'inspect'])->name('standards.inspect');
    Route::post('/standards/inspect', [$sd, 'save'])->name('standards.inspect.save');
    Route::get('/standards/board', [$sd, 'board'])->name('standards.board');
    Route::get('/spa/day', [\App\Http\Controllers\SpaController::class, 'day'])->name('spa.day');

    $rv = \App\Http\Controllers\RevenueController::class;
    Route::get('/revenue/strategy', [$rv, 'strategy'])->name('revenue.strategy');
    Route::post('/revenue/strategy', [$rv, 'apply'])->name('revenue.strategy.apply');
    Route::get('/revenue/forecast', [$rv, 'forecast'])->name('revenue.forecast');
    Route::get('/revenue/compare', [$rv, 'compare'])->name('revenue.compare');

    $ch = \App\Http\Controllers\ChannelController::class;
    Route::get('/channel/push', [$ch, 'push'])->name('channel.push');
    Route::post('/channel/push', [$ch, 'pushPrepare'])->name('channel.push.prepare');
    Route::get('/channel/push/download', [$ch, 'pushDownload'])->name('channel.push.download');
    Route::post('/channel/push/{id}/sent', [$ch, 'sent'])->name('channel.push.sent');
    Route::get('/channel/log', [$ch, 'log'])->name('channel.log');
    Route::post('/channel/bookings/{id}/{do}', [$ch, 'bookingDo'])->whereIn('do', ['book', 'cancel'])->name('channel.booking.do');

    $nw = \App\Http\Controllers\NetworkController::class;
    Route::get('/network/links', [$nw, 'links'])->name('network.links');
    Route::get('/network/tasks', [$nw, 'tasks'])->name('network.tasks');
    Route::get('/network/hotels', [$nw, 'hotels'])->name('network.hotels');
    Route::get('/network/earnings', [$nw, 'earnings'])->name('network.earnings');
    Route::get('/network/wallet', [$nw, 'wallet'])->name('network.wallet');
    Route::get('/network/payouts', [$nw, 'payouts'])->name('network.payouts');
    Route::post('/network/payouts', [$nw, 'payoutRequest'])->name('network.payouts.request');
    Route::post('/network/payouts/{id}/cancel', [$nw, 'payoutCancel'])->name('network.payouts.cancel');

    $sb = \App\Http\Controllers\SubscriptionController::class;
    Route::get('/subscription/plan', [$sb, 'plan'])->name('subscription.plan');
    Route::post('/subscription/plan', [$sb, 'choose'])->name('subscription.plan.choose');
    Route::get('/subscription/trial', [$sb, 'trial'])->name('subscription.trial');
    Route::get('/subscription/invoices', [$sb, 'invoices'])->name('subscription.invoices');
    Route::post('/subscription/invoices/{id}/void', [$sb, 'invoiceVoid'])->name('subscription.invoices.void');
    Route::get('/subscription/methods', [$sb, 'methods'])->name('subscription.methods');
    Route::post('/subscription/methods', [$sb, 'methodStore'])->name('subscription.methods.store');
    Route::post('/subscription/methods/{id}/delete', [$sb, 'methodDelete'])->name('subscription.methods.delete');
    Route::get('/subscription/usage', [$sb, 'usage'])->name('subscription.usage');

    $bq = \App\Http\Controllers\BanquetController::class;
    Route::get('/banquets/orders', [$bq, 'orders'])->name('banquets.orders');
    Route::get('/banquets/billing', [$bq, 'billing'])->name('banquets.billing');
    Route::post('/banquets/events/{id}/line', [$bq, 'lineAdd'])->name('banquets.line');
    Route::post('/banquets/lines/{id}/remove', [$bq, 'lineRemove'])->name('banquets.line.remove');
    Route::post('/banquets/events/{id}/pay', [$bq, 'pay'])->name('banquets.pay');
    Route::post('/banquets/events/{id}/confirm', [$bq, 'confirm'])->name('banquets.confirm');
    Route::post('/banquets/events/{id}/cancel', [$bq, 'cancel'])->name('banquets.cancel');
    Route::post('/banquets/events/{id}/complete', [$bq, 'complete'])->name('banquets.complete');
    Route::post('/banquets/enquiries/{id}/convert', [$bq, 'convert'])->name('banquets.enquiry.convert');
    Route::get('/operations', [\App\Http\Controllers\OperationsController::class, 'overview'])->name('operations.overview');
    $pc = \App\Http\Controllers\PurchasingController::class;
    Route::get('/purchasing/approvals', [$pc, 'approvals'])->name('purchasing.approvals');
    Route::post('/purchasing/requests/{id}/approve', [$pc, 'requestApprove'])->name('purchasing.request.approve');
    Route::post('/purchasing/requests/{id}/reject', [$pc, 'requestReject'])->name('purchasing.request.reject');
    Route::post('/purchasing/requests/{id}/order', [$pc, 'requestOrder'])->name('purchasing.request.order');
    Route::post('/purchasing/orders/{id}/line', [$pc, 'lineAdd'])->name('purchasing.order.line');
    Route::post('/purchasing/lines/{id}/remove', [$pc, 'lineRemove'])->name('purchasing.line.remove');
    Route::post('/purchasing/orders/{id}/submit', [$pc, 'orderSubmit'])->name('purchasing.order.submit');
    Route::post('/purchasing/orders/{id}/approve', [$pc, 'orderApprove'])->name('purchasing.order.approve');
    Route::post('/purchasing/orders/{id}/back', [$pc, 'orderBack'])->name('purchasing.order.back');
    Route::post('/purchasing/orders/{id}/cancel', [$pc, 'orderCancel'])->name('purchasing.order.cancel');
    Route::get('/purchasing/receipt', [$pc, 'receipt'])->name('purchasing.receipt');
    Route::post('/purchasing/receipt/{id}', [$pc, 'receiptPost'])->name('purchasing.receipt.post');
    Route::post('/purchasing/bills/{id}/pay', [$pc, 'billPay'])->name('purchasing.bill.pay');
    Route::get('/purchasing/returns', [$pc, 'returns'])->name('purchasing.returns');
    Route::post('/purchasing/lines/{id}/return', [$pc, 'returnPost'])->name('purchasing.return');
    Route::get('/purchasing/portal', [$pc, 'portal'])->name('purchasing.portal');
    Route::post('/purchasing/portal/{id}/on', [$pc, 'portalOn'])->name('purchasing.portal.on');
    Route::post('/purchasing/portal/{id}/off', [$pc, 'portalOff'])->name('purchasing.portal.off');

    // Inventory & Stores (permissions are checked inside StockController)
    $st = \App\Http\Controllers\StockController::class;
    Route::get('/inventory/balance', [$st, 'balance'])->name('inventory.balance');
    Route::get('/inventory/batches', [$st, 'batches'])->name('inventory.batches');
    Route::get('/inventory/alerts', [$st, 'alerts'])->name('inventory.alerts');
    Route::get('/inventory/count', [$st, 'count'])->name('inventory.count');
    Route::post('/inventory/count', [$st, 'countPost'])->name('inventory.count.post');
    Route::get('/inventory/receive', [$st, 'form'])->defaults('mode', 'receive')->name('inventory.receive');
    Route::post('/inventory/receive', [$st, 'formPost'])->defaults('mode', 'receive')->name('inventory.receive.post');
    Route::get('/inventory/issue', [$st, 'form'])->defaults('mode', 'issue')->name('inventory.issue');
    Route::post('/inventory/issue', [$st, 'formPost'])->defaults('mode', 'issue')->name('inventory.issue.post');
    Route::get('/inventory/transfer', [$st, 'form'])->defaults('mode', 'transfer')->name('inventory.transfer');
    Route::post('/inventory/transfer', [$st, 'formPost'])->defaults('mode', 'transfer')->name('inventory.transfer.post');
    Route::get('/inventory/adjust', [$st, 'form'])->defaults('mode', 'adjust')->name('inventory.adjust');
    Route::post('/inventory/adjust', [$st, 'formPost'])->defaults('mode', 'adjust')->name('inventory.adjust.post');

    // Housekeeping & Laundry (permissions are checked inside HousekeepingController)
    $hk = \App\Http\Controllers\HousekeepingController::class;
    Route::get('/housekeeping/board', [$hk, 'board'])->name('housekeeping.board');
    Route::post('/housekeeping/rooms/{id}/status', [$hk, 'status'])->name('housekeeping.status');
    Route::post('/housekeeping/tasks/generate', [$hk, 'generate'])->name('housekeeping.tasks.generate');
    Route::post('/housekeeping/tasks/{id}/start', [$hk, 'taskStart'])->name('housekeeping.task.start');
    Route::post('/housekeeping/tasks/{id}/done', [$hk, 'taskDone'])->name('housekeeping.task.done');
    Route::post('/housekeeping/tasks/{id}/cancel', [$hk, 'taskCancel'])->name('housekeeping.task.cancel');
    Route::get('/housekeeping/minibar', [$hk, 'minibar'])->name('housekeeping.minibar');
    Route::post('/housekeeping/minibar', [$hk, 'minibarPost'])->name('housekeeping.minibar.post');
    Route::post('/housekeeping/laundry/{id}/advance', [$hk, 'laundryAdvance'])->name('housekeeping.laundry.advance');

    // Billing and Folio (permissions are checked inside BillingController)
    $billing = \App\Http\Controllers\BillingController::class;
    Route::get('/billing/windows', [$billing, 'windows'])->name('billing.windows');
    Route::get('/billing/statements', [$billing, 'statements'])->name('billing.statements');
    Route::get('/billing/reservations/{id}/folio', [$billing, 'open'])->name('billing.folio.open');
    Route::post('/billing/folios/{id}/charge', [$billing, 'charge'])->name('billing.charge');
    Route::post('/billing/folios/{id}/payment', [$billing, 'payment'])->name('billing.payment');
    Route::post('/billing/folios/{id}/charges/{cid}/move', [$billing, 'move'])->name('billing.move');
    Route::post('/billing/folios/{id}/charges/{cid}/void', [$billing, 'void'])->name('billing.void');
    Route::post('/billing/folios/{id}/close', [$billing, 'close'])->name('billing.close');
    Route::post('/billing/deposits/{id}/apply', [$billing, 'depositApply'])->name('billing.deposit.apply');
    Route::post('/billing/deposits/{id}/refund', [$billing, 'depositRefund'])->name('billing.deposit.refund');
    Route::post('/billing/invoices/{id}/credit', [$billing, 'creditNote'])->name('billing.credit');

    Route::prefix('r/{register}')->group(function () {
        Route::get('/new', [RecordController::class, 'create'])->name('records.create');
        Route::post('/', [RecordController::class, 'store'])->name('records.store');
        Route::get('/print', [RecordController::class, 'print'])->name('records.print');
        Route::get('/pdf', [RecordController::class, 'pdf'])->name('records.pdf');
        Route::get('/export/{format}', [RecordController::class, 'export'])->where('format', 'csv|xlsx')->name('records.export');
        Route::get('/import', [RecordController::class, 'importForm'])->name('records.import');
        Route::get('/import/template', [RecordController::class, 'importTemplate'])->name('records.import.template');
        Route::post('/import', [RecordController::class, 'importStore'])->name('records.import.store');
        Route::post('/bulk-delete', [RecordController::class, 'bulkDelete'])->name('records.bulk');
        Route::get('/{id}', [RecordController::class, 'show'])->name('records.show');
        Route::get('/{id}/edit', [RecordController::class, 'edit'])->name('records.edit');
        Route::put('/{id}', [RecordController::class, 'update'])->name('records.update');
        Route::delete('/{id}', [RecordController::class, 'destroy'])->name('records.destroy');
        Route::post('/{id}/restore', [RecordController::class, 'restore'])->name('records.restore');
        Route::get('/{id}/file/{field}', [RecordController::class, 'file'])->where('field', '[a-z_]+')->name('records.file');
    });
});

// ---- Platform console: Platform Owner (Original) and (Staff) only ---------------------------------------------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.locale', 'dahiinn.password', 'dahiinn.platform'])
    ->prefix('platform')->name('platform.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/demo', [\App\Http\Controllers\DemoController::class, 'platformIndex'])->name('demo');
        Route::put('/demo', [\App\Http\Controllers\DemoController::class, 'platformSave'])->name('demo.update');
        Route::post('/demo/purge', [\App\Http\Controllers\DemoController::class, 'platformPurge'])->name('demo.purge');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{id}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{id}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{id}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{id}/status', [AccountController::class, 'status'])->name('accounts.status');
        Route::delete('/accounts/{id}', [AccountController::class, 'destroy'])->name('accounts.destroy');
        Route::post('/accounts/{id}/restore', [AccountController::class, 'restore'])->name('accounts.restore');
        Route::post('/accounts/{id}/workspace', [AccountController::class, 'workspace'])->name('accounts.workspace');
        Route::post('/workspace/close', [AccountController::class, 'closeWorkspace'])->name('workspace.close');

        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{id}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{id}', [PlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{id}', [PlanController::class, 'destroy'])->name('plans.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{id}/status', [UserController::class, 'status'])->name('users.status');
        Route::post('/users/{id}/reset-password', [UserController::class, 'reset'])->name('users.reset');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');

        Route::get('/sign-ins', [SignInController::class, 'index'])->name('signins');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
        Route::post('/activity/verify', [ActivityController::class, 'verify'])->name('activity.verify');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/network/payments', [PlatformNetworkController::class, 'payments'])->name('network.payments');
        Route::post('/network/payments', [PlatformNetworkController::class, 'paymentStore'])->name('network.payments.store');
        Route::get('/network/referrals', [PlatformNetworkController::class, 'referrals'])->name('network.referrals');
        Route::post('/network/referrals/{id}', [PlatformNetworkController::class, 'referralSet'])->name('network.referrals.set');
        Route::get('/network/payouts', [PlatformNetworkController::class, 'payouts'])->name('network.payouts');
        Route::post('/network/payouts/{id}/{do}', [PlatformNetworkController::class, 'payoutDo'])->whereIn('do', ['pay', 'reject'])->name('network.payouts.do');
        Route::get('/network/tasks', [PlatformNetworkController::class, 'tasks'])->name('network.tasks');
        Route::post('/network/tasks', [PlatformNetworkController::class, 'taskStore'])->name('network.tasks.store');
        Route::post('/network/tasks/award', [PlatformNetworkController::class, 'taskAward'])->name('network.tasks.award');
        Route::post('/network/tasks/{id}/toggle', [PlatformNetworkController::class, 'taskToggle'])->name('network.tasks.toggle');

        Route::get('/subscription/invoices', [PlatformSubscriptionController::class, 'invoices'])->name('subscription.invoices');
        Route::post('/subscription/invoices/{id}/pay', [PlatformSubscriptionController::class, 'invoicePay'])->name('subscription.invoices.pay');
        Route::post('/subscription/invoices/{id}/void', [PlatformSubscriptionController::class, 'invoiceVoid'])->name('subscription.invoices.void');
        Route::get('/subscription/subscriptions', [PlatformSubscriptionController::class, 'subscriptions'])->name('subscription.subscriptions');
        Route::post('/subscription/subscriptions/{id}/trial', [PlatformSubscriptionController::class, 'trialExtend'])->name('subscription.trial.extend');
    });

// Dahiinn phone receptionist: Twilio calls these two addresses. No sign-in and no CSRF token; the signature is checked inside (sub-phase 10.5).
Route::post('/twilio/voice', [\App\Http\Controllers\PhoneWebhookController::class, 'voice'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('twilio.voice');
Route::post('/twilio/turn', [\App\Http\Controllers\PhoneWebhookController::class, 'turn'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('twilio.turn');

// The Twilio addresses never carry a CSRF token (their signature is checked instead).
foreach (['\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', '\Illuminate\Foundation\Http\Middleware\PreventRequestForgery', '\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken'] as $dahCsrf) {
    if (class_exists($dahCsrf) && method_exists($dahCsrf, 'except')) {
        $dahCsrf::except(['twilio/voice', 'twilio/turn']);
    }
}

// Cameras and recorders report events here (GET or POST). No sign-in and no CSRF token; the secret token is checked inside (sub-phase 10.7).
Route::match(['get', 'post'], '/camera/event/{id}', [\App\Http\Controllers\CameraWebhookController::class, 'event'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('camera.event');
foreach (['\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', '\Illuminate\Foundation\Http\Middleware\PreventRequestForgery', '\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken'] as $dahCamCsrf) {
    if (class_exists($dahCamCsrf) && method_exists($dahCamCsrf, 'except')) {
        $dahCamCsrf::except(['camera/event/*']);
    }
}

// The Attendance app talks to these addresses (sub-phase 10.10). No sign-in and no CSRF token: the phone's secret key is checked inside.
Route::get('/get-attendance-app', [\App\Http\Controllers\AttendanceApiController::class, 'getApp'])->middleware('throttle:60,1')->name('attendance.get');
Route::get('/get-attendance-app/apk', [\App\Http\Controllers\AttendanceApiController::class, 'apk'])->middleware('throttle:20,1')->name('attendance.apk');
Route::post('/api/attendance/pair', [\App\Http\Controllers\AttendanceApiController::class, 'pair'])->middleware('throttle:10,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('attendance.api.pair');
Route::post('/api/attendance/status', [\App\Http\Controllers\AttendanceApiController::class, 'status'])->middleware('throttle:60,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('attendance.api.status');
Route::post('/api/attendance/punch', [\App\Http\Controllers\AttendanceApiController::class, 'punch'])->middleware('throttle:20,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('attendance.api.punch');
Route::post('/api/attendance/unpair', [\App\Http\Controllers\AttendanceApiController::class, 'unpair'])->middleware('throttle:10,1')
    ->withoutMiddleware(array_values(array_filter([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class], 'class_exists')))
    ->name('attendance.api.unpair');
foreach (['\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', '\Illuminate\Foundation\Http\Middleware\PreventRequestForgery', '\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken'] as $dahAttCsrf) {
    if (class_exists($dahAttCsrf) && method_exists($dahAttCsrf, 'except')) {
        $dahAttCsrf::except(['api/attendance/*']);
    }
}
