<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportChunk extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'import_session_id',
        'chunk_index',
        'rows_json',
        'total_rows',
        'status',
        'created_count',
        'updated_count',
        'skipped_count',
        'failed_count',
        'errors',
        'attempts',
        'processing_started_at',
        'completed_at',
    ];

    protected $casts = [
        'errors' => 'array',
        'processing_started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function importSession(): BelongsTo
    {
        return $this->belongsTo(ImportSession::class);
    }
}
