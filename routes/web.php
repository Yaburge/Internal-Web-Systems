<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login.show');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset')->name('password.forgot');
    Route::post('/emergency-reset', [AuthController::class, 'emergencyReset'])->middleware('throttle:5,1')->name('emergency.reset');
});

Route::middleware(['auth', \App\Http\Middleware\CheckAccountStatus::class])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile routes (always accessible — NOT behind profile.complete)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'changePassword'])->middleware('throttle:profile-password')->name('profile.password');
    Route::put('/profile/emergency-pin', [ProfileController::class, 'setEmergencyPin'])->name('profile.emergencyPin');
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar'])->middleware('throttle:avatar-upload')->name('profile.avatar');

    // Authenticated avatar serve — never publicly accessible
    Route::get('/profile/avatar/{userId}', [ProfileController::class, 'serveAvatar'])
        ->where('userId', '[0-9]+')
        ->name('profile.avatar.serve');

    // Notification routes (always accessible)
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markRead'])->name('notifications.markRead');

    // Everything below requires a complete profile
    Route::middleware([\App\Http\Middleware\EnsureProfileComplete::class])->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/poll-events', [DashboardController::class, 'pollEvents'])->name('dashboard.pollEvents');

        // Events (superadmin + event_manager)
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/poll', [EventController::class, 'poll'])->name('events.poll');
        Route::get('/events/documents/{filename}', [EventController::class, 'downloadDocument'])->name('events.document');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::post('/events/{event}/approve', [EventController::class, 'approve'])->name('events.approve');
        Route::post('/events/{event}/decline', [EventController::class, 'decline'])->name('events.decline');
        Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

        // Tickets
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
        Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
        Route::post('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.updateStatus');
        Route::get('/tickets/poll', [TicketController::class, 'poll'])->name('tickets.poll');
        Route::get('/tickets/attachments/{filename}', [TicketController::class, 'downloadAttachment'])->name('tickets.attachment');

        // Tasks
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::get('/tasks/poll', [TaskController::class, 'poll'])->name('tasks.poll');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.updateStatus');
        Route::patch('/tasks/tickets/{ticket}/status', [TaskController::class, 'updateTicketStatus'])->name('tasks.updateTicketStatus');

        // Messages / Chat
        Route::get('/messages', [ChatController::class, 'index'])->name('chat.index');
        Route::get('/messages/users', [ChatController::class, 'users'])->name('chat.users');
        Route::get('/messages/poll', [ChatController::class, 'poll'])->name('chat.poll');
        Route::get('/messages/group', [ChatController::class, 'groupMessages'])->name('chat.group');
        Route::post('/messages/group/send', [ChatController::class, 'sendGroup'])->middleware('throttle:30,1')->name('chat.group.send');
        Route::get('/messages/direct/{userId}', [ChatController::class, 'directMessages'])->name('chat.direct');
        Route::post('/messages/direct/{userId}/send', [ChatController::class, 'sendDirect'])->middleware('throttle:30,1')->name('chat.direct.send');
        Route::delete('/messages/{type}/{id}/delete', [ChatController::class, 'deleteMessage'])->name('chat.delete');
        Route::get('/messages/attachment/{filename}', [ChatController::class, 'serveAttachment'])->name('chat.attachment');

        // Audit Logs (SuperAdmin only)
        Route::get('/logs', [LogController::class, 'index'])->name('logs.index');

        // Users Management (Superadmin + Admin — controller checks per action)
        Route::get('/users',                       [App\Http\Controllers\UserController::class, 'index'])->name('users.index');
        Route::post('/users',                      [App\Http\Controllers\UserController::class, 'store'])->name('users.store');
        Route::put('/users/{targetUser}/password', [App\Http\Controllers\UserController::class, 'changePassword'])->name('users.changePassword');
        Route::put('/users/{targetUser}/toggle-block', [App\Http\Controllers\UserController::class, 'toggleBlock'])->name('users.toggleBlock');
        Route::put('/users/{targetUser}/role',     [App\Http\Controllers\UserController::class, 'changeRole'])->name('users.changeRole');
    });
});
