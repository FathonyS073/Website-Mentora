<?php

declare(strict_types=1);

use App\Modules\Identity\Presentation\Http\Controllers\GuardianLinksController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'rbac.role:member', 'rbac.permission:profile.view'])->group(function (): void {
    Route::get('/member/guardian-links', [GuardianLinksController::class, 'member'])->name('member.guardian-links');
    Route::post('/member/guardian-links/code', [GuardianLinksController::class, 'issue'])
        ->middleware(['rbac.permission:profile.update', 'throttle:5,1'])->name('member.guardian-links.code');
    Route::post('/member/guardian-links/{link}/decision', [GuardianLinksController::class, 'decide'])
        ->whereNumber('link')->middleware(['rbac.permission:profile.update', 'throttle:30,1'])->name('member.guardian-links.decision');
});

Route::middleware(['auth', 'verified', 'rbac.role:guardian', 'rbac.permission:guardian.links.view'])->group(function (): void {
    Route::get('/guardian/links', [GuardianLinksController::class, 'guardian'])->name('guardian.links');
    Route::post('/guardian/links/redeem', [GuardianLinksController::class, 'redeem'])
        ->middleware(['rbac.permission:profile.update', 'throttle:10,1'])->name('guardian.links.redeem');
});
