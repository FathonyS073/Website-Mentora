<?php

declare(strict_types=1);

use App\Modules\Identity\Presentation\Http\Controllers\RoleDashboardController;
use Illuminate\Support\Facades\Route;

/**
 * Permanent RBAC-protected URLs with temporary role-specific landing UIs.
 * Existing /member/dashboard and /superadmin/users are intentionally untouched.
 */
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/guardian/dashboard', [RoleDashboardController::class, 'guardian'])
        ->middleware(['rbac.role:guardian', 'rbac.permission:guardian.links.view'])
        ->name('guardian.dashboard');

    Route::get('/editor/dashboard', [RoleDashboardController::class, 'editor'])
        ->middleware(['rbac.role:editor', 'rbac.permission:content.article.draft'])
        ->name('editor.dashboard');

    Route::get('/verifier/dashboard', [RoleDashboardController::class, 'verifier'])
        ->middleware(['rbac.role:verifier', 'rbac.permission:content.review'])
        ->name('verifier.dashboard');

    Route::get('/admin/dashboard', [RoleDashboardController::class, 'admin'])
        ->middleware(['rbac.role:admin', 'rbac.permission:users.view'])
        ->name('admin.dashboard');

    Route::get('/superadmin/dashboard', [RoleDashboardController::class, 'superadmin'])
        ->middleware(['rbac.role:superadmin', 'rbac.permission:roles.assign'])
        ->name('superadmin.dashboard');
});
