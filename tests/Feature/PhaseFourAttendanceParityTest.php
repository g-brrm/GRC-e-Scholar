<?php

it('adds phase four attendance logs selection export and terminal camera switch parity', function () {
    $attendanceLogsClass = file_get_contents(app_path('Livewire/AttendanceLogs.php'));
    $attendanceLogsView = file_get_contents(resource_path('views/livewire/attendance-logs.blade.php'));
    $attendancePrintController = file_get_contents(app_path('Http/Controllers/AttendanceLogPrintController.php'));
    $attendanceTerminalView = file_get_contents(resource_path('views/livewire/attendance-terminal.blade.php'));

    expect($attendanceLogsClass)
        ->toContain('public array $selectedLogIds = [];')
        ->toContain('public function exportSelectedCsv(): StreamedResponse')
        ->toContain("'selectedPrintExportUrl' => route('attendance-logs.print', \$this->selectedExportFilters())")
        ->toContain('private function selectedLogsQuery(): Builder')
        ->toContain('private function currentLogIds(): array');

    expect($attendanceLogsView)
        ->toContain('wire:model.live="selectedLogIds"')
        ->toContain('wire:model.live="selectPage"')
        ->toContain('Export selected CSV')
        ->toContain('Print selected / PDF');

    expect($attendancePrintController)
        ->toContain("\$selectedIds = collect(explode(',', (string) \$request->query('selected', '')))")
        ->toContain('if ($selectedIds !== []) {')
        ->toContain('$query->whereKey($selectedIds);');

    expect($attendanceTerminalView)
        ->toContain('cameras: [],')
        ->toContain('selectedCameraId: null,')
        ->toContain('formatCameraName(camera, index)')
        ->toContain('async switchCamera()')
        ->toContain('x-on:change="switchCamera()"')
        ->toContain('x-model="selectedCameraId"');
});
