<?php

use App\Models\AcademicTerm;
use App\Models\RenewalDocument;
use App\Models\RenewalDocumentVersion;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\User;
use App\Services\GoogleDrivePrivateDocumentStorage;
use App\Services\ScholarshipApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

function privateDocumentStaff(): User
{
    $staff = User::factory()->create();
    assignTestPrimaryRole($staff, 'scholarship_head');

    return $staff->fresh();
}

function privateDocumentRequest(User $student): RenewalRequest
{
    $term = AcademicTerm::active();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    return RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'draft',
    ]);
}

test('renewal documents are private to the owner and authorized reviewers', function (): void {
    $staff = privateDocumentStaff();
    $student = User::factory()->create();
    $otherStudent = User::factory()->create();
    $student->assignRole('student');
    $otherStudent->assignRole('student');
    $request = privateDocumentRequest($student);

    $document = app(ScholarshipApplicationService::class)->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );

    $url = route('scholarship.documents.file', [
        'type' => 'renewal-document',
        'document' => $document->id,
    ]);

    $this->actingAs($student)->get($url)->assertOk();
    $this->actingAs($otherStudent)->get($url)->assertForbidden();
    $this->actingAs($staff)->get($url)->assertOk();
});

test('superadmins can review protected renewal documents without making them public', function (): void {
    $superAdmin = User::factory()->create();
    assignTestPrimaryRole($superAdmin, 'superadmin');
    $superAdmin->givePermissionTo('scholarship.documents.review');

    $student = User::factory()->create();
    assignTestPrimaryRole($student, 'student');
    $request = privateDocumentRequest($student);
    $document = app(ScholarshipApplicationService::class)->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );

    $this->actingAs($superAdmin)
        ->get(route('scholarship.documents.file', [
            'type' => 'renewal-document',
            'document' => $document->id,
        ]))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, private');
});

test('renewal document uploads validate type and replace the same evidence slot', function (): void {
    $student = User::factory()->create();
    $request = privateDocumentRequest($student);
    $service = app(ScholarshipApplicationService::class);

    expect(fn (): RenewalDocument => $service->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.txt', 10, 'text/plain'),
        $student,
    ))->toThrow(ValidationException::class);

    $first = $service->attachRenewalDocument(
        $request,
        'gradeslip',
        UploadedFile::fake()->create('gradeslip.pdf', 100, 'application/pdf'),
        $student,
    );
    $firstKey = $first->provider_key;
    app(ScholarshipApplicationService::class)->verifyRenewalDocument(
        $first,
        privateDocumentStaff(),
        'rejected',
        'The page is unreadable.',
    );

    $second = $service->attachRenewalDocument(
        $request->fresh(),
        'gradeslip',
        UploadedFile::fake()->create('gradeslip-replacement.pdf', 100, 'application/pdf'),
        $student,
    );

    expect($second->id)->toBe($first->id)
        ->and(RenewalDocument::query()->where('renewal_request_id', $request->id)->where('type', 'gradeslip')->count())->toBe(1)
        ->and(Storage::disk('local')->exists($firstKey))->toBeTrue()
        ->and(Storage::disk('local')->exists($second->provider_key))->toBeTrue()
        ->and(RenewalDocumentVersion::query()->where('renewal_document_id', $first->id)->value('review_notes'))->toBe('The page is unreadable.');
});

test('authorized staff can verify a renewal document without auto-approving the request', function (): void {
    $staff = privateDocumentStaff();
    $student = User::factory()->create();
    $request = privateDocumentRequest($student);
    $document = app(ScholarshipApplicationService::class)->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );

    $verified = app(ScholarshipApplicationService::class)->verifyRenewalDocument($document, $staff);

    expect($verified->status)->toBe('verified')
        ->and($request->fresh()->status)->toBe('draft');
});

test('staff cannot verify a renewal document whose private object is unavailable', function (): void {
    $staff = privateDocumentStaff();
    $student = User::factory()->create();
    $request = privateDocumentRequest($student);
    $document = app(ScholarshipApplicationService::class)->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );

    Storage::disk('local')->delete($document->provider_key);

    expect(fn (): RenewalDocument => app(ScholarshipApplicationService::class)->verifyRenewalDocument($document, $staff))
        ->toThrow(ValidationException::class);

    expect($document->fresh()->status)->toBe('pending');
});

test('staff can reject an unavailable renewal document with a reason', function (): void {
    $staff = privateDocumentStaff();
    $student = User::factory()->create();
    $request = privateDocumentRequest($student);
    $document = app(ScholarshipApplicationService::class)->attachRenewalDocument(
        $request,
        'old_cor',
        UploadedFile::fake()->create('old-cor.pdf', 100, 'application/pdf'),
        $student,
    );

    Storage::disk('local')->delete($document->provider_key);

    $rejected = app(ScholarshipApplicationService::class)->verifyRenewalDocument(
        $document,
        $staff,
        'rejected',
        'The uploaded document is unavailable for review.',
    );

    expect($rejected->status)->toBe('rejected')
        ->and($rejected->review_notes)->toBe('The uploaded document is unavailable for review.');
});

