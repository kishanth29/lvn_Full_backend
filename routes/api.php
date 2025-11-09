<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskAssignmentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\NotificationController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

// ------------------ AUTH ------------------
// ---------------- REGISTER ROUTES ----------------
Route::post('/register/customer', function (Request $request) {
    $request->merge(['role' => 'customer']);
    return app(AuthController::class)->register($request);
});

Route::post('/register/admin', function (Request $request) {
    $request->merge(['role' => 'admin']);
    return app(AuthController::class)->register($request);
});

Route::post('/register/worker', function (Request $request) {
    $request->merge(['role' => 'worker']);
    return app(AuthController::class)->register($request);
});

Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Forgot password (OTP based)
Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('reset-password', [AuthController::class, 'resetPassword']);

// Email verification
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return response()->json(['message' => 'Email verified successfully!']);
})->middleware(['auth:sanctum', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return response()->json(['message' => 'Verification link sent!']);
})->middleware(['auth:sanctum', 'throttle:6,1'])->name('verification.send');

// ------------------ PROTECTED ROUTES ------------------
Route::middleware('auth:sanctum')->group(function () {

    //   TASKS
    Route::get('tasks', [TaskController::class, 'index']); // view tasks

    Route::post('tasks', [TaskController::class, 'store'])
        ->middleware('role:admin'); // only admin can create tasks

    Route::post('tasks/{task}/assign', [TaskAssignmentController::class, 'assignTask'])
        ->middleware('role:admin'); // only admin can assign tasks

    Route::post('tasks/{task}/respond', [TaskAssignmentController::class, 'respondToTask'])
        ->middleware('role:worker'); // only worker can respond

    //   SERVICE REQUESTS
    Route::apiResource('service-requests', ServiceRequestController::class);
    Route::post('service-requests/{id}/assign', [ServiceRequestController::class, 'assign']);



    //  tracking work progress (worker actions)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/service-requests/{id}/start', [ServiceRequestController::class, 'startWork']);
        Route::post('/service-requests/{id}/complete', [ServiceRequestController::class, 'complete']);
    });

    Route::get('service-requests', [ServiceRequestController::class, 'index']);       // list (customer = own, admin = all)
    Route::post('service-requests', [ServiceRequestController::class, 'store']);      // create
    Route::get('service-requests/{serviceRequest}', [ServiceRequestController::class, 'show']); // show one
    Route::put('service-requests/{serviceRequest}', [ServiceRequestController::class, 'update']); // update
    Route::delete('service-requests/{serviceRequest}', [ServiceRequestController::class, 'destroy']); // delete



    // Admin assigns
    Route::post('service-requests/{id}/assign', [ServiceRequestController::class, 'assign']);

    //   TASK ASSIGNMENTS (optional resource)
    Route::apiResource('task-assignments', TaskAssignmentController::class);

    //   REVIEWS
    Route::apiResource('reviews', ReviewController::class);

    // NOTIFICATIONS
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
});

// ------------------ SOCIAL AUTH ------------------
Route::get('auth/{provider}/redirect', [SocialAuthController::class, 'redirectToProvider']);
Route::get('auth/{provider}/callback', [SocialAuthController::class, 'handleProviderCallback']);
Route::post('auth/google', [SocialAuthController::class, 'googleMobile']);



// worker task actions

Route::middleware(['auth:sanctum', 'role:worker'])->group(function () {
    Route::post('tasks/{task}/start', [TaskAssignmentController::class, 'startTask']);
    Route::post('tasks/{task}/location', [TaskAssignmentController::class, 'updateLocation']);
    Route::post('tasks/{task}/complete', [TaskAssignmentController::class, 'completeTask']);
    Route::get('tasks/remaining', [TaskAssignmentController::class, 'remainingTasks']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('notifications/system', [NotificationController::class, 'sendSystemNotification']);
});
