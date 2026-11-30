<?php

declare(strict_types=1);

use App\Modules\Identity\Presentation\Http\Controllers\MemberOnboardingController;
use Illuminate\Support\Facades\Route;

/**
 * Member-owned education profile. Do not add a user ID to any URL.
 * This route file must be required from routes/web.php outside APP_ENV=local.
 */
Route::middleware(['auth', 'verified', 'rbac.role:member'])->group(function (): void {
    Route::get('/member/onboarding', [MemberOnboardingController::class, 'show'])
        ->middleware('rbac.permission:profile.view')
        ->name('member.onboarding');

    Route::post('/member/onboarding/steps/{step}', [MemberOnboardingController::class, 'saveStep'])
        ->whereNumber('step')
        ->middleware('rbac.permission:profile.update')
        ->name('member.onboarding.step');

    Route::post('/member/onboarding/complete', [MemberOnboardingController::class, 'complete'])
        ->middleware('rbac.permission:profile.update')
        ->name('member.onboarding.complete');

    Route::post('/member/onboarding/skip', [MemberOnboardingController::class, 'skip'])
        ->middleware('rbac.permission:profile.update')
        ->name('member.onboarding.skip');
});
