<div class="admin-page min-w-0">
    <x-admin-module-header
        section="Fellowship & Compliance"
        title="Community Service"
        icon="hand-raised"
        description="Track community service penalty balances and verified completion hours."
        management-title="Community Service Tracking"
        management-description="Module status and configuration overview."
    />

    <section class="admin-card admin-card-pad mt-4" role="status">
        <div class="flex items-start gap-3">
            <div class="admin-stat-icon bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <flux:icon name="exclamation-triangle" class="size-5" />
            </div>
            <div>
                <flux:heading size="lg">Tracking is unavailable</flux:heading>
                <flux:text class="mt-1">No community service penalty records or hour balances are configured in the current database schema.</flux:text>
            </div>
        </div>
    </section>
</div>
