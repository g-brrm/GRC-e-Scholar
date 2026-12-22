<?php

namespace App\Support;

final readonly class ScholarshipAiReviewResult
{
    /**
     * @param  array<int, string>  $reasons
     * @param  array<string, mixed>  $responsePayload
     */
    public function __construct(
        public string $provider,
        public string $model,
        public string $recommendation,
        public float $confidence,
        public array $reasons,
        public ?string $summary,
        public array $responsePayload,
    ) {}
}
