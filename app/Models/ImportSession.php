<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ImportSession extends Model
{
    protected $fillable = [
        'session_uuid',
        'user_id',
        'role_name',
        'original_filename',
        'file_hash',
        'total_rows',
        'total_chunks',
        'status',
        'processed_chunks',
        'created_count',
        'updated_count',
        'skipped_count',
        'failed_count',
        'aggregate_errors',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'aggregate_errors' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ImportChunk::class);
    }

    public function errors(): HasMany
    {
        return $this->hasMany(ImportError::class);
    }

    /**
     * Increment session counters atomically.
     */
    public function incrementCounters(int $created, int $updated, int $skipped, int $failed): void
    {
        static::where('id', $this->id)
            ->update([
                'processed_chunks' => DB::raw('processed_chunks + 1'),
                'created_count' => DB::raw('created_count + '.(int) $created),
                'updated_count' => DB::raw('updated_count + '.(int) $updated),
                'skipped_count' => DB::raw('skipped_count + '.(int) $skipped),
                'failed_count' => DB::raw('failed_count + '.(int) $failed),
            ]);
    }

    /**
     * Mark session as finalized.
     */
    public function finalize(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }
}
