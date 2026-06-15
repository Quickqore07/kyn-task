<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SocialMediaController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskTypeController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::post('login', [LoginController::class, 'store'])->name('login');
Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->prefix('api')->group(function (): void {
    Route::get('me', [AuthController::class, 'me']);
    Route::get('permissions/schema', [RoleController::class, 'permissionSchema']);
    Route::get('roles/options', [UserController::class, 'roles']);


    Route::group(['prefix' => 'search'], function (): void {
        Route::get('roles', [RoleController::class, 'search']);
        Route::get('users', [UserController::class, 'search']);
        Route::get('companies', [CompanyController::class, 'search']);
        Route::get('social-media', [SocialMediaController::class, 'search']);
        Route::get('task-types', [TaskTypeController::class, 'search']);
    });
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('companies', CompanyController::class);
    Route::resource('social-media', SocialMediaController::class)
        ->parameters(['social_medium' => 'socialMedia']);
    Route::resource('task-types', TaskTypeController::class)
        ->parameters(['task_type' => 'taskType']);
    Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index']);
    Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus']);
    Route::patch('tasks/{task}/social-media', [TaskController::class, 'updateSocialMedia']);
    Route::get('tasks/export', [TaskController::class, 'export']);
    Route::resource('tasks', TaskController::class)->except(['destroy']);
});

Route::get('{any?}', [PageController::class, 'index'])->where('any', '.*');
