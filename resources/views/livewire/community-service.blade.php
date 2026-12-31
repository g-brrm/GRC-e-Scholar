<div
    x-data="{
        showAssignmentModal: $wire.entangle('showAssignmentModal'),
        showDetailsModal: $wire.entangle('showDetailsModal'),
    }"
    class="admin-page min-w-0"
>
    <x-admin-module-header
        section="Fellowship & Compliance"
        title="Community Service"
        icon="hand-raised"
        description="Track Community Service assignments and the hours rendered through the existing Gratis scanner."
        management-title="Community Service Tracking"
        management-description="Rendered hours are created when a student scans out of a Community Service session."
    />

    <x-admin-stat-strip
        label="Community Service summary"
        key-prefix="community-service-stat"
        :stats="[
            ['label' => 'Assignments', 'value' => $stats['total'], 'icon' => 'clipboard-document-list', 'iconClass' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400'],
            ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'clock', 'iconClass' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
            ['label' => 'Completed', 'value' => $stats['completed'], 'icon' => 'check-circle', 'iconClass' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
        ]"
    />

    <section class="admin-card admin-card-pad mt-4 min-w-0" aria-label="Community Service filters">
        <div class="grc-filter-grid-3 grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="sr-only" for="community-service-search">Search scholars</label>
                <input id="community-service-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search scholar name or ID" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            </div>
            <div>
                <label class="sr-only" for="community-service-term">Filter by academic term</label>
                <select id="community-service-term" wire:model.live="termFilter" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="active">Active term</option>
                    <option value="all">All terms</option>
                    @foreach ($academicTerms as $term)
                        <option value="{{ $term->id }}">{{ $term->label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sr-only" for="community-service-status">Filter by status</label>
                <select id="community-service-status" wire:model.live="statusFilter" class="min-h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="all">All statuses</option>
                </select>
            </div>
        </div>
    </section>

    <section class="admin-card admin-table-panel mt-4">
        <div class="border-b border-zinc-200 px-5 py-3 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Assigned Scholars</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">CS takes priority over regular Gratis duty in the scanner while the assignment is active.</p>
        </div>

        <div class="min-w-0 overflow-x-auto" data-responsive-table="scroll" role="region" aria-label="Community Service assignments" tabindex="0">
            <flux:table class="min-w-[980px] text-sm">
                <flux:table.columns>
                    <flux:table.column>Scholar</flux:table.column>
                    <flux:table.column>Reason</flux:table.column>
                    <flux:table.column>Progress</flux:table.column>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($assignments as $assignment)
                        @php
                            $required = (float) $assignment->required_hours;
                            $rendered = (float) ($assignment->rendered_hours ?? 0);
                            $remaining = max(0, round($required - $rendered, 2));
                            $percent = $required > 0 ? min(100, (int) round(($rendered / $required) * 100)) : 0;
                        @endphp
                        <flux:table.row wire:key="community-service-assignment-{{ $assignment->id }}">
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $assignment->student?->name ?? 'Unknown scholar' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $assignment->student?->user_code ?? 'No student ID' }} · {{ $assignment->student?->department?->name ?? 'No department' }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="max-w-[260px]"><span class="line-clamp-2 text-zinc-700 dark:text-zinc-300">{{ $assignment->reason }}</span></flux:table.cell>
                            <flux:table.cell>
                                <div class="min-w-[190px]">
                                    <div class="flex items-center justify-between gap-3 text-xs font-semibold tabular-nums text-zinc-700 dark:text-zinc-200"><span>{{ number_format($rendered, 2) }} / {{ number_format($required, 2) }} hrs</span><span>{{ $remaining > 0 ? number_format($remaining, 2).' left' : 'Complete' }}</span></div>
                                    <div class="mt-2 h-2 rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-2 rounded-full {{ $remaining > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}" style="width: {{ $percent }}%"></div></div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $assignment->academicTerm?->label ?? '—' }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$assignment->status === 'active' ? 'amber' : ($assignment->status === 'completed' ? 'emerald' : 'zinc')">{{ str($assignment->status)->headline() }}</flux:badge></flux:table.cell>
                            <flux:table.cell data-col="actions" class="whitespace-nowrap text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="openDetails({{ $assignment->id }})" icon="eye">Details</flux:menu.item>
                                        @can('scholarship.scholars.update')
                                            @if ($assignment->status === 'active')
                                                <flux:menu.item wire:click="openAssignmentModal({{ $assignment->id }})" icon="pencil-square">Edit</flux:menu.item>
                                            @endif
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="6" class="py-0"><x-attendance-empty-state icon="hand-raised" title="No Community Service assignments found." description="Tag a scholar from the Scholars action menu to create a CS balance." /></flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <x-attendance-pagination :paginator="$assignments" class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-800" />
    </section>

    <div x-show="showAssignmentModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="community-service-edit-title">
        <div class="grc-modal-shell max-w-lg" x-on:click.stop>
            <h2 id="community-service-edit-title" class="text-base font-bold text-zinc-900 dark:text-zinc-100">Edit Community Service</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Required hours cannot be lower than hours already rendered.</p>
            <div class="mt-5 space-y-4">
                <flux:input wire:model="requiredHours" type="number" min="0.01" max="10000" step="0.01" label="Required hours" required />
                <x-reason-presets
                    :presets="\App\Support\ReviewPresets::forWorkflow('community_service')"
                    model="reason"
                    label="Reason"
                    maxlength="2000"
                    required
                />
                <flux:error name="assignment" />
            </div>
            <div class="mt-6 flex justify-end gap-2"><flux:button type="button" variant="ghost" wire:click="closeAssignmentModal">Cancel</flux:button><flux:button type="button" variant="primary" wire:click="saveAssignment" wire:loading.attr="disabled" wire:target="saveAssignment">Save changes</flux:button></div>
        </div>
    </div>

    <div x-show="showDetailsModal" x-cloak x-on:click.self="showDetailsModal = false; $wire.closeDetails()" class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-labelledby="community-service-details-title">
        <div class="grc-modal-shell grc-cs-details-modal w-full" x-on:click.stop>
            @if ($selectedAssignment)
                @php
                    $required = (float) $selectedAssignment->required_hours;
                    $rendered = (float) ($selectedAssignment->rendered_hours ?? 0);
                @endphp
                <div class="flex items-start justify-between gap-4 border-b border-zinc-200 pb-4 dark:border-zinc-700">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <flux:heading id="community-service-details-title" size="lg">{{ $selectedAssignment->student?->name ?? 'Scholar' }}</flux:heading>
                            <flux:badge size="sm" :color="$selectedAssignment->status === 'active' ? 'amber' : ($selectedAssignment->status === 'completed' ? 'emerald' : 'zinc')">{{ str($selectedAssignment->status)->headline() }}</flux:badge>
                        </div>
                        <flux:subheading class="mt-1 tabular-nums">{{ $selectedAssignment->student?->user_code ?? 'No student ID' }} · {{ $selectedAssignment->academicTerm?->label ?? '—' }}</flux:subheading>
                    </div>
                    <button
                        type="button"
                        x-on:click="showDetailsModal = false"
                        wire:click="closeDetails"
                        aria-label="Close modal"
                        class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                    >
                        <flux:icon.x-mark class="size-4" />
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Required</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ number_format($required, 2) }} hrs</p>
                    </div>
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Rendered</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ number_format($rendered, 2) }} hrs</p>
                    </div>
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Remaining</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-zinc-900 dark:text-zinc-100">{{ number_format(max(0, $required - $rendered), 2) }} hrs</p>
                    </div>
                </div>

                <div class="mt-4 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-[0.625rem] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Reason</p>
                    <p class="mt-1 text-sm text-zinc-800 dark:text-zinc-200">{{ $selectedAssignment->reason }}</p>
                </div>

                <div class="admin-table-panel mt-4 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <flux:table class="min-w-full text-sm">
                        <flux:table.columns>
                            <flux:table.column>Time in</flux:table.column>
                            <flux:table.column>Time out</flux:table.column>
                            <flux:table.column>Rendered</flux:table.column>
                            <flux:table.column>Status</flux:table.column>
                            <flux:table.column>Scanner</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($selectedAssignment->sessions->sortByDesc('time_in') as $session)
                                <flux:table.row wire:key="cs-session-{{ $session->id }}">
                                    <flux:table.cell class="whitespace-nowrap">{{ $session->time_in?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? '—' }}</flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">{{ $session->time_out?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? '—' }}</flux:table.cell>
                                    <flux:table.cell class="font-semibold tabular-nums">{{ number_format((float) $session->rendered_hours, 2) }} hrs</flux:table.cell>
                                    <flux:table.cell><flux:badge size="sm" :color="$session->status === 'completed' ? 'emerald' : ($session->status === 'open' ? 'amber' : 'zinc')">{{ str($session->status)->headline() }}</flux:badge></flux:table.cell>
                                    <flux:table.cell class="text-zinc-500 dark:text-zinc-400">{{ $session->timeOutScanner?->name ?? $session->timeInScanner?->name ?? '—' }}</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-6 text-center text-zinc-500 dark:text-zinc-400">No scanner sessions yet.</flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>
            @else
                <p class="text-sm text-zinc-500">This Community Service assignment is no longer available.</p>
            @endif
            <div class="mt-5 flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:button type="button" variant="filled" x-on:click="showDetailsModal = false" wire:click="closeDetails">Close</flux:button>
            </div>
        </div>
    </div>
</div>
