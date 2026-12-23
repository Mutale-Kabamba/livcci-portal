<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LencoPaymentController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\RoleSwitchController;
use Illuminate\Support\Facades\Route;

// Search engines
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('robots');

// Public Website Routes
Route::get('/', [AdminController::class, 'showHome'])->name('home');
Route::get('/about', [AdminController::class, 'showAbout'])->name('about');
Route::get('/sectors', [AdminController::class, 'showSectors'])->name('sectors');
Route::get('/leadership', [AdminController::class, 'showLeadership'])->name('leadership');
Route::get('/membership', [AdminController::class, 'showMembership'])->name('membership');
Route::get('/strategic-goals', [AdminController::class, 'showStrategicGoals'])->name('strategic-goals');
Route::get('/strategic-goals/{slug}', [AdminController::class, 'showStrategicGoalDetail'])->name('strategic-goals.detail');
Route::get('/news', [AdminController::class, 'showNews'])->name('news');
Route::get('/news/{event:slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/publications', [PublicationController::class, 'index'])->name('publications');
Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::get('/opportunities/track', [OpportunityController::class, 'track'])->middleware('throttle:20,1')->name('opportunities.track');
Route::get('/opportunities/{slug}', [OpportunityController::class, 'show'])->name('opportunities.show');
Route::post('/opportunities/{slug}/apply', [OpportunityController::class, 'apply'])->middleware('throttle:10,1')->name('opportunities.apply');
// Events: RSVP, tickets and the door check. Order pages are reached through signed links (no account needed).
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/t/{token}', [EventController::class, 'verify'])->middleware('throttle:60,1')->name('events.ticket.verify');
Route::post('/events/t/{token}/check-in', [EventController::class, 'checkIn'])->middleware(['auth', 'throttle:120,1'])->name('events.ticket.check-in');
Route::middleware('signed')->group(function () {
    Route::get('/events/orders/{order}', [EventController::class, 'order'])->name('events.order');
    Route::get('/events/orders/{order}/tickets.pdf', [EventController::class, 'ticketsPdf'])->name('events.order.tickets');
    Route::get('/events/orders/{order}/receipt.pdf', [EventController::class, 'receiptPdf'])->name('events.order.receipt');
    Route::post('/events/orders/{order}/resend', [EventController::class, 'resend'])->middleware('throttle:5,10')->name('events.order.resend');
    Route::post('/events/orders/{order}/pay', [EventController::class, 'payInitiate'])->middleware('throttle:20,1')->name('events.order.pay');
    Route::post('/events/orders/{order}/pay/verify', [EventController::class, 'payVerify'])->middleware('throttle:30,1')->name('events.order.pay.verify');
});
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{slug}/calendar.ics', [EventController::class, 'calendar'])->name('events.calendar');
Route::post('/events/{slug}/register', [EventController::class, 'register'])->middleware('throttle:10,1')->name('events.register');
Route::post('/events/{slug}/interest', [EventController::class, 'interest'])->middleware('throttle:10,1')->name('events.interest');
Route::get('/directory', [BusinessProfileController::class, 'index'])->name('directory.index');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

// Named route aliases pointing straight to the Filament Member (/dashboard) and Admin (/admin) panels
Route::get('/portal', fn () => redirect('/dashboard'))->middleware(['auth'])->name('dashboard');
Route::get('/admin-portal', fn () => redirect('/admin'))->middleware(['auth'])->name('admin.dashboard');
Route::post('/switch-role', RoleSwitchController::class)->middleware(['auth', 'throttle:30,1'])->name('role.switch');

// Lenco by Broadpay Webhook (CSRF-exempt in bootstrap/app.php)
Route::post('/webhooks/lenco', [LencoPaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('webhooks.lenco');

// Authenticated Portal Support Routes (PDF downloads + Payment endpoints + legacy URL redirects)
Route::middleware('auth')->group(function () {
    Route::get('/profile', fn () => redirect('/dashboard/profile'))->name('profile.edit');
    Route::get('/directory/join', fn () => redirect('/dashboard/my-businesses'))->name('profile.business.create');
    Route::get('/directory/edit', fn () => redirect('/dashboard/my-businesses'))->name('profile.business.edit');

    Route::get('/dashboard/business/{profile}/invoice', [BusinessProfileController::class, 'downloadInvoice'])->name('profile.business.invoice.download');
    Route::get('/dashboard/business/{profile}/certificate', [BusinessProfileController::class, 'downloadMemberCertificate'])->name('profile.business.certificate.download');
    Route::get('/dashboard/business/receipt/{payment}', [BusinessProfileController::class, 'downloadReceipt'])->name('profile.business.receipt.download');
    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/dashboard/business/{profile}/documents', [BusinessProfileController::class, 'uploadDocument'])->name('profile.business.documents.upload');

        Route::post('/dashboard/payments/lenco/initiate', [LencoPaymentController::class, 'initiate'])->name('payments.lenco.initiate');
        Route::post('/dashboard/payments/lenco/verify', [LencoPaymentController::class, 'verify'])->name('payments.lenco.verify');
        Route::post('/dashboard/payments/lenco/abandon', [LencoPaymentController::class, 'abandon'])->name('payments.lenco.abandon');
        Route::post('/dashboard/payments/bank-deposit', [LencoPaymentController::class, 'submitBankDeposit'])->name('payments.bank-deposit');
    });

    Route::get('/event-desk/tickets/{ticket}/print', [EventController::class, 'adminTicketPdf'])->name('events.admin.ticket-pdf');
    Route::get('/my-tickets/{order}', [EventController::class, 'memberOrder'])->name('events.member.order');

    // Member documents and proofs of payment: signed, expiring links only (App\Support\PrivateFiles).
    Route::get('/files/{path}', fn (string $path) => \App\Support\PrivateFiles::response($path))
        ->where('path', '.*')->middleware('signed:relative')->name('files.show');
});

Route::get('/directory/{profile:slug}', [BusinessProfileController::class, 'show'])->name('directory.show');

require __DIR__.'/auth.php';
