<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportError extends Model
{
    protected $fillable = [
        'import_session_id',
        'import_chunk_id',
        'row_number',
        'row_data',
        'error_type',
        'error_message',
    ];

    protected $casts = [
        'row_data' => 'array',
    ];

    public function importSession(): BelongsTo
    {
        return $this->belongsTo(ImportSession::class);
    }

    public function importChunk(): BelongsTo
    {
        return $this->belongsTo(ImportChunk::class);
    }
}
