<?php

namespace App\Livewire\Concerns;

trait HasBulkSelection
{
    public bool $selectPage = false;

    /** @var array<int, int|string> */
    public array $selectedItemIds = [];

    public string $bulkSelectionMode = 'manual';

    public ?int $bulkSelectionCursor = null;

    public int $bulkSelectionTotal = 0;

    public bool $bulkApprovalInProgress = false;

    /** @var array<int, int> */
    public array $bulkPendingIds = [];

    /** @var array{requested?: int, processed?: int, pending?: int, approved?: array<int, array<string, mixed>>, skipped?: array<int, array<string, mixed>>} */
    public array $bulkResult = [];

    public bool $showApproveAllReadyModal = false;

    public int $approveAllReadyCount = 0;

    protected function bulkChunkSize(): int
    {
        return 25;
    }

    public function bulkSelectedCount(): int
    {
        return $this->bulkSelectionMode === 'filtered'
            ? $this->bulkSelectionTotal
            : count($this->selectedItemIds);
    }

    public function clearBulkSelection(): void
    {
        $this->selectPage = false;
        $this->selectedItemIds = [];
        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = 0;
        $this->bulkApprovalInProgress = false;
        $this->bulkPendingIds = [];
        $this->showApproveAllReadyModal = false;
        $this->approveAllReadyCount = 0;
    }

    protected function resetBulkSelectionAfterFilterChange(): void
    {
        $this->clearBulkSelection();
        $this->bulkResult = [];
    }

    /**
     * @param  array<int, int|string>  $pageIds
     */
    protected function applySelectPageForIds(bool $selected, array $pageIds): void
    {
        $this->bulkSelectionMode = 'manual';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = 0;

        if (! $selected || $pageIds === []) {
            $this->selectPage = false;
            $this->selectedItemIds = [];

            return;
        }

        $this->selectedItemIds = collect($pageIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        $this->selectPage = true;
    }

    /**
     * @param  array<int, int|string>  $pageIds
     */
    protected function syncSelectPageForIds(array $pageIds): void
    {
        if ($this->bulkSelectionMode === 'filtered') {
            $this->bulkSelectionMode = 'manual';
            $this->bulkSelectionCursor = null;
            $this->bulkSelectionTotal = 0;
        }

        $normalizedPage = collect($pageIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $normalizedSelected = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $this->selectPage = $normalizedPage !== []
            && array_diff($normalizedPage, $normalizedSelected) === [];
    }

    protected function activateSelectAllFiltered(int $total): void
    {
        $this->selectedItemIds = [];
        $this->bulkPendingIds = [];
        $this->bulkResult = [];
        $this->bulkSelectionMode = 'filtered';
        $this->bulkSelectionCursor = null;
        $this->bulkSelectionTotal = max(0, $total);
        $this->selectPage = false;
    }

    protected function openApproveAllReadyModal(int $readyCount): void
    {
        $this->approveAllReadyCount = max(0, $readyCount);
        $this->showApproveAllReadyModal = $this->approveAllReadyCount > 0;
    }

    public function cancelApproveAllReady(): void
    {
        $this->showApproveAllReadyModal = false;
        $this->approveAllReadyCount = 0;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array{batch: array<int, int>, remaining: array<int, int>}
     */
    protected function takeNextBulkChunk(array $ids): array
    {
        $normalized = collect($ids)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $chunkSize = $this->bulkChunkSize();

        return [
            'batch' => array_slice($normalized, 0, $chunkSize),
            'remaining' => array_slice($normalized, $chunkSize),
        ];
    }
}
