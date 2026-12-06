
<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated routes
Route::middleware('auth:api')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // Manager and Admin
    Route::middleware('role:manager,admin')->group(function () {
        Route::apiResource('projects', ProjectController::class);
        Route::apiResource('task-statuses', TaskStatusController::class);
        Route::apiResource('tasks', TaskController::class);
        Route::apiResource('project-members', ProjectMemberController::class);
        Route::apiResource('comments', CommentController::class);
    });

    // Client: read-only access
    Route::middleware('role:client,manager,admin')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);

        Route::get('/task-statuses', [TaskStatusController::class, 'index']);
        Route::get('/task-statuses/{task_status}', [TaskStatusController::class, 'show']);

        Route::get('/tasks', [TaskController::class, 'index']);
        Route::get('/tasks/{task}', [TaskController::class, 'show']);

        Route::get('/project-members', [ProjectMemberController::class, 'index']);
        Route::get('/project-members/{project_member}', [ProjectMemberController::class, 'show']);

        Route::get('/comments', [CommentController::class, 'index']);
        Route::get('/comments/{comment}', [CommentController::class, 'show']);
    });
});
