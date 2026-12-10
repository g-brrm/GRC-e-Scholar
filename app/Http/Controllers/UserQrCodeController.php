<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class UserQrCodeController extends Controller
{
    public function mine(Request $request): Response
    {
        $user = $request->user();

        if ($user->primaryRoleName() === 'student' && $user->hasEffectivePermission('portal.student.access')) {
            return redirect()->route('student.qr-code');
        }

        return redirect()->route('users.qr.show', $user);
    }

    public function show(Request $request, User $user, UserQrCodeService $userQrCodeService): View
    {
        $this->authorizeAccess($request, $user);

        return view('users.qr-code', [
            'targetUser' => $user->loadMissing(['department', 'roles']),
            'qrSvg' => $userQrCodeService->svgForUser($user),
            'downloadUrl' => route('users.qr.download', $user),
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    public function download(Request $request, User $user, UserQrCodeService $userQrCodeService): Response
    {
        $this->authorizeAccess($request, $user);

        $filename = Str::slug((string) ($user->user_code ?: $user->name ?: ('user-'.$user->id))).'-qr.svg';
        $svg = $userQrCodeService->svgForUser($user);

        return response($svg, Response::HTTP_OK, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function authorizeAccess(Request $request, User $targetUser): void
    {
        $authUser = $request->user();

        if (! $authUser) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if ((int) $authUser->id === (int) $targetUser->id) {
            return;
        }

        if ($authUser->hasEffectivePermission('qr.view.all')) {
            return;
        }

        if (
            ($authUser->hasEffectivePermission('qr.view.department') || $authUser->primaryRoleName() === 'department_head')
            && ((int) $authUser->department_id === (int) $targetUser->department_id)
        ) {
            return;
        }

        abort(Response::HTTP_FORBIDDEN);
    }
}
