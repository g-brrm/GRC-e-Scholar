<?php

namespace App\Services;

use App\Contracts\PrivateDocumentStorage;
use App\Support\StoredPrivateDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class GoogleDrivePrivateDocumentStorage implements PrivateDocumentStorage
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config) {}

    public function put(UploadedFile $file, string $objectName): StoredPrivateDocument
    {
        $this->assertConfigured();
        $stream = fopen((string) $file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new \RuntimeException('The private document could not be opened.');
        }

        try {
            $accessToken = $this->accessToken();
            $metadata = json_encode([
                'name' => $objectName,
                'parents' => [(string) $this->config['folder_id']],
            ], JSON_THROW_ON_ERROR);
            $mimeType = (string) $file->getMimeType();
            $sizeBytes = (int) $file->getSize();

            if ($sizeBytes > 5 * 1024 * 1024) {
                $response = $this->resumableUpload($stream, $accessToken, $metadata, $mimeType, $sizeBytes);
            } else {
                $response = $this->multipartUpload($stream, $accessToken, $metadata, $mimeType);
            }
        } finally {
            fclose($stream);
        }

        if ($response->failed() || ! filled($response->json('id'))) {
            throw new \RuntimeException('Google Drive rejected the private document upload.');
        }

        return new StoredPrivateDocument(
            provider: 'google_drive',
            providerKey: (string) $response->json('id'),
            originalName: (string) $file->getClientOriginalName(),
            mimeType: (string) ($response->json('mimeType') ?: $mimeType),
            sizeBytes: (int) ($response->json('size') ?: $file->getSize()),
            checksum: (string) ($response->json('md5Checksum') ?: hash_file('sha256', (string) $file->getRealPath())),
            metadata: ['name' => $objectName],
        );
    }

    public function exists(string $providerKey): bool
    {
        $this->assertConfigured();
        $response = Http::connectTimeout(10)
            ->timeout(30)
            ->withToken($this->accessToken())
            ->get("https://www.googleapis.com/drive/v3/files/{$providerKey}", [
                'fields' => 'id',
                'supportsAllDrives' => 'true',
            ]);

        if ($response->status() === 404) {
            return false;
        }

        if ($response->failed()) {
            throw new \RuntimeException('Google Drive could not verify the private document.');
        }

        return filled($response->json('id'));
    }

    private function multipartUpload(mixed $stream, string $accessToken, string $metadata, string $mimeType): \Illuminate\Http\Client\Response
    {
        $boundary = 'scholarship-'.bin2hex(random_bytes(16));
        $contents = stream_get_contents($stream);

        if ($contents === false) {
            throw new \RuntimeException('The private document could not be read.');
        }

        $body = "--{$boundary}\r\n"
            ."Content-Type: application/json; charset=UTF-8\r\n\r\n"
            .$metadata
            ."\r\n--{$boundary}\r\n"
            ."Content-Type: {$mimeType}\r\n\r\n"
            .$contents
            ."\r\n--{$boundary}--\r\n";

        return Http::connectTimeout(10)
            ->timeout(30)
            ->withToken($accessToken)
            ->withBody($body, "multipart/related; boundary={$boundary}")
            ->post('https://www.googleapis.com/upload/drive/v3/files', [
                'uploadType' => 'multipart',
                'supportsAllDrives' => 'true',
                'fields' => 'id,name,mimeType,size,md5Checksum',
            ]);
    }

    private function resumableUpload(mixed $stream, string $accessToken, string $metadata, string $mimeType, int $sizeBytes): \Illuminate\Http\Client\Response
    {
        $initialResponse = Http::connectTimeout(10)
            ->timeout(30)
            ->withToken($accessToken)
            ->withHeaders([
                'X-Upload-Content-Type' => $mimeType,
                'X-Upload-Content-Length' => (string) $sizeBytes,
            ])
            ->withBody($metadata, 'application/json; charset=UTF-8')
            ->post('https://www.googleapis.com/upload/drive/v3/files', [
                'uploadType' => 'resumable',
                'supportsAllDrives' => 'true',
                'fields' => 'id,name,mimeType,size,md5Checksum',
            ]);

        $uploadUrl = $initialResponse->header('Location');

        if ($initialResponse->failed() || blank($uploadUrl)) {
            throw new \RuntimeException('Google Drive could not start the private document upload.');
        }

        $contents = stream_get_contents($stream);

        if ($contents === false) {
            throw new \RuntimeException('The private document could not be read.');
        }

        return Http::connectTimeout(10)
            ->timeout(60)
            ->withToken($accessToken)
            ->withBody($contents, $mimeType)
            ->put($uploadUrl);
    }

    public function download(string $providerKey): Response
    {
        $this->assertConfigured();
        $response = Http::connectTimeout(10)
            ->timeout(30)
            ->withToken($this->accessToken())
            ->get("https://www.googleapis.com/drive/v3/files/{$providerKey}", [
                'alt' => 'media',
                'supportsAllDrives' => 'true',
            ]);

        if ($response->failed()) {
            abort($response->status() === 404 ? 404 : 502);
        }

        return response($response->body(), 200, [
            'Content-Type' => (string) $response->header('Content-Type', 'application/octet-stream'),
            'Content-Disposition' => 'attachment; filename="private-document"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function delete(string $providerKey): void
    {
        $this->assertConfigured();
        $response = Http::connectTimeout(10)
            ->timeout(30)
            ->withToken($this->accessToken())
            ->delete("https://www.googleapis.com/drive/v3/files/{$providerKey}", [
                'supportsAllDrives' => 'true',
            ]);

        if ($response->failed() && $response->status() !== 404) {
            throw new \RuntimeException('Google Drive could not delete the private document.');
        }
    }

    private function assertConfigured(): void
    {
        if (! ($this->config['enabled'] ?? false)
            || blank($this->config['folder_id'] ?? null)
            || blank($this->config['client_id'] ?? null)
            || blank($this->config['client_secret'] ?? null)
            || blank($this->config['refresh_token'] ?? null)) {
            throw new \RuntimeException('Google Drive private storage is not configured.');
        }
    }

    private function accessToken(): string
    {
        $response = Http::connectTimeout(10)
            ->timeout(30)
            ->asForm()
            ->post((string) ($this->config['token_url'] ?? 'https://oauth2.googleapis.com/token'), [
                'client_id' => $this->config['client_id'],
                'client_secret' => $this->config['client_secret'],
                'refresh_token' => $this->config['refresh_token'],
                'grant_type' => 'refresh_token',
            ]);

        if ($response->failed() || blank($response->json('access_token'))) {
            throw new \RuntimeException('Google Drive access token could not be refreshed.');
        }

        return (string) $response->json('access_token');
    }
}
