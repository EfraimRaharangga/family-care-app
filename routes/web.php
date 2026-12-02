<?php

declare(strict_types=1);

/**
 * Purpose: Primary HTTP Web Routes for FC (Family Care — History Maker).
 * Domain Context:
 *   1. Root `/` redirects guests to `/login`, `Part` members to `/events`, and `Vital` leaders to `/dashboard`.
 *   2. Public `/feedback` exposes the mobile-first 4-digit PIN gate and 100% anonymous feedback engine.
 *   3. Protected routes enforce `auth` + `EnsureCellTenantContext` (+ `EnsureVitalTier` for Vital-only analytics).
 * Key Dependencies: `EventController`, `EventTypeController`, `MemberManagementController`,
 *                   `AttendanceAnalyticsController`, `FeedbackDashboardController`, `GuestFeedbackController`.
 */

use App\Http\Controllers\Attendance\AttendanceAnalyticsController;
use App\Http\Controllers\Dashboard\FeedbackDashboardController;
use App\Http\Controllers\Events\EventController;
use App\Http\Controllers\Events\EventTypeController;
use App\Http\Controllers\Feedback\GuestFeedbackController;
use App\Http\Controllers\Members\MemberManagementController;
use App\Http\Controllers\Profile\UserProfileController;
use App\Http\Middleware\EnsureCellTenantContext;
use App\Http\Middleware\EnsureVitalTier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. ROOT ENTRYPOINT (`/`)
// =========================================================================
Route::get('/', static function (Request $request) {
    $user = $request->user();
    if ($user !== null) {
        return $user->isVital()
            ? redirect()->route('dashboard')
            : redirect()->route('events.index');
    }

    return redirect()->route('login');
})->name('home');

// =========================================================================
// 2. PUBLIC GUEST FEEDBACK FLOW (`/feedback` — 100% ANONYMOUS)
// =========================================================================
Route::prefix('feedback')->name('feedback.')->group(function (): void {
    Route::get('/', [GuestFeedbackController::class, 'index'])->name('index');
    Route::post('/verify-pin', [GuestFeedbackController::class, 'verifyPin'])
        ->middleware('throttle:15,1')
        ->name('verify-pin');
    Route::post('/', [GuestFeedbackController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('store');
});

// =========================================================================
// 3. AUTHENTICATED CELL ROUTES
// =========================================================================
Route::middleware(['auth', EnsureCellTenantContext::class])->group(function (): void {
    // Unified Event Hub (Part: published/completed read-only; Vital: full/draft + Tab 3; Brain/Hands&Feet: full CRUD & Tab 2/4)
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::post('/events/{event}/update', [EventController::class, 'update'])->name('events.update.post');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    // Event Highlight Photos (max 4, <300KB)
    Route::post('/events/{event}/photos', [EventController::class, 'uploadPhotos'])->name('events.photos.store');
    Route::delete('/events/{event}/photos/{photo}', [EventController::class, 'destroyPhoto'])->name('events.photos.destroy');

    // Event Attendance Check-in & Quick Walk-in Guest (`Brain` & `Hands & Feet`)
    Route::post('/events/{event}/attendance', [EventController::class, 'saveAttendance'])->name('events.attendance.store');
    Route::post('/events/{event}/participants/quick', [EventController::class, 'quickAddParticipant'])->name('events.participants.quick');

    // Dynamic Event Types (`Brain` & `Hands & Feet`)
    Route::post('/event-types', [EventTypeController::class, 'store'])->name('event-types.store');
    Route::patch('/event-types/{eventType}', [EventTypeController::class, 'update'])->name('event-types.update');

    // Vital-Only Analytics, Feedback & PIN Routes
    Route::middleware(EnsureVitalTier::class)->group(function (): void {
        Route::get('/dashboard', [FeedbackDashboardController::class, 'index'])->name('dashboard');
        Route::get('/feedback-analytics', [FeedbackDashboardController::class, 'index'])->name('feedback.analytics');
        Route::get('/feedback-data', [FeedbackDashboardController::class, 'feedbackData'])->name('feedback.data');
        Route::get('/attendance', AttendanceAnalyticsController::class)->name('attendance.index');

        Route::post('/dashboard/events/{event}/regenerate-pin', [FeedbackDashboardController::class, 'regeneratePin'])
            ->name('dashboard.events.regenerate-pin');
        Route::post('/dashboard/events/{event}/expire-pin', [FeedbackDashboardController::class, 'expirePin'])
            ->name('dashboard.events.expire-pin');
        Route::patch('/dashboard/feedbacks/{feedback}/toggle-review', [FeedbackDashboardController::class, 'toggleReview'])
            ->name('dashboard.feedbacks.toggle-review');
    });

    // 3-Tier Member Directory (`Brain`, `Hands & Feet`, `Nervous System`)
    Route::get('/members', [MemberManagementController::class, 'index'])->name('members.index');
    Route::post('/members', [MemberManagementController::class, 'store'])->name('members.store');
    Route::patch('/members/{member}', [MemberManagementController::class, 'update'])->name('members.update');
    Route::delete('/members/{member}', [MemberManagementController::class, 'destroy'])->name('members.destroy');

    // User Profile Page (All authenticated members)
    Route::get('/profile', [UserProfileController::class, 'show'])->name('profile.show');
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
