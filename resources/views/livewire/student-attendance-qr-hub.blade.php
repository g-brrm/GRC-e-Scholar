<div class="admin-page min-w-0 space-y-4">
    <x-admin-module-header
        section="Scholarship Portal"
        title="Attendance & QR"
        icon="qr-code"
        description="Use your QR code for attendance scans and review your attendance history."
        management-title="QR Pass & Attendance Logs"
        management-description="Present your QR code at any authorized terminal or check your recorded logs."
    />

    <div class="space-y-4">
        <div id="attendance-qr">
            <livewire:student-qr-code key="attendance-section-qr" />
        </div>
        <div id="attendance-logs">
            <livewire:student-attendance key="attendance-section-logs" />
        </div>
    </div>
</div>
