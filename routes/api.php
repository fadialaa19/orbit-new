<?php

use App\Http\Controllers\Api\AdminScholarshipIngestController;
use App\Http\Controllers\Api\Mobile\AuthController as MobileAuthController;
use App\Http\Controllers\Api\Mobile\CheckoutController as MobileCheckoutController;
use App\Http\Controllers\Api\Mobile\DashboardController as MobileDashboardController;
use App\Http\Controllers\Api\Mobile\DocumentController as MobileDocumentController;
use App\Http\Controllers\Api\Mobile\GuestController as MobileGuestController;
use App\Http\Controllers\Api\Mobile\ProfileController as MobileProfileController;
use App\Http\Controllers\Api\Mobile\QrLoginController;
use App\Http\Controllers\Api\Mobile\ScholarshipController as MobileScholarshipController;
use App\Http\Controllers\Api\Mobile\SettingsController as MobileSettingsController;
use App\Http\Controllers\Api\Mobile\XpController as MobileXpController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CommunicationsController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DashboardApiController;
use Illuminate\Support\Facades\Route;
Route::get('/v1/documents/{document}/download', \App\Http\Controllers\StudentDocumentDownloadController::class)->middleware(['auth:sanctum', 'mobile.account.active'])->name('api.mobile.documents.download');

Route::post('/admin/scholarships', [AdminScholarshipIngestController::class, 'store'])
    ->middleware(['scholarship.admin.api', 'throttle:20,1']);

Route::patch('/admin/scholarships/{scholarship}', [AdminScholarshipIngestController::class, 'update'])
    ->middleware(['scholarship.admin.api', 'throttle:20,1']);

/*
|--------------------------------------------------------------------------
| Mobile student app API (v1)
|--------------------------------------------------------------------------
|
| Token-authenticated (Sanctum) JSON surface for the Flutter student app,
| built additively alongside the existing session-based website - nothing
| below changes any existing web route or controller. Where an existing
| controller (CommunicationsController, ChatController, CommunityController,
| DashboardApiController) already returns JSON and is guard-agnostic, these
| routes point straight at it instead of duplicating the logic.
*/
Route::prefix('v1')->name('api.mobile.')->group(function () {
    // Guest-only
    Route::post('/auth/register', [MobileAuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [MobileAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/google', [MobileAuthController::class, 'google'])->middleware('throttle:10,1');
    Route::post('/auth/forgot-password', [MobileAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [MobileAuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    // Public feature flags
    Route::get('/settings', [MobileSettingsController::class, 'index']);

    // QR cross-device login (WhatsApp-Web style) - create/status are public
    // since the requesting device isn't signed in yet; approve requires the
    // scanning device's own valid session.
    Route::prefix('qr-login')->middleware('throttle:30,1')->group(function () {
        Route::post('/create', [QrLoginController::class, 'create']);
        Route::get('/{token}/status', [QrLoginController::class, 'status']);
        Route::middleware(['auth:sanctum', 'mobile.account.active'])
            ->post('/{token}/approve', [QrLoginController::class, 'approve']);
    });

    // Guest browsing (no account required) - mirrors the web GuestController
    Route::prefix('guest')->middleware('throttle:60,1')->group(function () {
        Route::get('/home', [MobileGuestController::class, 'home']);
        Route::get('/scholarships', [MobileGuestController::class, 'scholarships']);
        Route::get('/scholarships/{scholarship}', [MobileGuestController::class, 'scholarshipShow']);
        Route::get('/about', [MobileGuestController::class, 'about']);
        Route::get('/services', [MobileGuestController::class, 'services']);
        Route::get('/contact', [MobileGuestController::class, 'contact']);
        Route::post('/contact', [MobileGuestController::class, 'submitContact'])->middleware('throttle:5,1');
    });

    // Authenticated (Sanctum token + active-account/email-verified gate)
    Route::middleware(['auth:sanctum', 'mobile.account.active'])->group(function () {
        Route::post('/auth/logout', [MobileAuthController::class, 'logout']);
        Route::get('/auth/me', [MobileAuthController::class, 'me']);

        Route::get('/profile', [MobileProfileController::class, 'show']);
        Route::put('/profile', [MobileProfileController::class, 'update']);
        Route::put('/profile/password', [MobileProfileController::class, 'updatePassword']);
        Route::put('/profile/privacy', [MobileProfileController::class, 'updatePrivacy']);
        Route::put('/profile/notifications', [MobileProfileController::class, 'updateNotificationPreferences']);

        Route::get('/dashboard', [MobileDashboardController::class, 'index']);

        Route::get('/scholarships', [MobileScholarshipController::class, 'index']);
        Route::get('/scholarships/{scholarship}', [MobileScholarshipController::class, 'show']);
        Route::post('/scholarships/{scholarship}/favorite', [MobileScholarshipController::class, 'toggleFavorite']);
        Route::get('/favorites', [MobileScholarshipController::class, 'favorites']);
        Route::post('/scholarships/match-scores', [MobileScholarshipController::class, 'computeMatchScores'])
            ->middleware('throttle:match-scores');
        Route::get('/applications', [MobileScholarshipController::class, 'applications']);

        Route::get('/scholarships/{scholarship}/payment-status', [MobileCheckoutController::class, 'status']);
        Route::post('/scholarships/{scholarship}/pay', [MobileCheckoutController::class, 'store']);

        Route::get('/documents', [MobileDocumentController::class, 'index']);
        Route::post('/documents', [MobileDocumentController::class, 'store']);
        Route::patch('/documents/{document}', [MobileDocumentController::class, 'update']);
        Route::delete('/documents/{document}', [MobileDocumentController::class, 'destroy']);

        Route::get('/xp', [MobileXpController::class, 'index']);
        Route::post('/xp/heartbeat', [MobileXpController::class, 'heartbeat'])->middleware('throttle:xp-heartbeat');

        // Tickets & AI chat hub - reuses the existing JSON controllers as-is.
        Route::get('/communications/chats', [CommunicationsController::class, 'chats']);
        Route::get('/communications/{id}/{type}/messages', [CommunicationsController::class, 'getMessages']);
        Route::post('/communications/{id}/{type}/send', [CommunicationsController::class, 'sendMessage']);
        Route::post('/communications/ai/new-chat', [CommunicationsController::class, 'createNewAiChat']);
        Route::post('/communications/tickets/create', [CommunicationsController::class, 'createNewTicket']);
        Route::patch('/communications/{id}/{type}/rename', [CommunicationsController::class, 'renameChat']);
        Route::delete('/communications/{id}/{type}', [CommunicationsController::class, 'deleteChat']);
        Route::delete('/communications/{id}/{type}/messages/{messageId}', [CommunicationsController::class, 'deleteMessage']);

        Route::get('/tickets', [DashboardApiController::class, 'myTickets']);
        Route::get('/tickets/{ticket}/messages', [ChatController::class, 'ticketMessages']);
        Route::post('/tickets/{ticket}/reply', [ChatController::class, 'studentReply']);
        Route::post('/tickets/{ticket}/ai-reply', [ChatController::class, 'aiReply']);

        // Community - reuses the existing JSON controller as-is.
        Route::get('/community', [CommunityController::class, 'index']);
        Route::get('/community/{community}/messages', [CommunityController::class, 'messages']);
        Route::post('/community/{community}/send', [CommunityController::class, 'send']);

        Route::get('/notifications', [DashboardApiController::class, 'myNotifications']);
        Route::post('/notifications/read-all', [DashboardApiController::class, 'markAllNotificationsRead']);
    });
});
