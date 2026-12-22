<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ScholarshipAiReview extends Model
{
    protected $fillable = [
        'reviewable_type',
        'reviewable_id',
        'status',
        'recommendation',
        'confidence',
        'reasons',
        'summary',
        'provider',
        'model',
        'schema_version',
        'input_hash',
        'response_payload',
        'error_message',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'reasons' => 'array',
            'response_payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }
}
