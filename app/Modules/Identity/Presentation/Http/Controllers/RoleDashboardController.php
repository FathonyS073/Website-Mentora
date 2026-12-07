<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Infrastructure\PublicContentSummaryReader;
use App\Modules\Identity\Application\Services\EditorDashboardReader;
use App\Modules\Identity\Application\Services\GuardianDashboardReader;
use App\Modules\Identity\Application\Services\VerifierDashboardReader;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Temporary role-specific landing pages, not completed operational dashboards.
 * Each action is protected by its own role AND permission middleware in routes.
 */
final class RoleDashboardController extends Controller
{
    public function guardian(Request $request, GuardianDashboardReader $reader): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $dashboard = $reader->forGuardian((int) $user->getAuthIdentifier());

        // Encrypt stored Inertia history when supported by the installed adapter.
        if (method_exists(Inertia::getFacadeRoot(), 'encryptHistory')) {
            Inertia::encryptHistory();
        }

        return Inertia::render('Mentora/Identity/RoleDashboard', [
            'account' => ['name' => (string) $user->name],
            'role' => [
                'code' => 'guardian', 'label' => 'Guardian',
                'description' => 'Pendampingan pendidikan dan persiapan beasiswa',
                'notice' => 'Akses profil mengikuti persetujuan Member; Tracker belum tersedia.',
            ],
            'quickLinks' => [
                ['label' => 'Kelola Pendampingan', 'href' => '/guardian/links'],
                ['label' => 'Jelajahi Beasiswa', 'href' => '/beasiswa'],
                ['label' => 'Pengaturan Akun', 'href' => '/settings/profile'],
            ],
            'guardianDashboard' => $dashboard,
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function editor(Request $request, EditorDashboardReader $reader, PublicContentSummaryReader $publicContent): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $dashboard = $reader->forEditor((int) $user->getAuthIdentifier());

        return Inertia::render('Mentora/Identity/RoleDashboard', [
            'account' => ['name' => (string) $user->name],
            'role' => [
                'code' => 'editor', 'label' => 'Editor',
                'description' => 'Pengelolaan konten MENTORA',
                'notice' => 'Hak akses draft diperiksa di server. Workflow editorial belum aktif.',
            ],
            'quickLinks' => [
                ['label' => 'Artikel Publik', 'href' => '/artikel'],
                ['label' => 'Event Publik', 'href' => '/event'],
                ['label' => 'Pengaturan Akun', 'href' => '/settings/profile'],
            ],
            'editorDashboard' => $dashboard,
            'editorPublicContent' => $publicContent->read(),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function verifier(Request $request, VerifierDashboardReader $reader, PublicContentSummaryReader $publicContent): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $dashboard = $reader->forVerifier((int) $user->getAuthIdentifier());

        return Inertia::render('Mentora/Identity/RoleDashboard', [
            'account' => ['name' => (string) $user->name],
            'role' => [
                'code' => 'verifier', 'label' => 'Verifier',
                'description' => 'Verifikasi sumber dan informasi beasiswa',
                'notice' => 'Hak akses peninjauan diperiksa di server. Workflow editorial belum aktif.',
            ],
            'quickLinks' => [
                ['label' => 'Katalog Beasiswa', 'href' => '/beasiswa'],
                ['label' => 'Pengaturan Akun', 'href' => '/settings/profile'],
            ],
            'verifierDashboard' => $dashboard,
            'verifierPublicContent' => $publicContent->read(),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function admin(Request $request): Response
    {
        return $this->render($request, 'admin', 'Admin',
            'Operasional platform MENTORA',
            'Modul operasional dan laporan agregat sedang dikembangkan. Admin tidak berwenang menetapkan role.',
            [
                ['label' => 'Jelajahi Platform', 'href' => '/'],
                ['label' => 'Pengaturan Akun', 'href' => '/settings/profile'],
            ]);
    }

    public function superadmin(Request $request): Response
    {
        return $this->render($request, 'superadmin', 'SuperAdmin',
            'Pengelolaan sistem dan hak akses MENTORA',
            'Modul dashboard administratif lengkap sedang dikembangkan. Manajemen Pengguna sudah dapat digunakan.',
            [
                ['label' => 'Manajemen Pengguna', 'href' => '/superadmin/users'],
                ['label' => 'Pengaturan Akun', 'href' => '/settings/profile'],
            ]);
    }

    /** @param list<array{label:string,href:string}> $links */
    private function render(
        Request $request,
        string $code,
        string $label,
        string $description,
        string $notice,
        array $links
    ): Response {
        return Inertia::render('Mentora/Identity/RoleDashboard', [
            'account' => ['name' => (string) $request->user()->name],
            'role' => [
                'code' => $code,
                'label' => $label,
                'description' => $description,
                'notice' => $notice,
            ],
            'quickLinks' => $links,
        ]);
    }
}
