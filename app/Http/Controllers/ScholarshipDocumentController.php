<?php

namespace App\Http\Controllers;

use App\Contracts\PrivateDocumentStorage;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use App\Models\ScholarshipStudentDocument;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ScholarshipDocumentController extends Controller
{
    public function show(Request $request, string $type, int $document): Response
    {
        $submission = $this->resolveSubmission($type, $document);
        abort_unless($this->canView($request->user(), $type, $submission), 403);

        if ($submission instanceof RenewalDocument) {
            try {
                $providerKey = $submission->provider_key;
                abort_unless(filled($providerKey), 404);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'document_viewed',
                    $request->user(),
                    $submission,
                    ['type' => $type, 'provider' => $submission->provider],
                );

                return app(PrivateDocumentStorage::class)->download($providerKey);
            } catch (DecryptException) {
                return response(
                    '<div style="font-family:sans-serif;padding:24px;color:#71717a;font-size:13px;">Document preview unavailable (file key mismatch or corrupted record).</div>',
                    422,
                    ['Content-Type' => 'text/html; charset=UTF-8'],
                );
            }
        }

        if ($submission instanceof GradeSlipSubmission && $submission->studentDocument !== null) {
            try {
                $studentDocument = $submission->studentDocument;
                $providerKey = $studentDocument->provider_key;
                abort_unless(filled($providerKey), 404);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'document_viewed',
                    $request->user(),
                    $submission,
                    ['type' => $type, 'provider' => $studentDocument->provider],
                );

                return app(PrivateDocumentStorage::class)->download($providerKey);
            } catch (DecryptException) {
                return response(
                    '<div style="font-family:sans-serif;padding:24px;color:#71717a;font-size:13px;">Document preview unavailable (file key mismatch or corrupted record).</div>',
                    422,
                    ['Content-Type' => 'text/html; charset=UTF-8'],
                );
            }
        }

        if ($submission instanceof ScholarshipStudentDocument) {
            try {
                $providerKey = $submission->provider_key;
                abort_unless(filled($providerKey), 404);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'document_viewed',
                    $request->user(),
                    $submission,
                    ['type' => $type, 'provider' => $submission->provider],
                );

                return app(PrivateDocumentStorage::class)->download($providerKey);
            } catch (DecryptException) {
                return response(
                    '<div style="font-family:sans-serif;padding:24px;color:#71717a;font-size:13px;">Document preview unavailable (file key mismatch or corrupted record).</div>',
                    422,
                    ['Content-Type' => 'text/html; charset=UTF-8'],
                );
            }
        }

        $filePath = (string) $submission->file_path;
        $disk = Storage::disk('local');

        abort_unless($disk->exists($filePath), 404);

        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'document_viewed',
            $request->user(),
            $submission,
            ['type' => $type],
        );

        return $disk->response($filePath, basename($filePath));
    }

    private function resolveSubmission(string $type, int $document): Model
    {
        return match ($type) {
            'grade-slip' => GradeSlipSubmission::query()->with('studentDocument')->findOrFail($document),
            'devotion-notebook' => DevotionNotebook::query()->findOrFail($document),
            'renewal-document' => RenewalDocument::query()->with('renewalRequest')->findOrFail($document),
            'student-document' => ScholarshipStudentDocument::query()->findOrFail($document),
            default => abort(404),
        };
    }

    private function canView(?User $user, string $type, Model $submission): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasRole('student')) {
            $ownerId = $submission instanceof RenewalDocument
                ? $submission->renewalRequest?->user_id
                : $submission->user_id;

            return (int) $ownerId === (int) $user->id;
        }

        if ($user->hasEffectivePermission('scholarship.documents.review')) {
            return true;
        }

        if ($submission instanceof ScholarshipStudentDocument) {
            return $submission->type === 'gradeslip'
                && $user->hasEffectivePermission('grade.slips.verify');
        }

        if ($type === 'renewal-document' && $submission instanceof RenewalDocument) {
            return $user->hasEffectivePermission('scholarship.documents.review');
        }

        return $type === 'grade-slip'
            ? $user->hasEffectivePermission('grade.slips.verify')
            : $user->hasEffectivePermission('devotion.notebooks.review');
    }
}
