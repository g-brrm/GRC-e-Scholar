<?php

namespace App\Services;

use App\Contracts\PrivateDocumentStorage;
use App\Models\AcademicTerm;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use App\Models\ScholarshipStudentDocument;
use App\Models\User;
use App\Support\StoredPrivateDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ScholarshipStudentDocumentService
{
    public function storeUpload(UploadedFile $file, User $student, int $termId, string $type): StoredPrivateDocument
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $objectName = "student-documents/{$student->id}/{$termId}/{$type}/".Str::uuid().".{$extension}";

        return app(PrivateDocumentStorage::class)->put($file, $objectName);
    }

    public function createFromUpload(
        StoredPrivateDocument $stored,
        User $student,
        int $termId,
        string $type,
        User $uploader,
        string $sourceType,
        ?int $sourceId = null,
        ?ScholarshipStudentDocument $previousDocument = null,
    ): ScholarshipStudentDocument {
        $document = ScholarshipStudentDocument::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'type' => $type,
            'provider' => $stored->provider,
            'provider_key' => $stored->providerKey,
            'provider_metadata' => $stored->metadata,
            'original_name' => $stored->originalName,
            'mime_type' => $stored->mimeType,
            'size_bytes' => $stored->sizeBytes,
            'checksum' => $stored->checksum,
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'previous_document_id' => $previousDocument?->id,
        ]);

        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'student_document_uploaded',
            $uploader,
            $document,
            ['type' => $type, 'term_id' => $termId, 'source_type' => $sourceType],
        );

        return $document;
    }

    public function bridgeGradeSlip(GradeSlipSubmission $submission, bool $verifiedOnly = true): ?ScholarshipStudentDocument
    {
        if ($submission->scholarship_student_document_id !== null) {
            $document = $submission->studentDocument;

            return $document !== null && app(PrivateDocumentStorage::class)->exists($document->provider_key)
                ? $document
                : null;
        }

        if ($verifiedOnly && $submission->status !== 'verified') {
            return null;
        }

        $path = (string) ($submission->file_path ?? '');
        $disk = Storage::disk('local');

        if ($path === '' || ! $disk->exists($path)) {
            return null;
        }

        $absolutePath = $disk->path($path);
        $mimeType = mime_content_type($absolutePath) ?: 'application/octet-stream';
        $upload = new UploadedFile($absolutePath, basename($path), $mimeType, null, true);
        $stored = $this->storeUpload($upload, $submission->user, (int) $submission->academic_term_id, 'gradeslip');

        try {
            return DB::transaction(function () use ($submission, $stored): ScholarshipStudentDocument {
                $locked = GradeSlipSubmission::query()->whereKey($submission->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->scholarship_student_document_id !== null) {
                    $existing = $locked->studentDocument;
                    app(PrivateDocumentStorage::class)->delete($stored->providerKey);

                    return $existing;
                }

                $document = ScholarshipStudentDocument::query()->create([
                    'user_id' => $locked->user_id,
                    'academic_term_id' => $locked->academic_term_id,
                    'type' => 'gradeslip',
                    'provider' => $stored->provider,
                    'provider_key' => $stored->providerKey,
                    'provider_metadata' => [...$stored->metadata, 'legacy_disk' => 'local'],
                    'original_name' => $stored->originalName,
                    'mime_type' => $stored->mimeType,
                    'size_bytes' => $stored->sizeBytes,
                    'checksum' => $stored->checksum,
                    'uploaded_by' => $locked->user_id,
                    'uploaded_at' => $locked->submission_date ?? $locked->created_at ?? now(),
                    'source_type' => 'grade_slip_submission',
                    'source_id' => $locked->id,
                ]);

                $locked->forceFill(['scholarship_student_document_id' => $document->id])->save();

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'student_document_legacy_bridged',
                    $locked->user,
                    $document,
                    ['source_type' => 'grade_slip_submission', 'source_id' => $locked->id],
                );

                return $document;
            });
        } catch (\Throwable $exception) {
            app(PrivateDocumentStorage::class)->delete($stored->providerKey);
            throw $exception;
        }
    }

    public function bridgeRenewalDocument(RenewalDocument $legacy, bool $verifiedOnly = true): ?ScholarshipStudentDocument
    {
        if ($legacy->scholarship_student_document_id !== null) {
            return $legacy->studentDocument;
        }

        if (($verifiedOnly && $legacy->status !== 'verified') || blank($legacy->provider_key)) {
            return null;
        }

        $storage = app(PrivateDocumentStorage::class);
        $providerKey = $legacy->provider_key;

        if (! $storage->exists($providerKey)) {
            return null;
        }

        return DB::transaction(function () use ($legacy, $providerKey): ?ScholarshipStudentDocument {
            $locked = RenewalDocument::query()->whereKey($legacy->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->scholarship_student_document_id !== null) {
                return $locked->studentDocument;
            }

            $request = $locked->renewalRequest()->firstOrFail();
            $document = ScholarshipStudentDocument::query()->create([
                'user_id' => $request->user_id,
                'academic_term_id' => $request->academic_term_id,
                'type' => $locked->type,
                'provider' => $locked->provider,
                'provider_key' => $providerKey,
                'provider_metadata' => $locked->provider_metadata ?? [],
                'original_name' => $locked->original_name,
                'mime_type' => $locked->mime_type,
                'size_bytes' => $locked->size_bytes,
                'checksum' => $locked->checksum,
                'uploaded_by' => $locked->submitted_by,
                'uploaded_at' => $locked->created_at ?? now(),
                'source_type' => 'renewal_document',
                'source_id' => $locked->id,
            ]);

            $locked->forceFill(['scholarship_student_document_id' => $document->id])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'student_document_legacy_bridged',
                $request->user,
                $document,
                ['source_type' => 'renewal_document', 'source_id' => $locked->id],
            );

            return $document;
        });
    }

    public function latestVerifiedOldCor(User $student, AcademicTerm $activeTerm): ?RenewalDocument
    {
        $requests = RenewalDocument::query()
            ->with(['renewalRequest.academicTerm'])
            ->where('type', 'old_cor')
            ->where('status', 'verified')
            ->whereHas('renewalRequest', fn ($query) => $query
                ->where('user_id', $student->id)
                ->where('status', 'approved'))
            ->get();

        return $requests
            ->filter(function (RenewalDocument $document) use ($activeTerm): bool {
                $sourceTerm = $document->renewalRequest?->academicTerm;

                return $sourceTerm !== null && $this->termPrecedes($sourceTerm, $activeTerm);
            })
            ->sortByDesc(fn (RenewalDocument $document): array => $this->termOrder($document->renewalRequest->academicTerm))
            ->first(fn (RenewalDocument $document): bool => $this->renewalDocumentAvailable($document));
    }

    public function documentAvailable(ScholarshipStudentDocument $document): bool
    {
        return filled($document->provider_key)
            && app(PrivateDocumentStorage::class)->exists($document->provider_key);
    }

    private function renewalDocumentAvailable(RenewalDocument $document): bool
    {
        $shared = $document->scholarship_student_document_id !== null
            ? $document->studentDocument
            : $this->bridgeRenewalDocument($document);

        return $shared !== null && $this->documentAvailable($shared);
    }

    private function termPrecedes(AcademicTerm $candidate, AcademicTerm $active): bool
    {
        $candidateDate = $candidate->ends_on ?? $candidate->starts_on;
        $activeDate = $active->starts_on ?? $active->ends_on;

        if ($candidateDate !== null && $activeDate !== null) {
            return $candidateDate->lt($activeDate);
        }

        return $this->termOrder($candidate) < $this->termOrder($active);
    }

    /** @return array{int, int, int, int} */
    private function termOrder(AcademicTerm $term): array
    {
        $semester = match ($term->semester) {
            '1st Semester' => 1,
            '2nd Semester' => 2,
            'Summer' => 3,
            default => 0,
        };

        return [
            (int) $term->academic_year_start,
            $semester,
            (int) $term->academic_year_end,
            (int) $term->id,
        ];
    }
}
