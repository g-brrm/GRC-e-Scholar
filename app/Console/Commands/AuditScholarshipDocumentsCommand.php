<?php

namespace App\Console\Commands;

use App\Contracts\PrivateDocumentStorage;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalDocument;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Storage;

class AuditScholarshipDocumentsCommand extends Command
{
    protected $signature = 'scholarship:audit-documents
        {--type=all : Document scope to audit (all, renewal, grade-slip, devotion)}
        {--json : Output results as JSON}';

    protected $description = 'Read-only audit of scholarship document records whose backing files cannot be resolved.';

    public function handle(): int
    {
        $type = strtolower(trim((string) $this->option('type')));

        if (! in_array($type, ['all', 'renewal', 'grade-slip', 'devotion'], true)) {
            $this->error("Invalid --type '{$type}'. Allowed values: all, renewal, grade-slip, devotion.");

            return self::INVALID;
        }

        $checked = [
            'renewal' => 0,
            'grade_slip' => 0,
            'devotion' => 0,
        ];
        $unresolvable = [];

        if ($type === 'all' || $type === 'renewal') {
            $this->auditRenewalDocuments($checked, $unresolvable);
        }

        if ($type === 'all' || $type === 'grade-slip') {
            $this->auditGradeSlips($checked, $unresolvable);
        }

        if ($type === 'all' || $type === 'devotion') {
            $this->auditDevotionNotebooks($checked, $unresolvable);
        }

        if ($this->option('json')) {
            $this->line(json_encode([
                'checked' => $checked,
                'unresolvable_count' => count($unresolvable),
                'unresolvable' => $unresolvable,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $unresolvable === [] ? self::SUCCESS : self::FAILURE;
        }

        $totalChecked = array_sum($checked);
        $this->info("Audited {$totalChecked} document record(s) (renewal: {$checked['renewal']}, grade-slip: {$checked['grade_slip']}, devotion: {$checked['devotion']}).");

        if ($unresolvable === []) {
            $this->info('All checked document records resolved cleanly.');

            return self::SUCCESS;
        }

        $this->warn(count($unresolvable).' unresolvable document record(s) found:');
        $this->table(
            ['Model', 'ID', 'Student', 'Term', 'Type / Month', 'Status', 'Reason'],
            array_map(static fn (array $row): array => [
                $row['model'],
                (string) $row['id'],
                $row['student'],
                $row['term'],
                $row['descriptor'],
                $row['status'],
                $row['reason'],
            ], $unresolvable),
        );

        return self::FAILURE;
    }

    /**
     * @param  array{renewal: int, grade_slip: int, devotion: int}  $checked
     * @param  array<int, array<string, mixed>>  $unresolvable
     */
    private function auditRenewalDocuments(array &$checked, array &$unresolvable): void
    {
        $storage = null;
        $storageError = null;

        try {
            $storage = app(PrivateDocumentStorage::class);
        } catch (\Throwable $exception) {
            $storageError = $exception->getMessage();
        }

        RenewalDocument::query()
            ->with(['renewalRequest.user:id,name,user_code', 'renewalRequest.academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->orderBy('id')
            ->chunkById(200, function ($documents) use (&$checked, &$unresolvable, $storage, $storageError): void {
                foreach ($documents as $document) {
                    $checked['renewal']++;
                    $reason = $this->checkRenewalDocument($document, $storage, $storageError);

                    if ($reason !== null) {
                        $user = $document->renewalRequest?->user;
                        $unresolvable[] = [
                            'model' => 'renewal_document',
                            'id' => (int) $document->id,
                            'student' => $user ? trim(($user->user_code ? "{$user->user_code} · " : '').$user->name) : '—',
                            'term' => $document->renewalRequest?->academicTerm?->label ?? '—',
                            'descriptor' => (string) $document->type,
                            'status' => (string) $document->status,
                            'reason' => $reason,
                        ];
                    }
                }
            });
    }

    private function checkRenewalDocument(
        RenewalDocument $document,
        ?PrivateDocumentStorage $storage,
        ?string $storageError,
    ): ?string {
        try {
            $providerKey = $document->provider_key;
        } catch (DecryptException) {
            return 'provider_key_decrypt_failed (APP_KEY mismatch or corrupted record)';
        }

        if (blank($providerKey)) {
            return 'provider_key_empty';
        }

        if ($storage === null) {
            return 'storage_unconfigured: '.($storageError ?? 'PrivateDocumentStorage unavailable');
        }

        try {
            if (! $storage->exists((string) $providerKey)) {
                return "file_missing ({$document->provider})";
            }
        } catch (\Throwable $exception) {
            return 'storage_check_error: '.$exception->getMessage();
        }

        return null;
    }

    /**
     * @param  array{renewal: int, grade_slip: int, devotion: int}  $checked
     * @param  array<int, array<string, mixed>>  $unresolvable
     */
    private function auditGradeSlips(array &$checked, array &$unresolvable): void
    {
        $disk = Storage::disk('local');
        $privateStorage = app(PrivateDocumentStorage::class);

        GradeSlipSubmission::query()
            ->with(['user:id,name,user_code', 'academicTerm:id,academic_year_start,academic_year_end,semester', 'studentDocument'])
            ->orderBy('id')
            ->chunkById(200, function ($submissions) use (&$checked, &$unresolvable, $disk, $privateStorage): void {
                foreach ($submissions as $submission) {
                    $checked['grade_slip']++;
                    $path = (string) ($submission->file_path ?? '');
                    $reason = null;

                    if ($submission->studentDocument !== null) {
                        try {
                            $providerKey = $submission->studentDocument->provider_key;
                            $reason = blank($providerKey)
                                ? 'provider_key_empty'
                                : (! $privateStorage->exists($providerKey) ? 'file_missing (private storage)' : null);
                        } catch (DecryptException) {
                            $reason = 'provider_key_decrypt_failed (APP_KEY mismatch or corrupted record)';
                        } catch (\Throwable $exception) {
                            $reason = 'storage_check_error: '.$exception->getMessage();
                        }
                    } elseif ($path === '' || ! $disk->exists($path)) {
                        $reason = $path === '' ? 'file_path_empty' : 'file_missing (local)';
                    }

                    if ($reason !== null) {
                        $user = $submission->user;
                        $unresolvable[] = [
                            'model' => 'grade_slip',
                            'id' => (int) $submission->id,
                            'student' => $user ? trim(($user->user_code ? "{$user->user_code} · " : '').$user->name) : '—',
                            'term' => $submission->academicTerm?->label ?? '—',
                            'descriptor' => 'GWA '.($submission->gwa ?? '—'),
                            'status' => (string) $submission->status,
                            'reason' => $reason,
                        ];
                    }
                }
            });
    }

    /**
     * @param  array{renewal: int, grade_slip: int, devotion: int}  $checked
     * @param  array<int, array<string, mixed>>  $unresolvable
     */
    private function auditDevotionNotebooks(array &$checked, array &$unresolvable): void
    {
        $disk = Storage::disk('local');

        DevotionNotebook::query()
            ->with(['user:id,name,user_code', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
            ->orderBy('id')
            ->chunkById(200, function ($notebooks) use (&$checked, &$unresolvable, $disk): void {
                foreach ($notebooks as $notebook) {
                    $checked['devotion']++;
                    $path = (string) ($notebook->file_path ?? '');

                    if ($path === '' || ! $disk->exists($path)) {
                        $user = $notebook->user;
                        $unresolvable[] = [
                            'model' => 'devotion_notebook',
                            'id' => (int) $notebook->id,
                            'student' => $user ? trim(($user->user_code ? "{$user->user_code} · " : '').$user->name) : '—',
                            'term' => $notebook->academicTerm?->label ?? '—',
                            'descriptor' => 'Month '.($notebook->month_number ?? '—'),
                            'status' => (string) $notebook->status,
                            'reason' => $path === '' ? 'file_path_empty' : 'file_missing (local)',
                        ];
                    }
                }
            });
    }
}
