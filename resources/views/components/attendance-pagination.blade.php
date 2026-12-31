@props([
    'paginator',
])

@php
    $currentPage = (int) $paginator->currentPage();
    $pageName = $paginator->getPageName();
    $from = $paginator->firstItem();
    $to = $paginator->lastItem();
    $total = method_exists($paginator, 'total') ? (int) $paginator->total() : null;
    $lastPage = method_exists($paginator, 'lastPage') ? (int) $paginator->lastPage() : null;
    $hasControls = $lastPage !== null ? $lastPage > 1 : $paginator->hasPages();
    $pages = [];

    if ($lastPage !== null) {
        $pages[] = 1;
        $windowStart = max(2, $currentPage - 2);
        $windowEnd = min($lastPage - 1, $currentPage + 2);

        if ($windowStart > 2) {
            $pages[] = 'ellipsis-left';
        }

        for ($page = $windowStart; $page <= $windowEnd; $page++) {
            $pages[] = $page;
        }

        if ($windowEnd < $lastPage - 1) {
            $pages[] = 'ellipsis-right';
        }

        if ($lastPage > 1) {
            $pages[] = $lastPage;
        }
    } else {
        $pages[] = $currentPage;
    }
@endphp

@if ($paginator->count() > 0)
    <div data-attendance-pagination {{ $attributes->class(['admin-table-footer flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between']) }}>
        <span data-page-info class="text-xs text-zinc-500 dark:text-zinc-400">
            Showing {{ $from }} to {{ $to }}{{ $total !== null ? ' of '.$total : '' }} results &middot; Page {{ $currentPage }}{{ $lastPage !== null ? ' of '.$lastPage : '' }}
        </span>

        @if ($hasControls)
            <nav class="flex max-w-full flex-wrap items-center gap-1 sm:flex-nowrap" aria-label="Attendance table pagination">
                <button
                    type="button"
                    wire:click="previousPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    wire:target="previousPage"
                    @disabled($currentPage === 1)
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-md border border-[var(--admin-border)] text-sm text-[var(--admin-text-muted)] disabled:cursor-not-allowed disabled:opacity-40"
                    aria-label="Previous page"
                >&lsaquo;</button>

                @foreach ($pages as $page)
                    @if (is_string($page))
                        <span class="inline-flex size-8 shrink-0 items-center justify-center text-sm text-zinc-500" aria-hidden="true">&hellip;</span>
                    @else
                        <button
                            type="button"
                            wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                            wire:loading.attr="disabled"
                            wire:target="gotoPage"
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-md border text-sm {{ $page === $currentPage ? 'border-red-500 bg-red-500 text-white' : 'border-[var(--admin-border)] text-[var(--admin-text-muted)] hover:bg-[var(--admin-surface)]' }}"
                            aria-label="Go to page {{ $page }}"
                            @if ($page === $currentPage) aria-current="page" @endif
                        >{{ $page }}</button>
                    @endif
                @endforeach

                <button
                    type="button"
                    wire:click="nextPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    wire:target="nextPage"
                    @disabled($lastPage !== null ? $currentPage === $lastPage : ! $paginator->hasMorePages())
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-md border border-[var(--admin-border)] text-sm text-[var(--admin-text-muted)] disabled:cursor-not-allowed disabled:opacity-40"
                    aria-label="Next page"
                >&rsaquo;</button>
            </nav>
        @endif
    </div>
@endif
