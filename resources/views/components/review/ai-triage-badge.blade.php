@props([
    'review' => null,
])

@if ($review)
    @php
        $recommendation = (string) ($review->recommendation ?? '');
        $label = str($recommendation)->replace('_', ' ')->title()->toString();
        $confidencePct = is_numeric($review->confidence)
            ? (int) round(((float) $review->confidence) * 100)
            : null;
        $color = match ($recommendation) {
            'possible_data_inconsistency' => 'rose',
            'waiting_for_evidence' => 'amber',
            default => 'sky',
        };
        $reviewedAt = $review->reviewed_at
            ? \Carbon\CarbonImmutable::parse($review->reviewed_at)
                ->setTimezone(config('app.display_timezone', 'Asia/Manila'))
                ->format('M d, Y h:i A')
            : null;
        $tooltip = implode(' · ', array_filter([
            filled($review->summary) ? $review->summary : null,
            $confidencePct !== null ? "Confidence: {$confidencePct}%" : null,
            $reviewedAt ? "Assessed {$reviewedAt}" : null,
            'Advisory only — final approval follows scholarship rules.',
        ]));
    @endphp

    <div class="inline-flex max-w-[16rem] flex-col items-start gap-0.5" data-ai-triage-badge>
        <flux:badge size="sm" :color="$color" :title="$tooltip">
            AI: {{ $label }}@if ($confidencePct !== null) <span class="tabular-nums opacity-80">({{ $confidencePct }}%)</span>@endif
        </flux:badge>
        @if (filled($review->summary))
            <span class="line-clamp-2 text-left text-[11px] leading-tight text-zinc-500 dark:text-zinc-400" title="{{ $tooltip }}">
                {{ $review->summary }}
            </span>
        @endif
    </div>
@endif
