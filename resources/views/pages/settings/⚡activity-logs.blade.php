<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('My activity logs')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $moduleFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedModuleFilter(): void
    {
        $this->resetPage();
    }

    public function formatLabel(?string $value): string
    {
        if (! filled($value)) {
            return 'General';
        }

        return Str::of($value)
            ->replace(['.', '_', '-'], ' ')
            ->squish()
            ->title()
            ->toString();
    }

    #[Computed]
    public function moduleOptions(): array
    {
        return AuditLog::query()
            ->where('user_id', Auth::id())
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->all();
    }

    #[Computed]
    public function logs()
    {
        $search = trim($this->search);

        return AuditLog::query()
            ->where('user_id', Auth::id())
            ->when($this->moduleFilter !== '', fn ($query) => $query->where('module', $this->moduleFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('action', 'like', '%'.$search.'%')
                        ->orWhere('module', 'like', '%'.$search.'%');
                });
            })
            ->latest('created_at')
            ->paginate(10);
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('My activity logs') }}</flux:heading>

    <x-pages::settings.layout
        :heading="__('My Activity')"
        :subheading="__('A record of your recent actions on this account.')"
        :wide="true"
    >
        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search activity…') }}"
                    icon="magnifying-glass"
                    clearable
                />

                <flux:select wire:model.live="moduleFilter">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($this->moduleOptions as $module)
                        <option value="{{ $module }}">{{ $this->formatLabel($module) }}</option>
                    @endforeach
                </flux:select>
            </div>

            <section class="admin-card admin-table-panel overflow-hidden">
                <div class="overflow-x-auto" data-responsive-table="scroll">
                    @if ($this->logs->isEmpty())
                        <div class="p-6 text-center">
                            <flux:icon.clock class="mx-auto size-7 text-zinc-400 dark:text-zinc-500" />
                            <p class="mt-2 text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('No activity recorded yet.') }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Your logins, submissions, and account updates will appear here.') }}</p>
                        </div>
                    @else
                        <flux:table class="w-full text-sm">
                            <flux:table.columns>
                                <flux:table.column class="whitespace-nowrap">{{ __('Activity') }}</flux:table.column>
                                <flux:table.column class="hidden whitespace-nowrap md:table-cell">{{ __('Category') }}</flux:table.column>
                                <flux:table.column class="whitespace-nowrap text-right md:text-left">{{ __('Date') }}</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($this->logs as $log)
                                    <flux:table.row wire:key="my-activity-log-{{ $log->id }}">
                                        <flux:table.cell class="font-medium text-zinc-900 dark:text-zinc-100">
                                            <div>{{ $this->formatLabel($log->action) }}</div>
                                            <div class="text-[11px] font-normal text-zinc-500 dark:text-zinc-400 md:hidden">{{ $this->formatLabel($log->module) }}</div>
                                        </flux:table.cell>
                                        <flux:table.cell class="hidden whitespace-nowrap md:table-cell">
                                            <flux:badge class="grc-tag" color="zinc" size="sm">{{ $this->formatLabel($log->module) }}</flux:badge>
                                        </flux:table.cell>
                                        <flux:table.cell class="whitespace-nowrap text-right text-xs text-zinc-500 dark:text-zinc-400 md:text-left">
                                            {{ $log->created_at?->setTimezone('Asia/Manila')->format('M d, Y g:i A') ?? '—' }}
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    @endif
                </div>

                @if ($this->logs->hasPages())
                    <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        {{ $this->logs->links() }}
                    </div>
                @endif
            </section>
        </div>
    </x-pages::settings.layout>
</section>
