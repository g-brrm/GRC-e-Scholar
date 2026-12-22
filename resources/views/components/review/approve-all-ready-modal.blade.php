@props([
    'show' => false,
    'count' => 0,
    'entityLabel' => 'items',
    'actionLabel' => 'Approve',
    'confirmAction' => 'approveAllReady',
    'cancelAction' => 'cancelApproveAllReady',
    'description' => null,
])

<x-confirm-modal
    :show="$show"
    :title="$actionLabel.' '.$count.' '.$entityLabel.'?'"
    :confirm-label="$actionLabel.' '.$count"
    cancel-label="Cancel"
    :confirm-action="$confirmAction"
    :cancel-action="$cancelAction"
    variant="primary"
>
    {{ $description ?? 'This is a manual fallback. Each selected record will be rechecked before it is finalized; records that are no longer eligible will remain pending.' }}
</x-confirm-modal>
