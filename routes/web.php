<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CacheClearController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/* ----------------------------- Public website ----------------------------- */
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about-yatra', [PublicController::class, 'about'])->name('about');
Route::get('/yatra-schedule', [PublicController::class, 'schedule'])->name('schedule');
Route::get('/destinations/{destination:slug}', [PublicController::class, 'destination'])->name('destination');
Route::get('/gallery', [PublicController::class, 'gallery'])->name('gallery');
Route::get('/contact-us', [PublicController::class, 'contact'])->name('contact');
Route::get('/install-app', [PublicController::class, 'install'])->name('install');
Route::get('/developer', [PublicController::class, 'developer'])->name('developer');
Route::get('/page/{page}', [PublicController::class, 'page'])->name('page');
Route::get('/lang/{locale}', [PublicController::class, 'locale'])->name('locale');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');

/* One-click cache clear for hosts without a terminal (needs CACHE_CLEAR_KEY in .env; no session/DB used) */
Route::get('/cache/clear-cache', CacheClearController::class)->withoutMiddleware('web')->name('cache.clear');

/* Uploaded public images (logo, banners, photos) - served without the storage symlink */
Route::get('/media/{path}', MediaController::class)->where('path', '.+')->withoutMiddleware('web')->name('media');

/* PWA: installable app support */
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sw.js', [PwaController::class, 'worker'])->name('pwa.worker');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::get('/book-ticket', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book-ticket', [BookingController::class, 'store'])->middleware('throttle:booking-submit')->name('booking.store');
Route::get('/thank-you/{accessKey}', [BookingController::class, 'thanks'])->name('booking.thanks');
Route::get('/ticket/{accessKey}/download', [BookingController::class, 'ticketPdf'])->name('ticket.download');
Route::get('/ticket/{accessKey}/print', [BookingController::class, 'ticketView'])->name('ticket.print');
Route::get('/receipt/{accessKey}/{payment}/download', [BookingController::class, 'receiptPdf'])->name('receipt.download');
Route::get('/receipt/{accessKey}/{payment}/print', [BookingController::class, 'receiptView'])->name('receipt.print');

Route::get('/booking-status', [StatusController::class, 'form'])->name('booking.status');
Route::post('/booking-status/token', [StatusController::class, 'tokenLookup'])->middleware('throttle:status-lookup')->name('booking.status.token');
Route::post('/booking-status/otp', [StatusController::class, 'sendOtp'])->middleware('throttle:status-lookup')->name('booking.status.otp');
Route::post('/booking-status/verify', [StatusController::class, 'verify'])->middleware('throttle:status-lookup')->name('booking.status.verify');
Route::post('/booking-status/reset', [StatusController::class, 'reset'])->name('booking.status.reset');
Route::get('/booking-status/result', [StatusController::class, 'result'])->name('booking.result');
Route::get('/my-booking/{accessKey}', [StatusController::class, 'privateLink'])->middleware('throttle:status-lookup')->name('booking.private');

