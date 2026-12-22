<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ScholarshipReviewMetrics
{
    /** @var array<int, string> */
    public const PENDING_STATUSES = ['submitted', 'pending_review', 'pending'];

    /** @var array<int, string> */
    public const REVIEWABLE_STATUSES = ['submitted', 'pending_review'];

    /**
     * Apply the shared three-day overdue definition used by Reports and the daily digest.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function overdue(Builder $query, CarbonInterface $cutoff): Builder
    {
        return $query
            ->whereIn('status', self::PENDING_STATUSES)
            ->where(function (Builder $query) use ($cutoff): void {
                $query->where('submitted_at', '<=', $cutoff)
                    ->orWhere(function (Builder $fallback) use ($cutoff): void {
                        $fallback->whereNull('submitted_at')
                            ->where('created_at', '<=', $cutoff);
                    });
            });
    }
}
