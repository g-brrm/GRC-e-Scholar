<?php

namespace App\Contracts;

use App\Support\ScholarshipAiReviewResult;

interface ScholarshipAiTriageClient
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function review(array $payload): ScholarshipAiReviewResult;
}
