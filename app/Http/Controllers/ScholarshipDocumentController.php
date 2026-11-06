<?php

namespace App\Http\Controllers;

use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScholarshipDocumentController extends Controller
{
    public function show(Request $request, string $type, int $document): StreamedResponse
    {
        $submission = $this->resolveSubmission($type, $document);
        abort_unless($this->canView($request->user(), $type, $submission), 403);

        $filePath = (string) $submission->file_path;
        $disk = Storage::disk('local');

        if (! $disk->exists($filePath)) {
            $legacyDisk = Storage::disk('public');
            abort_unless($legacyDisk->exists($filePath), 404);
            $disk = $legacyDisk;
        }

        return $disk->response($filePath, basename($filePath));
    }

    private function resolveSubmission(string $type, int $document): Model
    {
        return match ($type) {
            'grade-slip' => GradeSlipSubmission::query()->findOrFail($document),
            'devotion-notebook' => DevotionNotebook::query()->findOrFail($document),
            default => abort(404),
        };
    }

    private function canView(?User $user, string $type, Model $submission): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasRole('superadmin')) {
            return true;
        }

        if ($user->hasRole('student')) {
            return (int) $submission->user_id === (int) $user->id;
        }

        if ($user->can('scholarship.documents.review')) {
            return true;
        }

        return $type === 'grade-slip'
            ? $user->can('grade.slips.verify')
            : $user->can('devotion.notebooks.review');
    }
}
