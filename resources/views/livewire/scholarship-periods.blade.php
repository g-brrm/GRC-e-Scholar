<div
    x-data="{
        showCycleModal: $wire.entangle('showCycleModal'),
        showRuleModal: $wire.entangle('showRuleModal'),
    }"
    class="{{ $embedded ? 'space-y-4' : 'admin-page' }}"
>
    @unless ($embedded)
    <div class="flex items-center gap-2 text-sm text-zinc-400">
        <span>Scholarship</span>
        <flux:icon.chevron-right class="size-4" />
        <span class="text-zinc-900 dark:text-zinc-100">Periods & Rules</span>
    </div>
    @endunless

    <div class="flex flex-wrap items-center justify-between gap-4">
        @unless ($embedded)
        <div>
            <flux:heading>Scholarship Periods & Rules</flux:heading>
            <flux:subheading>Configure term-scoped requirements and application windows.</flux:subheading>
        </div>
        @endunless
        <div class="flex flex-wrap gap-2 {{ $embedded ? 'ml-auto' : '' }}">
            <flux:button type="button" size="sm" variant="outline" icon="adjustments-horizontal" wire:click="openRuleModal" x-on:click="showRuleModal = true">
                Publish rules
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" icon="plus" wire:click="openCycleModal" x-on:click="showCycleModal = true">
                Add application period
            </flux:button>
        </div>
    </div>

    @unless ($embedded)
        <flux:separator class="mb-6" />
    @endunless

    <section class="admin-card admin-table-panel">
        <div class="admin-card-head">
            <div>
                <flux:heading size="lg">Application periods</flux:heading>
                <flux:subheading>Updating is enforced as seven calendar dates. Renewal follows the office-set enrollment-linked dates.</flux:subheading>
            </div>
        </div>
        <div class="overflow-x-auto">
            <flux:table class="min-w-[900px]">
                <flux:table.columns>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Purpose</flux:table.column>
                    <flux:table.column>Opens</flux:table.column>
                    <flux:table.column>Closes</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Auto approval</flux:table.column>
                    <flux:table.column align="end">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($cycles as $cycle)
                        @php
                            $status = ! $cycle->is_active
                                ? 'Inactive'
                                : ($cycle->isOpen(now('Asia/Manila'))
                                    ? 'Open'
                                    : (now('Asia/Manila')->lt($cycle->opens_at) ? 'Upcoming' : 'Closed'));
                        @endphp
                        <flux:table.row wire:key="scholarship-cycle-{{ $cycle->id }}">
                            <flux:table.cell>{{ $cycle->academicTerm?->label ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="font-semibold">{{ str($cycle->purpose)->replace('_', ' ')->title() }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $cycle->opens_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $cycle->closes_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A') ?? '—' }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$status === 'Open' ? 'green' : ($status === 'Upcoming' ? 'blue' : 'zinc')">{{ $status }}</flux:badge></flux:table.cell>
                            <flux:table.cell>
                                @if ($cycle->isUpdating())
                                    <flux:badge size="sm" :color="$cycle->auto_approve_updating ? 'amber' : 'zinc'">{{ $cycle->auto_approve_updating ? 'Enabled' : 'Off' }}</flux:badge>
                                @elseif ($cycle->isRenewal())
                                    <flux:badge size="sm" :color="$cycle->auto_approve_renewal ? 'amber' : 'zinc'">{{ $cycle->auto_approve_renewal ? 'Enabled' : 'Off' }}</flux:badge>
                                @else
                                    <span class="text-zinc-500 dark:text-zinc-400">Manual only</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" variant="outline" icon="ellipsis-horizontal" class="neu-btn-outline">Actions</flux:button>
                                    <flux:menu>
                                        <flux:menu.item wire:click="toggleCycleStatus({{ $cycle->id }})" :icon="$cycle->is_active ? 'pause-circle' : 'check-circle'">
                                            {{ $cycle->is_active ? 'Deactivate' : 'Activate' }}
                                        </flux:menu.item>
                                        @if ($cycle->isUpdating() || $cycle->isRenewal())
                                            @php $autoEnabled = $cycle->isRenewal() ? $cycle->auto_approve_renewal : $cycle->auto_approve_updating; @endphp
                                            <flux:menu.item wire:click="toggleCycleAutoApproval({{ $cycle->id }})" icon="bolt">
                                                {{ $autoEnabled ? 'Disable auto approval' : 'Enable auto approval' }}
                                            </flux:menu.item>
                                        @endif
                                        <flux:menu.item wire:click="confirmDeleteCycle({{ $cycle->id }})" icon="trash" variant="danger">Delete</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-0">
                                <x-attendance-empty-state icon="calendar-days" title="No application periods configured." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
        <x-attendance-pagination :paginator="$cycles" />
    </section>

    <x-confirm-modal
        show-entangle="showDeleteCycleModal"
        title="Delete Application Period"
        confirm-label="Delete"
        confirm-action="proceedDeleteCycle"
        cancel-action="cancelDeleteCycle"
        variant="danger"
    >
        Are you sure you want to delete this application period?
    </x-confirm-modal>

    <section class="admin-card admin-table-panel">
        <div class="admin-card-head">
            <div>
                <flux:heading size="lg">Published scoped rules</flux:heading>
                <flux:subheading>Versions are immutable. Leave the policy reference blank to keep approval pending until office policy is confirmed.</flux:subheading>
            </div>
        </div>
        <div class="overflow-x-auto">
            <flux:table class="min-w-[860px]">
                <flux:table.columns>
                    <flux:table.column>Term</flux:table.column>
                    <flux:table.column>Purpose</flux:table.column>
                    <flux:table.column>Version</flux:table.column>
                    <flux:table.column>Requirements</flux:table.column>
                    <flux:table.column>Approval policy</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($rules as $rule)
                        <flux:table.row wire:key="scholarship-rule-{{ $rule->id }}">
                            <flux:table.cell>{{ $rule->academicTerm?->label ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="font-semibold">{{ str($rule->purpose)->replace('_', ' ')->title() }}</flux:table.cell>
                            <flux:table.cell>v{{ $rule->version }}</flux:table.cell>
                            <flux:table.cell>{{ $rule->gratis_required_hours }}h · {{ $rule->fellowship_required_count }} Fellowship · {{ $rule->caregroup_required_count }} Caregroup · GWA ≤ {{ number_format($rule->maximum_gwa, 2) }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="filled(data_get($rule->configuration, 'approval_policy')) ? 'green' : 'amber'">
                                    {{ filled(data_get($rule->configuration, 'approval_policy')) ? 'Confirmed reference' : 'Pending review' }}
                                </flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-0">
                                <x-attendance-empty-state icon="adjustments-horizontal" title="No term-scoped rules published." />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </section>

    <div x-show="showRuleModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Publish scholarship rules">
        <div class="grc-modal-shell w-full max-w-3xl" x-on:click.stop>
            <flux:heading size="lg">Publish scoped scholarship rules</flux:heading>
            <flux:subheading class="mt-1">This creates an immutable version for one term and application purpose.</flux:subheading>
            <form wire:submit="saveRule" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="ruleAcademicTermId" label="Academic term" required>
                        <option value="">Select a term</option>
                        @foreach ($academicTerms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="rulePurpose" label="Application purpose" required>
                        @foreach ($purposeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <flux:input type="number" min="0" max="1000" wire:model="gratisRequiredHours" label="Gratis hours" required />
                        <flux:error name="gratisRequiredHours" />
                    </div>
                    <div>
                        <flux:input type="number" min="0" max="100" wire:model="fellowshipRequiredCount" label="Fellowship" required />
                        <flux:error name="fellowshipRequiredCount" />
                    </div>
                    <div>
                        <flux:input type="number" min="0" max="100" wire:model="caregroupRequiredCount" label="Caregroup" required />
                        <flux:error name="caregroupRequiredCount" />
                    </div>
                    <div>
                        <flux:input type="number" min="0" max="24" wire:model="devotionRequiredMonths" label="Devotion months" required />
                        <flux:error name="devotionRequiredMonths" />
                    </div>
                    <div>
                        <flux:input type="number" min="1" max="5" step="0.01" wire:model="maximumGwa" label="Maximum GWA" required />
                        <flux:error name="maximumGwa" />
                    </div>
                </div>
                <div>
                    <flux:input wire:model="approvalPolicyReference" label="Approval policy reference (optional)" maxlength="255" placeholder="Leave blank while office policy is pending" />
                    <flux:error name="approvalPolicyReference" />
                </div>
                @if (blank($approvalPolicyReference))
                    <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                        No policy reference is set. Applications using this rule version cannot be approved, including by automatic approval.
                    </div>
                @endif
                @error('ruleAcademicTermId') <flux:error name="ruleAcademicTermId" /> @enderror
                @error('rulePurpose') <flux:error name="rulePurpose" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeRuleModal" x-on:click="showRuleModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveRule">Publish rules</flux:button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showCycleModal" x-cloak class="grc-modal-backdrop z-[60]" role="dialog" aria-modal="true" aria-label="Create scholarship application period">
        <div class="grc-modal-shell w-full max-w-2xl" x-on:click.stop>
            <flux:heading size="lg">Create application period</flux:heading>
            <flux:subheading class="mt-1">A matching scoped rule version must exist before students can submit.</flux:subheading>
            <form wire:submit="saveCycle" class="mt-6 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="cycleAcademicTermId" label="Academic term" required>
                        <option value="">Select a term</option>
                        @foreach ($academicTerms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="cyclePurpose" label="Application purpose" required>
                        @foreach ($purposeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input type="datetime-local" wire:model="cycleOpensAt" label="Opens at (Manila)" required />
                        <flux:error name="cycleOpensAt" />
                    </div>
                    <div>
                        <flux:input type="datetime-local" wire:model="cycleClosesAt" label="Closes at (Manila)" required />
                        <flux:error name="cycleClosesAt" />
                    </div>
                </div>
                <flux:checkbox wire:model="cycleIsActive" label="Open this period for submissions" />
                @if (str_starts_with($cyclePurpose, 'updating_'))
                    <div class="space-y-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        <flux:checkbox wire:model="cycleAutoApproveUpdating" label="Automatically approve fully compliant Updating submissions" />
                        <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">This cycle setting is off by default. Submissions with incomplete requirements or a missing policy reference stay in manual review.</p>
                    </div>
                @endif
                @error('cycleAcademicTermId') <flux:error name="cycleAcademicTermId" /> @enderror
                @error('cyclePurpose') <flux:error name="cyclePurpose" /> @enderror
                <div class="flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeCycleModal" x-on:click="showCycleModal = false">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveCycle">Create period</flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
