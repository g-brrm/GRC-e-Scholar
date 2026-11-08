<?php

namespace App\Support;

final readonly class StoredPrivateDocument
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $provider,
        public string $providerKey,
        public string $originalName,
        public string $mimeType,
        public int $sizeBytes,
        public string $checksum,
        public array $metadata = [],
    ) {}
}
