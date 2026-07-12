@php use App\Enums\StudentStatus; @endphp

<div>
    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Student</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Gratis Hours</span>
    </div>

    <div class="mt-4">
        <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">My Gratis Hours</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Summary Card --}}
        <flux:card class="p-6">
            <div class="flex items-center gap-2">
                <flux:icon.clock class="size-5 text-zinc-500 dark:text-zinc-400" />
                <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Total Submitted</span>
                <flux:badge :color="StudentStatus::fromOrDefault($gratisStatus)->badgeColor()" size="sm">{{ StudentStatus::fromOrDefault($gratisStatus)->label() }}</flux:badge>
            </div>

            <div class="mt-6">
                <div class="flex items-baseline justify-between">
                    <span class="text-4xl font-bold text-zinc-900 dark:text-white">{{ $totalGratisHours }}</span>
                    <span class="text-sm text-zinc-500 dark:text-zinc-400">/ 40 hrs required</span>
                </div>
                <div class="mt-3 h-3 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div
                        class="h-3 rounded-full {{ StudentStatus::fromOrDefault($gratisStatus)->progressColor() }}"
                        style="width: {{ min(100, (($totalGratisHours ?? 0) / 40) * 100) }}%"
                    ></div>
                </div>
                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $verifiedHours }} hrs verified &middot; {{ max(0, $totalGratisHours - $verifiedHours) }} hrs pending verification
                </p>
            </div>
        </flux:card>

        {{-- Info Card --}}
        <flux:card class="p-6">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Requirements</h3>
            <ul class="mt-3 space-y-2 text-sm text-zinc-600 dark:text-zinc-300">
                <li class="flex items-start gap-2">
                    <flux:icon.check-circle class="mt-0.5 size-4 text-emerald-500" />
                    <span>Complete at least <strong>40 hours</strong> of gratis service per term.</span>
                </li>
                <li class="flex items-start gap-2">
                    <flux:icon.check-circle class="mt-0.5 size-4 text-emerald-500" />
                    <span>Hours must be <strong>verified</strong> by a department approver.</span>
                </li>
                <li class="flex items-start gap-2">
                    <flux:icon.check-circle class="mt-0.5 size-4 text-emerald-500" />
                    <span>Only verified hours count toward renewal eligibility.</span>
                </li>
            </ul>
        </flux:card>
    </div>
</div>
