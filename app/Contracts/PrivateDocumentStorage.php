<?php

namespace App\Contracts;

use App\Support\StoredPrivateDocument;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

interface PrivateDocumentStorage
{
    public function put(UploadedFile $file, string $objectName): StoredPrivateDocument;

    public function exists(string $providerKey): bool;

    public function download(string $providerKey): Response;

    public function delete(string $providerKey): void;
}
