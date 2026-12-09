<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TypingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\AssetController;
use Illuminate\Support\Facades\Route;

// ── Public routes ──────────────────────────────────────────────────
Route::get('/',       fn() => redirect()->route('login'));
Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// ── Authenticated routes ───────────────────────────────────────────
Route::middleware('auth.hr')->group(function () {

    Route::post('/logout',          [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password',  [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.update');
    Route::middleware('permission:view_dashboard')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    // ── Admin-only ─────────────────────────────────────────────────
    Route::middleware(['role:admin', 'permission:manage_employees'])->group(function () {
        Route::resource('employees', EmployeeController::class)->except(['show']);

        // Employee login account management
        Route::get('/employees/{employeeId}/users/create', [UserController::class, 'createUser'])->name('users.create');
        Route::post('/employees/{employeeId}/users',        [UserController::class, 'storeUser'])->name('users.store');
        Route::get('/employees/{employeeId}/users/edit',    [UserController::class, 'editUser'])->name('users.edit');
        Route::put('/employees/{employeeId}/users',         [UserController::class, 'updateUser'])->name('users.update');
    });

    Route::middleware('role:admin')->group(function () {
        Route::patch('/leaves/{id}/approve', [LeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('/holidays',             [LeaveController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{id}',      [LeaveController::class, 'destroyHoliday'])->name('holidays.destroy');
    });

    // ── Leave — page-based CRUD (both roles) ───────────────────────
    Route::middleware('permission:manage_leaves')->group(function () {
        Route::get('/leaves',                        [LeaveController::class, 'index'])->name('leaves.index');
        Route::get('/leaves/create',                 [LeaveController::class, 'create'])->name('leaves.create');
        Route::post('/leaves',                       [LeaveController::class, 'store'])->name('leaves.store');
        Route::get('/leaves/{id}/edit',              [LeaveController::class, 'edit'])->name('leaves.edit');
        Route::put('/leaves/{id}',                   [LeaveController::class, 'update'])->name('leaves.update');
        Route::delete('/leaves/{id}',                [LeaveController::class, 'destroy'])->name('leaves.destroy');

        // ── Leave remaining (AJAX — used by form page indicator) ───────
        Route::get('/leaves/remaining/{employeeId}', [LeaveController::class, 'remaining'])->name('leaves.remaining');
    });

    // ── Projects (view: both roles; mutate: admin only) ────────────
    Route::middleware(['role:admin,employee', 'permission:manage_projects'])->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    });
    Route::middleware(['role:admin', 'permission:manage_projects'])->group(function () {
        Route::get('/projects/create',  [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects',        [ProjectController::class, 'store'])->name('projects.store');
    });
    Route::middleware(['role:admin,employee', 'permission:manage_projects'])->group(function () {
        Route::get('/projects/{id}',    [ProjectController::class, 'show'])->name('projects.show');
    });
    Route::middleware(['role:admin', 'permission:manage_projects'])->group(function () {
        Route::get('/projects/{id}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{id}',      [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{id}',   [ProjectController::class, 'destroy'])->name('projects.destroy');

        // ── Nested tasks (admin mutate) ────────────────────────────
        Route::get('/projects/{id}/tasks/create',        [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/projects/{id}/tasks',              [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/projects/{id}/tasks/{taskId}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/projects/{id}/tasks/{taskId}',      [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/projects/{id}/tasks/{taskId}',   [TaskController::class, 'destroy'])->name('tasks.destroy');
    });

    // ── Nested tasks (both roles — status, comments, attachments) ──
    Route::middleware(['role:admin,employee', 'permission:manage_tasks'])->group(function () {
        Route::patch('/projects/{id}/tasks/{taskId}/status',      [TaskController::class, 'updateStatus'])->name('tasks.updateStatus');
        Route::post('/projects/{id}/tasks/{taskId}/comments',     [TaskController::class, 'storeComment'])->name('tasks.comments.store');
        Route::post('/projects/{id}/tasks/{taskId}/attachments',  [TaskController::class, 'storeAttachment'])->name('tasks.attachments.store');
    });

    // ── Announcements (view: both roles; mutate: admin only) ───────────
    Route::middleware(['role:admin,employee', 'permission:manage_announcements'])->group(function () {
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    });
    Route::middleware(['role:admin', 'permission:manage_announcements'])->group(function () {
        // create/store MUST come before /{id} to avoid route conflict
        Route::get('/announcements/create',               [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements',                     [AnnouncementController::class, 'store'])->name('announcements.store');
    });
    Route::middleware(['role:admin,employee', 'permission:manage_announcements'])->group(function () {
        Route::get('/announcements/{id}',  [AnnouncementController::class, 'show'])->name('announcements.show');
    });
    Route::middleware(['role:admin', 'permission:manage_announcements'])->group(function () {
        Route::get('/announcements/{id}/edit',            [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{id}',                 [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{id}',              [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        Route::patch('/announcements/{id}/toggle-active', [AnnouncementController::class, 'toggleActive'])->name('announcements.toggleActive');
        Route::patch('/announcements/{id}/toggle-pin',    [AnnouncementController::class, 'togglePin'])->name('announcements.togglePin');
    });

    // ── Chat ───────────────────────────────────────────────────────
    Route::middleware('permission:chat_access')->group(function () {
        Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('/conversations/{id}', [ConversationController::class, 'show'])->name('conversations.show');
        Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
        Route::middleware('role:admin')->group(function () {
            Route::post('/conversations/{id}/participants',              [ConversationController::class, 'addParticipant'])->name('conversations.participants.add');
            Route::delete('/conversations/{id}/participants/{userId}',   [ConversationController::class, 'removeParticipant'])->name('conversations.participants.remove');
        });
        Route::post('/conversations/{id}/typing',    [TypingController::class, 'store'])->name('typing.store');
        Route::get('/messages/{conversationId}',     [MessageController::class, 'poll'])->name('messages.poll');
        Route::post('/messages',                     [MessageController::class, 'store'])->name('messages.store');
    });

    // ── Notifications ─────────────────────────────────────────────
    // read-all MUST come before {id}/read to avoid route conflict
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::get('/notifications',              [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all',    [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::post('/notifications/{id}/read',   [NotificationController::class, 'markRead'])->name('notifications.markRead');

    // ── Forums (admin mutate; all authenticated users read/post) ───
    Route::middleware('permission:forum_access')->group(function () {
        Route::middleware('role:admin')->group(function () {
            // create MUST come before /{id} to avoid route conflict
            Route::get('/forums/create',      [ForumController::class, 'create'])->name('forums.create');
            Route::post('/forums',            [ForumController::class, 'store'])->name('forums.store');
            Route::get('/forums/{id}/edit',   [ForumController::class, 'edit'])->name('forums.edit');
            Route::put('/forums/{id}',        [ForumController::class, 'update'])->name('forums.update');
            Route::delete('/forums/{id}',     [ForumController::class, 'destroy'])->name('forums.destroy');
        });
        Route::get('/forums',                                                          [ForumController::class, 'index'])->name('forums.index');
        Route::get('/forums/{id}',                                                     [ForumController::class, 'show'])->name('forums.show');
        Route::get('/forums/{id}/posts/create',                                        [PostController::class, 'create'])->name('posts.create');
        Route::post('/forums/{id}/posts',                                              [PostController::class, 'store'])->name('posts.store');
        Route::get('/forums/{forumId}/posts/{postId}',                                 [PostController::class, 'show'])->name('posts.show');
        Route::post('/forums/{forumId}/posts/{postId}/comments',                       [CommentController::class, 'store'])->name('comments.store');
        Route::post('/forums/{forumId}/posts/{postId}/vote',                           [VoteController::class, 'store'])->name('votes.store');
        Route::post('/forums/{forumId}/posts/{postId}/comments/{commentId}/best-answer', [CommentController::class, 'markBestAnswer'])->name('comments.bestAnswer');
    });

    // ── Assets ────────────────────────────────────────────────────
    // Employee route — auth.hr only
    Route::get('/my-assets', [AssetController::class, 'myAssets'])->name('assets.my');

    // Admin routes — auth.hr + permission:manage_assets
    Route::middleware('permission:manage_assets')->group(function () {
        Route::get('/assets',                                    [AssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/create',                             [AssetController::class, 'create'])->name('assets.create');
        Route::post('/assets',                                   [AssetController::class, 'store'])->name('assets.store');
        Route::get('/assets/{id}/edit',                          [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/assets/{id}',                               [AssetController::class, 'update'])->name('assets.update');
        Route::delete('/assets/{id}',                            [AssetController::class, 'destroy'])->name('assets.destroy');
        Route::get('/assets/{id}/assign',                        [AssetController::class, 'assign'])->name('assets.assign');
        Route::post('/assets/{id}/assign',                       [AssetController::class, 'storeAssignment'])->name('assets.storeAssignment');
        Route::post('/assets/assignments/{assignmentId}/return', [AssetController::class, 'return'])->name('assets.return');
    });
});

// ── Role & Permission Management ───────────────────────────────────
Route::middleware(['auth.hr', 'permission:manage_roles'])->prefix('admin')->name('admin.')->group(function () {
    // Role CRUD
    Route::get('/roles',              [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create',       [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles',             [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{id}/edit',    [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{id}',         [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{id}',      [RoleController::class, 'destroy'])->name('roles.destroy');

    // User role assignment
    Route::get('/users/roles',              [UserRoleController::class, 'index'])->name('users.roles.index');
    Route::put('/users/roles/{userId}',     [UserRoleController::class, 'update'])->name('users.roles.update');
});
