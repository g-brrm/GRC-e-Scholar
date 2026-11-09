<?php

namespace App\Services;

use App\Contracts\PrivateDocumentStorage;
use App\Support\StoredPrivateDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class FilesystemPrivateDocumentStorage implements PrivateDocumentStorage
{
    public function put(UploadedFile $file, string $objectName): StoredPrivateDocument
    {
        $providerKey = $file->storeAs('', $objectName, 'local');

        if ($providerKey === false) {
            throw new \RuntimeException('The private document could not be stored.');
        }

        return new StoredPrivateDocument(
            provider: 'filesystem',
            providerKey: $providerKey,
            originalName: (string) $file->getClientOriginalName(),
            mimeType: (string) ($file->getMimeType() ?: $file->getClientMimeType()),
            sizeBytes: (int) $file->getSize(),
            checksum: hash_file('sha256', (string) $file->getRealPath()),
        );
    }

    public function exists(string $providerKey): bool
    {
        return Storage::disk('local')->exists($providerKey);
    }

    public function download(string $providerKey): Response
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($providerKey)) {
            abort(404);
        }

        return $disk->response($providerKey, basename($providerKey));
    }

    public function delete(string $providerKey): void
    {
        Storage::disk('local')->delete($providerKey);
    }
}
