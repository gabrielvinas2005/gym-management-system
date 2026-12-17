<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Classes\GymClassController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\Members\MemberController;
use App\Http\Controllers\Memberships\MembershipPlanController;
use App\Http\Controllers\Memberships\SubscriptionController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::post('/login', [LoginController::class, 'store'])->name('api.login');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('api.password.email');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])->name('api.password.store');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request): JsonResponse {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ],
        ]);
    })->name('api.user');

    Route::post('/logout', LogoutController::class)->name('api.logout');
    Route::put('/profile', [ProfileController::class, 'update'])->name('api.profile.update');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('role:admin,staff,trainer')
        ->name('api.dashboard');

    Route::middleware('role:member')->group(function (): void {
        Route::get('/portal', [MemberPortalController::class, 'index'])->name('api.portal');
        Route::post('/portal/classes/{gymClass}/book', [MemberPortalController::class, 'book'])->name('api.portal.classes.book');
        Route::delete('/portal/bookings/{booking}', [MemberPortalController::class, 'cancel'])->name('api.portal.bookings.cancel');
    });

    Route::prefix('admin')->name('api.admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::middleware('role:admin,staff')->group(function (): void {
        Route::post('/members', [MemberController::class, 'store'])->name('api.members.store');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('api.members.update');

        Route::get('/membership-plans', [MembershipPlanController::class, 'index'])->name('api.membership-plans.index');
        Route::post('/membership-plans', [MembershipPlanController::class, 'store'])->name('api.membership-plans.store');
        Route::put('/membership-plans/{membershipPlan}', [MembershipPlanController::class, 'update'])->name('api.membership-plans.update');

        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('api.subscriptions.index');
        Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('api.subscriptions.store');
        Route::post('/subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])->name('api.subscriptions.renew');
        Route::post('/subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('api.subscriptions.cancel');

        Route::post('/classes', [GymClassController::class, 'store'])->name('api.classes.store');
        Route::post('/classes/{gymClass}/book', [GymClassController::class, 'book'])->name('api.classes.book');
        Route::post('/bookings/{booking}/cancel', [GymClassController::class, 'cancelBooking'])->name('api.bookings.cancel');

        Route::get('/attendance', [AttendanceController::class, 'index'])->name('api.attendance.index');
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('api.attendance.check-in');
        Route::post('/attendance/{attendanceLog}/check-out', [AttendanceController::class, 'checkOut'])->name('api.attendance.check-out');
    });

    Route::middleware('role:admin,staff,trainer')->group(function (): void {
        Route::get('/members', [MemberController::class, 'index'])->name('api.members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('api.members.show');
        Route::get('/classes', [GymClassController::class, 'index'])->name('api.classes.index');
        Route::get('/classes/{gymClass}', [GymClassController::class, 'show'])->name('api.classes.show');
    });
});