test('google drive storage fails closed until office credentials are configured', function (): void {
    $storage = new GoogleDrivePrivateDocumentStorage([]);

    expect(fn (): mixed => $storage->put(
        UploadedFile::fake()->create('old-cor.pdf', 10, 'application/pdf'),
        'renewal-documents/test.pdf',
    ))->toThrow(RuntimeException::class);
});

test('livewire temporary uploads allow renewal PDF documents', function (): void {
    expect(collect(config('livewire.temporary_file_upload.rules'))
        ->filter(fn (mixed $rule): bool => is_string($rule))
        ->contains(fn (string $rule): bool => str_contains($rule, 'pdf')))
        ->toBeTrue();
});

test('google drive storage uses the related multipart contract and refreshed bearer token', function (): void {
    Http::fake(function (Request $request) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response(['access_token' => 'drive-access-token'], 200);
        }

        if (str_starts_with($request->url(), 'https://www.googleapis.com/upload/drive/v3/files')) {
            expect($request->header('Authorization')[0] ?? null)->toBe('Bearer drive-access-token')
                ->and($request->header('Content-Type')[0] ?? '')->toContain('multipart/related')
                ->and($request->body())->toContain('test.pdf')
                ->and($request->body())->toContain('private document contents');

            return Http::response([
                'id' => 'drive-file-123',
                'name' => 'renewal-documents/test.pdf',
                'mimeType' => 'application/pdf',
                'size' => '25',
                'md5Checksum' => 'drive-checksum',
            ], 200);
        }

        if (str_starts_with($request->url(), 'https://www.googleapis.com/drive/v3/files/drive-file-123')) {
            return match ($request->method()) {
                'GET' => Http::response('private document contents', 200, ['Content-Type' => 'application/pdf']),
                'DELETE' => Http::response([], 204),
                default => Http::response([], 405),
            };
        }

        return Http::response([], 404);
    });

    $storage = new GoogleDrivePrivateDocumentStorage([
        'enabled' => true,
        'folder_id' => 'office-folder',
        'client_id' => 'client-id',
        'client_secret' => 'client-secret',
        'refresh_token' => 'refresh-token',
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'old-cor.pdf',
        'private document contents',
    );

    $stored = $storage->put($file, 'renewal-documents/test.pdf');
    $download = $storage->download($stored->providerKey);
    $storage->delete($stored->providerKey);

    expect($stored->providerKey)->toBe('drive-file-123')
        ->and($download->getContent())->toBe('private document contents')
        ->and($download->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($download->headers->get('Cache-Control'))->toContain('private')
        ->and($download->headers->get('Cache-Control'))->toContain('no-store');

    Http::assertSentCount(6);
});

test('google drive storage fails closed when token refresh or upload fails', function (): void {
    Http::fake(function (Request $request) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response([], 401);
        }

        return Http::response([], 500);
    });

    $storage = new GoogleDrivePrivateDocumentStorage([
        'enabled' => true,
        'folder_id' => 'office-folder',
        'client_id' => 'client-id',
        'client_secret' => 'client-secret',
        'refresh_token' => 'refresh-token',
    ]);

    expect(fn (): mixed => $storage->put(
        UploadedFile::fake()->create('old-cor.pdf', 10, 'application/pdf'),
        'renewal-documents/test.pdf',
    ))->toThrow(RuntimeException::class);

    Http::fake(function (Request $request) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response(['access_token' => 'drive-access-token'], 200);
        }

        return Http::response([], 503);
    });

    expect(fn (): mixed => $storage->put(
        UploadedFile::fake()->create('old-cor.pdf', 10, 'application/pdf'),
        'renewal-documents/test.pdf',
    ))->toThrow(RuntimeException::class);
});

test('google drive storage uses resumable upload for documents over five megabytes', function (): void {
    Http::fake(function (Request $request) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response(['access_token' => 'drive-access-token'], 200);
        }

        if (str_starts_with($request->url(), 'https://www.googleapis.com/upload/drive/v3/files')
            && $request->hasHeader('X-Upload-Content-Type')) {
            expect($request->header('X-Upload-Content-Type')[0] ?? null)->toBe('application/pdf')
                ->and((int) ($request->header('X-Upload-Content-Length')[0] ?? 0))->toBeGreaterThan(5 * 1024 * 1024)
                ->and($request->header('Content-Type')[0] ?? '')->toContain('application/json');

            return Http::response([], 200, ['Location' => 'https://drive-upload.example/session/123']);
        }

        if ($request->url() === 'https://drive-upload.example/session/123') {
            expect($request->method())->toBe('PUT')
                ->and($request->header('Content-Type')[0] ?? null)->toBe('application/pdf');

            return Http::response([
                'id' => 'drive-file-large',
                'mimeType' => 'application/pdf',
                'size' => '0',
            ], 200);
        }

        return Http::response([], 404);
    });

    $storage = new GoogleDrivePrivateDocumentStorage([
        'enabled' => true,
        'folder_id' => 'office-folder',
        'client_id' => 'client-id',
        'client_secret' => 'client-secret',
        'refresh_token' => 'refresh-token',
    ]);

    $stored = $storage->put(
        UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
        'renewal-documents/large.pdf',
    );

    expect($stored->providerKey)->toBe('drive-file-large');
});
