@php use App\Enums\StudentStatus; @endphp

<div class="admin-page">
    @if (! $embedded)
        {{-- Breadcrumb --}}
        <div class="hidden items-center gap-2 text-sm text-zinc-400 lg:flex">
            <span>Student</span>
            <flux:icon.chevron-right class="size-4" />
            <span class="text-zinc-900 dark:text-zinc-100">Devotion Notebook</span>
        </div>

        <div class="lg:mt-4">
            <h2 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white lg:text-2xl">Devotion Notebook</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $currentTermLabel }}</p>
        </div>

        {{-- Section A: Summary Card --}}
        <div class="mt-6">
            <flux:card class="p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <flux:icon.book-open class="size-6 text-zinc-500 dark:text-zinc-400" />
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion Notebook</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Submit your monthly devotion notebook for verification</p>
                        </div>
                    </div>
                    <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($overallStatus)->badgeColor()" size="sm">
                        {{ StudentStatus::fromOrDefault($overallStatus)->label() }}
                    </flux:badge>
                </div>

                {{-- Progress circles --}}
                <div class="mt-6 flex items-center justify-center gap-6">
                    @foreach ($months as $monthData)
                        <div class="flex flex-col items-center gap-1.5">
                            <div @class([
                                'flex size-10 items-center justify-center rounded-full border-2',
                                'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' => $monthData['status'] === 'approved',
                                'border-red-500 bg-red-50 dark:bg-red-500/10' => $monthData['status'] === 'rejected',
                                'border-amber-500 bg-amber-50 dark:bg-amber-500/10' => $monthData['status'] === 'pending',
                                'border-zinc-300 bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-700/50' => $monthData['status'] === 'not_started',
                            ])>
                                @if ($monthData['status'] === 'approved')
                                    <flux:icon.check class="size-5 text-emerald-600 dark:text-emerald-400" />
                                @elseif ($monthData['status'] === 'rejected')
                                    <flux:icon.x-mark class="size-5 text-red-600 dark:text-red-400" />
                                @elseif ($monthData['status'] === 'pending')
                                    <flux:icon.clock class="size-4 text-amber-600 dark:text-amber-400" />
                                @else
                                    <span class="text-sm font-bold text-zinc-400 dark:text-zinc-500">{{ $monthData['month'] }}</span>
                                @endif
                            </div>
                            <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Month {{ $monthData['month'] }}</span>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        </div>
    @else
        {{-- Embedded Compact 4-Row Checklist Card --}}
        <section class="admin-card overflow-hidden">
            <div class="admin-card-head">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Devotion Notebook Submissions</h3>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">Upload PDF, JPG, or PNG (max 10 MB).</p>
                </div>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($months as $monthData)
                    <div class="flex flex-col gap-2 px-4 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div @class([
                                    'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' => $monthData['status'] === 'approved',
                                    'bg-red-500/15 text-red-600 dark:text-red-400' => $monthData['status'] === 'rejected',
                                    'bg-amber-500/15 text-amber-600 dark:text-amber-400' => $monthData['status'] === 'pending',
                                    'bg-zinc-200 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400' => $monthData['status'] === 'not_started',
                                ])>
                                    {{ $monthData['month'] }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Month {{ $monthData['month'] }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ StudentStatus::fromOrDefault($monthData['status'])->label() }}</p>
                                </div>
                            </div>

                            @if ($monthData['status'] === 'not_started')
                                <flux:button wire:click="openUploadModal({{ $monthData['month'] }})" size="sm" variant="primary" icon="arrow-up-tray">
                                    Upload
                                </flux:button>
                            @elseif ($monthData['status'] === 'rejected')
                                <flux:button wire:click="openUploadModal({{ $monthData['month'] }})" size="sm" variant="primary" icon="arrow-up-tray">
                                    Re-upload
                                </flux:button>
                            @elseif ($monthData['status'] === 'pending')
                                <flux:badge class="grc-tag" color="amber" size="sm">Pending</flux:badge>
                            @elseif ($monthData['status'] === 'approved')
                                <flux:badge class="grc-tag" color="emerald" size="sm">Approved</flux:badge>
                            @endif
                        </div>

                        @if ($monthData['status'] === 'rejected' && $monthData['rejection_reason'])
                            <div class="rounded-md bg-red-50 px-3 py-2 text-xs text-red-700 dark:bg-red-500/10 dark:text-red-300">
                                {{ $monthData['rejection_reason'] }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if (! $embedded)
        {{-- Section B: Month Cards --}}
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ($months as $monthData)
                <flux:card class="p-5">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Month {{ $monthData['month'] }}</span>
                            <flux:badge class="grc-tag" :color="StudentStatus::fromOrDefault($monthData['status'])->badgeColor()" size="sm">
                                {{ StudentStatus::fromOrDefault($monthData['status'])->label() }}
                            </flux:badge>
                        </div>
                    </div>

                    @if ($monthData['status'] === 'rejected' && $monthData['rejection_reason'])
                        <div class="mt-3 rounded-md bg-red-50 p-3 dark:bg-red-500/10">
                            <div class="flex items-start gap-2">
                                <flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400" />
                                <p class="text-sm text-red-700 dark:text-red-300">{{ $monthData['rejection_reason'] }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="mt-4">
                        @if ($monthData['status'] === 'not_started')
                            <flux:button wire:click="openUploadModal({{ $monthData['month'] }})" size="sm" variant="primary" icon="arrow-up-tray">
                                Upload
                            </flux:button>
                        @elseif ($monthData['status'] === 'rejected')
                            <flux:button wire:click="openUploadModal({{ $monthData['month'] }})" size="sm" variant="primary" icon="arrow-up-tray">
                                Re-upload
                            </flux:button>
                        @elseif ($monthData['status'] === 'pending')
                            <p class="text-xs text-amber-600 dark:text-amber-400">Awaiting verification</p>
                        @elseif ($monthData['status'] === 'approved')
                            <p class="text-xs text-emerald-600 dark:text-emerald-400">Approved</p>
                        @endif
                    </div>
                </flux:card>
            @endforeach
        </div>
    @endif

    {{-- Section C: Upload Modal --}}
    <flux:modal name="devotion-upload" wire:model="showUploadModal" :closable="false" focusable class="grc-modal-shell max-w-lg">
        <form wire:submit="uploadDevotion" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $uploadMonth ? "Upload Devotion Notebook - Month {$uploadMonth}" : 'Upload Devotion Notebook' }}
                </flux:heading>
                <flux:subheading>
                    Please upload your devotion notebook file. Accepted formats: PDF, JPG, PNG (max 10 MB).
                </flux:subheading>
            </div>

            <flux:input
                wire:model="file"
                type="file"
                required
                label="Devotion Notebook File"
                accept=".pdf,.jpg,.jpeg,.png"
            />

            @error('file')
                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button" wire:click="closeUploadModal">
                        Cancel
                    </flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Upload
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
