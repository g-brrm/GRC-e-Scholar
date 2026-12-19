@props([
    'readiness' => [],
    'maxPills' => 4,
])

@php
    $requirements = is_array($readiness['requirements'] ?? null) ? $readiness['requirements'] : [];
    $reasons = is_array($readiness['blocking_reasons'] ?? null) ? $readiness['blocking_reasons'] : [];
    $pills = [];

    foreach ($requirements as $key => $req) {
        $isComplete = (bool) ($req['isComplete'] ?? $req['is_complete'] ?? false);
        if ($isComplete) {
            continue;
        }

        $label = (string) ($req['label'] ?? '');
        $completed = $req['completed'] ?? null;
        $required = $req['required'] ?? null;
        $status = (string) ($req['status'] ?? '');
        $shortKey = is_string($key) ? $key : strtolower((string) ($req['key'] ?? ''));

        $text = match (true) {
            str_contains($shortKey, 'gratis') && $completed !== null && $required !== null => 'Gratis '.rtrim(rtrim(number_format((float) $completed, 1), '0'), '.').'/'.rtrim(rtrim(number_format((float) $required, 1), '0'), '.'),
            str_contains($shortKey, 'duty') && $completed !== null && $required !== null => 'Duty '.rtrim(rtrim(number_format((float) $completed, 1), '0'), '.').'/'.rtrim(rtrim(number_format((float) $required, 1), '0'), '.'),
            str_contains($shortKey, 'old_cor') => 'COR '.($status !== '' ? str($status)->replace('_', ' ')->lower() : 'pending'),
            str_contains($shortKey, 'grade_slip') || str_contains($shortKey, 'gradeslip') => 'Gradeslip '.($status !== '' ? str($status)->replace('_', ' ')->lower() : 'pending'),
            str_contains($shortKey, 'academic') || str_contains($shortKey, 'gwa') => 'GWA '.($completed !== null ? number_format((float) $completed, 2) : '—'),
            str_contains($shortKey, 'devotion') => 'Devotion '.($completed !== null && $required !== null ? $completed.'/'.$required : 'pending'),
            str_contains($shortKey, 'fellowship') => 'Fellowship '.($completed !== null && $required !== null ? $completed.'/'.$required : 'pending'),
            str_contains($shortKey, 'caregroup') => 'Caregroup '.($completed !== null && $required !== null ? $completed.'/'.$required : 'pending'),
            default => $label !== '' ? \Illuminate\Support\Str::limit($label, 22) : \Illuminate\Support\Str::limit(str($shortKey)->replace('_', ' ')->title(), 22),
        };

        $tone = str_contains($status, 'reject')
            ? 'bg-rose-500/12 text-rose-700 ring-rose-500/20 dark:text-rose-300'
            : (str_contains($status, 'pending') || str_contains($status, 'awaiting')
                ? 'bg-sky-500/12 text-sky-700 ring-sky-500/20 dark:text-sky-300'
                : 'bg-zinc-100 text-zinc-700 ring-zinc-300/70 dark:bg-zinc-800/80 dark:text-zinc-300 dark:ring-zinc-700/70');

        $pills[] = ['text' => $text, 'title' => $label !== '' ? $label : $text, 'tone' => $tone];
    }

    if ($pills === [] && $reasons !== []) {
        foreach ($reasons as $reason) {
            $r = trim((string) $reason);
            if ($r === '') {
                continue;
            }
            $short = match (true) {
                (bool) preg_match('/gratis\s*hours?\s*:\s*([\d.]+)\s*\/\s*([\d.]+)/i', $r, $m) => "Gratis {$m[1]}/{$m[2]}",
                (bool) preg_match('/duty\s*(?:hours?)?\s*:\s*([\d.]+)\s*\/\s*([\d.]+)/i', $r, $m) => "Duty {$m[1]}/{$m[2]}",
                (bool) preg_match('/gwa/i', $r) => preg_match('/([\d.]+)/', $r, $m) ? "GWA {$m[1]}" : 'GWA —',
                (bool) preg_match('/old\s*cor/i', $r) => stripos($r, 'reject') !== false ? 'COR rejected' : 'COR pending',
                (bool) preg_match('/grade\s*slip/i', $r) => stripos($r, 'reject') !== false ? 'Gradeslip rejected' : 'Gradeslip pending',
                (bool) preg_match('/devotion/i', $r) => 'Devotion pending',
                (bool) preg_match('/policy/i', $r) => 'Policy missing',
                default => \Illuminate\Support\Str::limit(rtrim($r, '.'), 26),
            };
            $tone = stripos($r, 'reject') !== false || stripos($r, 'policy') !== false
                ? 'bg-rose-500/12 text-rose-700 ring-rose-500/20 dark:text-rose-300'
                : 'bg-amber-500/12 text-amber-800 ring-amber-500/20 dark:text-amber-300';
            $pills[] = ['text' => $short, 'title' => $r, 'tone' => $tone];
        }
    }

    $visible = array_slice($pills, 0, $maxPills);
    $overflow = max(0, count($pills) - count($visible));
@endphp

@if ($visible !== [])
    <div class="mt-1 flex flex-wrap items-center gap-1" data-blocker-pills>
        @foreach ($visible as $pill)
            <span
                title="{{ $pill['title'] }}"
                class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-medium tabular-nums ring-1 ring-inset {{ $pill['tone'] }}"
            >
                {{ $pill['text'] }}
            </span>
        @endforeach
        @if ($overflow > 0)
            <span class="inline-flex items-center rounded-md bg-zinc-500/10 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:text-zinc-400">
                +{{ $overflow }}
            </span>
        @endif
    </div>
@endif
