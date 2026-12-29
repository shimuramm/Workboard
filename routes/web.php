<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ConnectController;
use App\Http\Controllers\HoursController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\ShareFolderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::get('auth/google/redirect', [LoginController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [LoginController::class, 'callback'])->name('auth.google.callback');
    Route::post('dev-login', [LoginController::class, 'devLogin'])->name('dev-login');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/board')->name('home');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('board', [BoardController::class, 'show'])->name('board');
    Route::get('board/icon/{id}', [BoardController::class, 'icon'])->whereNumber('id')->name('board.icon');
    Route::put('board/members', [BoardController::class, 'updateMembers'])->name('board.members');
    Route::put('board/view', [BoardController::class, 'updateView'])->name('board.view');
    Route::put('board/department', [BoardController::class, 'updateDepartment'])->name('board.department');
    Route::post('board/refresh', [BoardController::class, 'refresh'])->middleware('throttle:6,1')->name('board.refresh');

    Route::get('hours', [HoursController::class, 'show'])->name('hours');
    Route::put('hours/issues/{key}', [HoursController::class, 'enter'])->where('key', '[A-Z0-9_]+-[0-9]+')->middleware('throttle:60,1')->name('hours.enter');
    Route::post('hours/refresh', [HoursController::class, 'refresh'])->middleware('throttle:6,1')->name('hours.refresh');

    Route::get('connect', fn () => redirect()->to(route('settings').'#connect'))->name('connect');
    Route::get('connect/backlog/redirect', [ConnectController::class, 'backlogRedirect'])->name('connect.backlog.redirect');
    Route::get('connect/backlog/callback', [ConnectController::class, 'backlogCallback'])->name('connect.backlog.callback');
    Route::delete('connect/backlog', [ConnectController::class, 'backlogDisconnect'])->name('connect.backlog.disconnect');

    Route::get('settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('settings/theme', [SettingsController::class, 'updateTheme'])->name('settings.theme');

    Route::get('shares', [ShareController::class, 'index'])->name('shares.index');
    Route::get('shares/folders/{folder}', [ShareController::class, 'folder'])->name('shares.folder');
    Route::post('shares/folders', [ShareFolderController::class, 'store'])->name('shares.folders.store');
    Route::post('shares/folders/{folder}', [ShareFolderController::class, 'update'])->name('shares.folders.update');
    Route::delete('shares/folders/{folder}', [ShareFolderController::class, 'destroy'])->name('shares.folders.destroy');
    Route::get('shares/create', [ShareController::class, 'create'])->name('shares.create');
    Route::post('shares', [ShareController::class, 'store'])->name('shares.store');
    Route::get('shares/{share}', [ShareController::class, 'show'])->name('shares.show');
    Route::get('shares/{share}/edit', [ShareController::class, 'edit'])->name('shares.edit');
    Route::post('shares/{share}', [ShareController::class, 'update'])->name('shares.update');
    Route::delete('shares/{share}', [ShareController::class, 'destroy'])->name('shares.destroy');
    Route::post('shares/{share}/favorite', [ShareController::class, 'favorite'])->name('shares.favorite');
    Route::get('shares/{share}/file', [ShareController::class, 'file'])->name('shares.file');
    Route::get('shares/{share}/preview', [ShareController::class, 'preview'])->name('shares.preview');
    Route::get('shares/{share}/cover', [ShareController::class, 'cover'])->name('shares.cover');
});
