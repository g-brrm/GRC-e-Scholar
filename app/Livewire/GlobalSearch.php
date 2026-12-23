<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public bool $open = false;

    public bool $embedded = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;

        if (! $this->open) {
            $this->query = '';
        }
    }

    public function close(): void
    {
        $this->open = false;
        $this->query = '';
    }

    public function render(): View
    {
        return view('livewire.global-search', [
            'results' => $this->searchResults(),
        ]);
    }

    /**
     * @return list<array{title: string, subtitle: string, url: string, icon: string}>
     */
    private function searchResults(): array
    {
        $query = mb_strtolower(trim($this->query));

        if (mb_strlen($query) < 2) {
            return [];
        }

        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $results = [];
        $navigation = app(NavigationService::class)->menuFor($user);

        foreach ($navigation as $group) {
            $heading = (string) __($group['heading']);

            foreach ($this->leafNavigationItems($group['items']) as $item) {
                $title = (string) __($item['title'] ?? $item['label']);
                $label = (string) __($item['label']);
                $searchTerms = implode(' ', $item['search_terms'] ?? []);
                $searchable = mb_strtolower($label.' '.$title.' '.$searchTerms);

                if (! str_contains($searchable, $query)) {
                    continue;
                }

                $results[] = [
                    'title' => $title,
                    'subtitle' => $heading,
                    'url' => route($item['route']),
                    'icon' => $item['icon'],
                ];

                if (count($results) === 8) {
                    return $results;
                }
            }
        }

        return $results;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function leafNavigationItems(array $items): array
    {
        return collect($items)
            ->flatMap(function (array $item): array {
                $children = $this->leafNavigationItems($item['children'] ?? []);

                return [
                    ...(! empty($item['route'] ?? null) ? [$item] : []),
                    ...$children,
                ];
            })
            ->values()
            ->all();
    }
}
