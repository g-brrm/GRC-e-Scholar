<?php

use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public function mount(): void
    {
        $user = Auth::user();

        if (! $user->hasRole('student') || $user->current_team_id !== null) {
            return;
        }

        $team = $user->teams()
            ->orderByDesc('team_members.id')
            ->first();

        if ($team !== null) {
            $user->switchTeam($team);
        }
    }

    public function currentTeam(): ?Team
    {
        $team = Auth::user()->currentTeam;

        if (! $this->canViewSuperAdminData() && $team?->slug === Team::SUPER_ADMIN_TEAM_SLUG) {
            return null;
        }

        return $team;
    }

    /**
     * @return Collection<int, Team>
     */
    public function teams(): Collection
    {
        $teams = Auth::user()->teams()->orderBy('name');

        if (! $this->canViewSuperAdminData()) {
            $teams->where('teams.slug', '!=', Team::SUPER_ADMIN_TEAM_SLUG);
        }

        return $teams->get();
    }

    public function switchTeam(string $slug): void
    {
        abort_if(Auth::user()->hasRole('student'), 403);

        $team = Team::query()->where('slug', $slug)->firstOrFail();

        abort_unless($this->canViewSuperAdminData() || $team->slug !== Team::SUPER_ADMIN_TEAM_SLUG, 403);

        abort_unless(Auth::user()->switchTeam($team), 403);

        $this->redirect(request()->header('Referer') ?: route('dashboard'), navigate: true);
    }

    private function canViewSuperAdminData(): bool
    {
        return Auth::user()?->hasRole('superadmin') ?? false;
    }
}; ?>

<div>
    @if (Auth::user()->hasRole('student'))
        <div
            class="team-switcher-neutral flex h-10 w-full items-center justify-between rounded-xl border border-transparent px-3 text-sm font-medium shadow-none in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
            x-data
            x-bind:class="$flux.dark
                ? 'bg-zinc-800/90 text-zinc-100 dark:border-white/10'
                : 'bg-white text-zinc-900'"
            role="status"
            aria-label="{{ __('Assigned team') }}"
            data-test="student-assigned-team"
        >
            <flux:icon name="users" class="hidden size-4 in-data-flux-sidebar-collapsed-desktop:block" />
            <span class="team-switcher-label truncate text-sm leading-none in-data-flux-sidebar-collapsed-desktop:hidden">
                {{ $this->currentTeam()?->name ?? __('No team assigned') }}
            </span>
        </div>
    @else
        <flux:dropdown x-data position="bottom" align="start">
            <flux:button
                variant="ghost"
                class="team-switcher-neutral group flex min-h-11 w-full items-center justify-between rounded-xl px-3 text-sm font-medium shadow-none transition lg:h-10 lg:min-h-10 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
                x-bind:class="$flux.dark
                    ? 'bg-zinc-800/90 text-zinc-100 hover:bg-zinc-700/80'
                    : 'bg-white text-zinc-900 hover:bg-zinc-50'"
                data-test="team-switcher-trigger"
            >
                <flux:icon name="users" class="hidden size-4 in-data-flux-sidebar-collapsed-desktop:block" />
                <span class="team-switcher-label truncate text-sm leading-none in-data-flux-sidebar-collapsed-desktop:hidden">
                    {{ $this->currentTeam()?->name ?? __('Select team') }}
                </span>
                <flux:icon
                    name="chevrons-up-down"
                    variant="micro"
                    class="team-switcher-chevron ms-2 size-4 shrink-0 in-data-flux-sidebar-collapsed-desktop:hidden"
                />
            </flux:button>

            <flux:menu class="min-w-56 border-0 shadow-lg">
                <flux:menu.heading>{{ __('Teams') }}</flux:menu.heading>

                @forelse ($this->teams() as $team)
                    <flux:menu.item
                        wire:click="switchTeam('{{ $team->slug }}')"
                        class="cursor-pointer"
                        data-test="team-switcher-item"
                    >
                        <div class="flex w-full items-center justify-between">
                            <span>{{ $team->name }}</span>
                            @if ($this->currentTeam()?->is($team))
                                <flux:icon name="check" class="size-4" />
                            @endif
                        </div>
                    </flux:menu.item>
                @empty
                    <flux:menu.item disabled>{{ __('No teams assigned') }}</flux:menu.item>
                @endforelse

                @if (Auth::user()->can('teams.manage'))
                    <flux:menu.separator />
                    <flux:menu.item :href="route('teams')" icon="plus" wire:navigate>
                        {{ __('New team') }}
                    </flux:menu.item>
                @endif
            </flux:menu>
        </flux:dropdown>
    @endif
</div>
