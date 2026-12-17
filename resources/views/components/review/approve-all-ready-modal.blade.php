@props([
    'show' => false,
    'count' => 0,
    'entityLabel' => 'items',
    'confirmAction' => 'approveAllReady',
    'cancelAction' => 'cancelApproveAllReady',
    'description' => null,
])

<x-confirm-modal
    :show="$show"
    :title="'Approve all '.$count.' ready '.$entityLabel.'?'"
    :confirm-label="'Approve '.$count.' Ready'"
    cancel-label="Cancel"
    :confirm-action="$confirmAction"
    :cancel-action="$cancelAction"
    variant="primary"
>
    {{ $description ?? 'Each ready record will be re-evaluated live against current compliance rules in batches of 25. Any record that is no longer eligible will be skipped and reported.' }}
</x-confirm-modal>
