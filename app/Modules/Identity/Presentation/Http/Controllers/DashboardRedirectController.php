<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\Services\DashboardRoleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /dashboard is the stable Fortify post-login and email-verification target.
 * Never accepts a destination role from query parameters or client input.
 */
final class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request, DashboardRoleResolver $resolver): RedirectResponse|Response
    {
        $routeName = $resolver->routeFor($request->user()->getAuthIdentifier());

        if ($routeName !== null) {
            return redirect()->route($routeName);
        }

        // Backwards compatibility with existing RBAC and Laravel tests:
        // unassigned accounts see ONLY the original static placeholder.
        return Inertia::render('Dashboard');
    }
}
