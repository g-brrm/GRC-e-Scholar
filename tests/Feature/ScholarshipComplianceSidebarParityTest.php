<?php

it('adds scholarship compliance modules to the sidebar', function (): void {
    $sidebar = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));

    expect($sidebar)
        ->toContain('Scholarship Compliance')
        ->toContain("route('cell-group-leaders')")
        ->toContain("route('pastors')")
        ->toContain('users.cell_group_leaders.manage')
        ->toContain('users.pastors.manage');
});
