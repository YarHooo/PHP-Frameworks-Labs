<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::apiResource('projects', ProjectController::class);
Route::apiResource('users', UserController::class);
Route::apiResource('task-statuses', TaskStatusController::class);
Route::apiResource('tasks', TaskController::class);
Route::apiResource('project-members', ProjectMemberController::class);
Route::apiResource('comments', CommentController::class);