<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasStudentFileUpload
{
    protected function studentFileRules(): array
    {
        return ['file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240'];
    }

    protected function deleteOldStudentFile(?string $filePath, string $disk = 'public'): void
    {
        if ($filePath && Storage::disk($disk)->exists($filePath)) {
            Storage::disk($disk)->delete($filePath);
        }
    }
}
