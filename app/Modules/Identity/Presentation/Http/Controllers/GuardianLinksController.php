<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\Services\GuardianLinkManager;
use App\Modules\Identity\Infrastructure\Models\GuardianMemberLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class GuardianLinksController extends Controller
{
    public function member(Request $request, GuardianLinkManager $manager): Response
    {
        return $this->page($request, $manager, 'member');
    }

    public function guardian(Request $request, GuardianLinkManager $manager): Response
    {
        return $this->page($request, $manager, 'guardian');
    }

    private function page(Request $request, GuardianLinkManager $manager, string $role): Response
    {
        $id = (int) $request->user()->getAuthIdentifier();
        abort_unless($manager->eligible($id, $role), 403);
        $memberMode = $role === 'member';
        $otherRole = $memberMode ? 'guardian' : 'member';
        $links = GuardianMemberLink::query()->where($memberMode ? 'member_id' : 'guardian_id', $id)
            ->with($memberMode ? 'guardian:id,name,email' : 'member:id,name')
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(20);
        $rows = $links->getCollection()->map(function (GuardianMemberLink $link) use ($manager, $memberMode, $otherRole): array {
            $other = $memberMode ? $link->guardian : $link->member;
            $available = $other && $manager->eligible((int) $other->id, $otherRole);
            // Before consent, never send Member name/email to Guardian. No education/progress data at this stage.
            $visible = $available && ($memberMode || $link->status === GuardianMemberLink::APPROVED);
            return [
                'id' => $link->id, 'status' => $link->status, 'available' => (bool) $available,
                'name' => $visible ? $other->name : null,
                'email' => $visible && $memberMode ? $other->email : null,
                'can_view_profile' => $link->status === GuardianMemberLink::APPROVED && $available && $link->can_view_profile,
                'can_view_progress' => $link->status === GuardianMemberLink::APPROVED && $available && $link->can_view_progress,
            ];
        })->values()->all();
        return Inertia::render('Mentora/Identity/GuardianLinks', [
            'mode' => $role, 'accountName' => (string) $request->user()->name,
            'canWrite' => $manager->eligible($id, $role, true), 'links' => $rows,
            'pagination' => ['current' => $links->currentPage(), 'last' => $links->lastPage()],
            'issuedCode' => $memberMode ? $request->session()->pull('mentora.guardian_code.'.$id) : null,
            'notice' => $request->session()->get('mentora.guardian_notice'),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function issue(Request $request, GuardianLinkManager $manager): RedirectResponse
    {
        $id = (int) $request->user()->getAuthIdentifier();
        $code = $manager->issue($id);
        return to_route('member.guardian-links')->with('mentora.guardian_code.'.$id, $code);
    }

    public function redeem(Request $request, GuardianLinkManager $manager): RedirectResponse
    {
        // Avoid flashing the submitted secret back as old input.
        try {
            $data = Validator::make($request->only('code'), ['code' => ['required', 'string', 'max:64']])->validate();
            $manager->redeem((int) $request->user()->getAuthIdentifier(), $data['code']);
        } catch (ValidationException $e) {
            return to_route('guardian.links')->withErrors(['code' => 'Kode tidak valid, kedaluwarsa, telah digunakan, atau hubungan sudah tersedia.']);
        }
        return to_route('guardian.links')->with('mentora.guardian_notice', 'Permintaan dikirim. Tunggu persetujuan Member.');
    }

    public function decide(Request $request, string $link, GuardianLinkManager $manager): RedirectResponse
    {
        $linkId = filter_var($link, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($linkId === false, 404);
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,revoke'],
            'can_view_profile' => ['sometimes', 'boolean'], 'can_view_progress' => ['sometimes', 'boolean'],
        ]);
        try {
            $manager->decide((int) $request->user()->getAuthIdentifier(), $linkId, $data['action'],
                (bool) ($data['can_view_profile'] ?? false), (bool) ($data['can_view_progress'] ?? false));
        } catch (ValidationException $e) {
            return to_route('member.guardian-links')->withErrors($e->errors());
        }
        return to_route('member.guardian-links')->with('mentora.guardian_notice', 'Status pendampingan berhasil diperbarui.');
    }
}