/* --------------------------------- Admin --------------------------------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1');
        Route::get('forgot-password', [Admin\AuthController::class, 'showForgot'])->name('password.request');
        Route::post('forgot-password', [Admin\AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}', [Admin\AuthController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [Admin\AuthController::class, 'reset'])->name('password.update');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('force-password', [Admin\AuthController::class, 'showForcePassword'])->name('password.force');
        Route::post('force-password', [Admin\AuthController::class, 'forcePassword'])->name('password.force.update');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');   // permission-aware inside
        Route::get('verify/{token}', [Admin\BookingAdminController::class, 'verify'])->name('verify')->middleware('perm:bookings.view,passengers.view');

        // Profile: every signed-in staff member (own account only)
        Route::get('profile', [Admin\AuthController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\AuthController::class, 'updateProfile'])->name('profile.update');
        Route::put('profile/password', [Admin\AuthController::class, 'changePassword'])->name('profile.password');

        // Bookings (record-level checks happen in BookingPolicy)
        Route::middleware('perm:bookings.view,passengers.view')->group(function () {
            Route::get('bookings', [Admin\BookingAdminController::class, 'index'])->name('bookings.index');
            Route::get('bookings/list/{scope}', [Admin\BookingAdminController::class, 'index'])->whereIn('scope', ['passengers', 'confirmed', 'pending', 'cancelled'])->name('bookings.scope');
            Route::get('bookings/{booking}', [Admin\BookingAdminController::class, 'show'])->name('bookings.show')->whereNumber('booking');
        });
        Route::get('bookings-id-cards', [Admin\BookingAdminController::class, 'idCards'])->name('bookings.idcards')->middleware('perm:tickets.download');
        Route::get('bookings-export', [Admin\BookingAdminController::class, 'export'])->name('bookings.export')->middleware('can:reports.export');
        Route::get('bookings/create', [Admin\BookingAdminController::class, 'create'])->name('bookings.create')->middleware('can:bookings.create');
        Route::post('bookings', [Admin\BookingAdminController::class, 'store'])->name('bookings.store')->middleware('can:bookings.create');
        Route::get('bookings/{booking}/edit', [Admin\BookingAdminController::class, 'edit'])->name('bookings.edit')->middleware('perm:passengers.edit,bookings.edit');
        Route::put('bookings/{booking}', [Admin\BookingAdminController::class, 'update'])->name('bookings.update')->middleware('perm:passengers.edit,bookings.edit');
        Route::post('bookings/{booking}/status', [Admin\BookingAdminController::class, 'status'])->name('bookings.status')->middleware('can:booking_status.manage');
        Route::post('bookings/{booking}/confirm', [Admin\BookingAdminController::class, 'confirm'])->name('bookings.confirm')->middleware('can:bookings.confirm');
        Route::post('bookings/{booking}/cancel', [Admin\BookingAdminController::class, 'cancel'])->name('bookings.cancel')->middleware('can:bookings.cancel');
        Route::delete('bookings/{booking}', [Admin\BookingAdminController::class, 'destroy'])->name('bookings.destroy')->middleware('can:bookings.delete');
        Route::post('bookings/{booking}/aadhaar', [Admin\BookingAdminController::class, 'setAadhaar'])->name('bookings.aadhaar')->middleware('perm:passengers.edit,bookings.edit');
        Route::post('bookings/{booking}/documents', [Admin\BookingAdminController::class, 'uploadDocument'])->name('bookings.documents.upload')->middleware('perm:documents.create,documents.edit');
        Route::post('bookings/{booking}/archive', [Admin\BookingAdminController::class, 'archive'])->name('bookings.archive')->middleware('can:bookings.archive');
        Route::get('bookings/{booking}/id-card', [Admin\IdCardController::class, 'show'])->name('bookings.idcard')->middleware('perm:tickets.download');
        Route::get('bookings/{booking}/ticket', [Admin\BookingAdminController::class, 'ticket'])->name('bookings.ticket')->middleware('perm:tickets.download,tickets.print');

        // Payments, refunds & receipts
        Route::get('payments', [Admin\PaymentAdminController::class, 'index'])->name('payments.index')->middleware('can:payments.view');
        Route::get('receipts', [Admin\PaymentAdminController::class, 'receipts'])->name('payments.receipts')->middleware('can:receipts.view');
        Route::post('bookings/{booking}/payments', [Admin\PaymentAdminController::class, 'store'])->name('payments.store')->middleware('can:payments.create');
        Route::post('bookings/{booking}/refunds', [Admin\PaymentAdminController::class, 'refund'])->name('payments.refund')->middleware('can:refunds.create');
        Route::post('bookings/{booking}/fee', [Admin\PaymentAdminController::class, 'fee'])->name('payments.fee')->middleware('can:payments.approve');
        Route::post('payments/{payment}/correct', [Admin\PaymentAdminController::class, 'correct'])->name('payments.correct')->middleware('can:payments.edit');
        Route::post('adjustments/{adjustment}/decide', [Admin\PaymentAdminController::class, 'decideAdjustment'])->name('adjustments.decide')->middleware('can:payments.approve');
        Route::delete('payments/{payment}', [Admin\PaymentAdminController::class, 'destroyPayment'])->name('payments.destroy');
        Route::delete('refunds/{refund}', [Admin\PaymentAdminController::class, 'destroyRefund'])->name('refunds.destroy');
        Route::get('refunds', [Admin\PaymentAdminController::class, 'refunds'])->name('refunds.index')->middleware('can:refunds.view');
        Route::post('refunds/{refund}/decide', [Admin\PaymentAdminController::class, 'decideRefund'])->name('refunds.decide')->middleware('can:refunds.approve');
        Route::get('receipts/{payment}', [Admin\PaymentAdminController::class, 'receipt'])->name('receipts.show')->middleware('perm:receipts.print,receipts.view');
        Route::get('receipts/{payment}/download', [Admin\PaymentAdminController::class, 'receiptDownload'])->name('receipts.download')->middleware('can:receipts.download');

        // Documents + verification
        Route::get('documents', [Admin\DocumentController::class, 'index'])->name('documents.index')->middleware('can:documents.view');
        Route::get('document-verification', [Admin\DocumentController::class, 'verification'])->name('documents.verification')->middleware('can:doc_verification.view');
        Route::post('documents/{document}/decide', [Admin\DocumentController::class, 'decide'])->name('documents.decide')->middleware('perm:doc_verification.verify,doc_verification.approve,doc_verification.reject');
        Route::get('documents/{document}', [Admin\DocumentController::class, 'show'])->name('documents.show')->middleware('perm:documents.view,doc_verification.view');
        Route::get('documents/{document}/download', [Admin\DocumentController::class, 'download'])->name('documents.download')->middleware('can:documents.download');
        Route::delete('documents/{document}', [Admin\DocumentController::class, 'destroy'])->name('documents.destroy')->middleware('can:documents.delete');

        // Schedule / destinations / gallery
        Route::get('schedule', [Admin\ContentController::class, 'schedules'])->name('schedule')->middleware('can:schedule.view');
        Route::get('schedule/{schedule}/edit', [Admin\ContentController::class, 'scheduleEdit'])->name('schedule.edit')->middleware('can:schedule.edit');
        Route::post('schedule', [Admin\ContentController::class, 'scheduleSave'])->name('schedule.store')->middleware('can:schedule.create');
        Route::put('schedule/{schedule}', [Admin\ContentController::class, 'scheduleSave'])->name('schedule.update')->middleware('can:schedule.edit');
        Route::delete('schedule/{schedule}', [Admin\ContentController::class, 'scheduleDelete'])->name('schedule.destroy')->middleware('can:schedule.delete');

        Route::get('destinations', [Admin\ContentController::class, 'destinations'])->name('destinations')->middleware('can:destinations.view');
        Route::get('destinations/create', [Admin\ContentController::class, 'destinationForm'])->name('destinations.create')->middleware('can:destinations.create');
        Route::post('destinations', [Admin\ContentController::class, 'destinationSave'])->name('destinations.store')->middleware('can:destinations.create');
        Route::get('destinations/{destination}/edit', [Admin\ContentController::class, 'destinationForm'])->name('destinations.edit')->middleware('can:destinations.edit');
        Route::put('destinations/{destination}', [Admin\ContentController::class, 'destinationSave'])->name('destinations.update')->middleware('can:destinations.edit');
        Route::delete('destinations/{destination}', [Admin\ContentController::class, 'destinationDelete'])->name('destinations.destroy')->middleware('can:destinations.delete');

        Route::get('gallery', [Admin\ContentController::class, 'gallery'])->name('gallery')->middleware('can:gallery.view');
        Route::post('gallery', [Admin\ContentController::class, 'galleryStore'])->name('gallery.store')->middleware('can:gallery.create');
        Route::post('gallery/{gallery}/toggle', [Admin\ContentController::class, 'galleryToggle'])->name('gallery.toggle')->middleware('can:gallery.edit');
        Route::delete('gallery/{gallery}', [Admin\ContentController::class, 'galleryDelete'])->name('gallery.destroy')->middleware('can:gallery.delete');

        // Content, settings, reports, audit
        Route::get('content', [Admin\SettingsController::class, 'content'])->name('content')->middleware('can:content.view');
        Route::put('content', [Admin\SettingsController::class, 'updateContent'])->name('content.update')->middleware('can:content.edit');
        Route::get('texts', [Admin\SettingsController::class, 'texts'])->name('texts')->middleware('can:content.view');
        Route::put('texts', [Admin\SettingsController::class, 'updateTexts'])->name('texts.update')->middleware('can:content.edit');
        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings')->middleware('can:settings.manage');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update')->middleware('can:settings.manage');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports')->middleware('can:reports.view');
        Route::get('reports/{type}', [Admin\ReportController::class, 'run'])->name('reports.run')->middleware('can:reports.view');
        Route::get('audit-logs', [Admin\AuditController::class, 'index'])->name('audit')->middleware('can:audit.view');

        // ---------------- Staff & Access Control ----------------
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('/', [Admin\StaffController::class, 'index'])->name('index')->middleware('can:staff.view');
            Route::get('create', [Admin\StaffController::class, 'create'])->name('create')->middleware('can:staff.create');
            Route::post('/', [Admin\StaffController::class, 'store'])->name('store')->middleware('can:staff.create');
            Route::get('activity', [Admin\StaffReportController::class, 'activity'])->name('activity')->middleware('can:audit.view');
            Route::get('performance', [Admin\StaffReportController::class, 'performance'])->name('performance')->middleware('can:staff.view');
            Route::get('payment-reports', [Admin\StaffReportController::class, 'payments'])->name('payments')->middleware('perm:payments.view,staff.view');
            Route::post('payment-reports/reconcile', [Admin\StaffReportController::class, 'reconcile'])->name('reconcile')->middleware('can:payments.approve');
            Route::get('assignments', [Admin\AssignmentController::class, 'index'])->name('assignments')->middleware('can:staff.assign');
            Route::post('assignments', [Admin\AssignmentController::class, 'store'])->name('assignments.store')->middleware('can:staff.assign');
            Route::delete('assignments', [Admin\AssignmentController::class, 'destroy'])->name('assignments.destroy')->middleware('can:staff.assign');
            Route::get('{user}', [Admin\StaffController::class, 'show'])->name('show')->middleware('can:staff.view')->whereNumber('user');
            Route::get('{user}/edit', [Admin\StaffController::class, 'edit'])->name('edit')->middleware('can:staff.edit');
            Route::put('{user}', [Admin\StaffController::class, 'update'])->name('update')->middleware('can:staff.edit');
            Route::post('{user}/status', [Admin\StaffController::class, 'status'])->name('status')->middleware('can:staff.deactivate');
            Route::post('{user}/archive', [Admin\StaffController::class, 'archive'])->name('archive')->middleware('can:staff.archive');
            Route::post('{user}/reset-password', [Admin\StaffController::class, 'resetPassword'])->name('reset')->middleware('can:staff.reset_password');
            Route::post('{user}/revoke-sessions', [Admin\StaffController::class, 'revoke'])->name('revoke')->middleware('can:staff.deactivate');
            Route::get('{user}/permissions', [Admin\StaffController::class, 'permissions'])->name('permissions')->middleware('can:permissions.view');
            Route::put('{user}/permissions', [Admin\StaffController::class, 'updatePermissions'])->name('permissions.update')->middleware('can:permissions.manage');
        });

        Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash');
        Route::post('trash/bookings/{id}/restore', [Admin\TrashController::class, 'restoreBooking'])->name('trash.bookings.restore')->whereNumber('id');
        Route::delete('trash/bookings/{id}', [Admin\TrashController::class, 'purgeBooking'])->name('trash.bookings.purge')->whereNumber('id');
        Route::post('trash/staff/{id}/restore', [Admin\TrashController::class, 'restoreStaff'])->name('trash.staff.restore')->whereNumber('id');
        Route::delete('staff/{user}', [Admin\TrashController::class, 'destroyStaff'])->name('staff.destroy')->whereNumber('user');

        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [Admin\RoleController::class, 'index'])->name('index')->middleware('can:roles.view');
            Route::get('create', [Admin\RoleController::class, 'create'])->name('create')->middleware('can:roles.manage');
            Route::post('/', [Admin\RoleController::class, 'store'])->name('store')->middleware('can:roles.manage');
            Route::get('{role}/edit', [Admin\RoleController::class, 'edit'])->name('edit')->middleware('can:roles.view');
            Route::put('{role}', [Admin\RoleController::class, 'update'])->name('update')->middleware('can:roles.manage');
            Route::delete('{role}', [Admin\RoleController::class, 'destroy'])->name('destroy')->middleware('can:roles.manage');
            Route::get('{role}/permissions', [Admin\RoleController::class, 'permissions'])->name('permissions')->middleware('can:permissions.view');
        });
        Route::get('module-permissions', [Admin\RoleController::class, 'catalog'])->name('modules')->middleware('can:permissions.view');
        Route::post('module-permissions/sync', [Admin\RoleController::class, 'sync'])->name('modules.sync')->middleware('can:permissions.manage');
        Route::get('individual-permissions', [Admin\StaffController::class, 'individual'])->name('individual')->middleware('can:permissions.view');

        // Exports/records scoped to a booking or staff-wise
        Route::get('booking-search', [Admin\AssignmentController::class, 'search'])->name('booking.search')->middleware('can:staff.assign');
    });
});
