<?php

namespace App\Services;

use App\Exports\ImportTemplateExport;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportTemplateService
{
    /**
     * @var array<int, string>
     */
    public const GENERAL_REQUIRED_HEADERS = ['first_name', 'last_name', 'user_code'];

    /**
     * @var array<int, string>
     */
    public const GENERAL_OPTIONAL_HEADERS = ['middle_name', 'email', 'department', 'church', 'status', 'password'];

    /**
     * @var array<int, string>
     */
    public const USER_MANAGEMENT_HEADERS = ['first_name', 'last_name', 'user_code', 'role', 'middle_name', 'email', 'department', 'church', 'status', 'password'];

    /**
     * @var array<int, string>
     */
    public const STUDENT_REQUIRED_HEADERS = ['student_number', 'name'];

    /**
     * @var array<int, string>
     */
    public const EMPLOYEE_REQUIRED_HEADERS = ['employee_id', 'first_name', 'last_name'];

    /**
     * @var array<int, string>
     */
    public const EMPLOYEE_OPTIONAL_HEADERS = ['middle_name', 'email', 'department', 'status', 'password'];

    /** @var array<int, string> */
    public const TEAM_REQUIRED_HEADERS = ['Team Name', 'Student Name', 'Student ID'];

    /**
     * @var array<int, string>
     */
    public const STUDENT_OPTIONAL_HEADERS = ['year_level', 'course_program', 'scholarship_type'];

    /**
     * @return array<int, string>
     */
    public function templateHeaders(?string $context = null): array
    {
        return match ($context) {
            'student' => [...self::STUDENT_REQUIRED_HEADERS, ...self::STUDENT_OPTIONAL_HEADERS],
            'employee' => [...self::EMPLOYEE_REQUIRED_HEADERS, ...self::EMPLOYEE_OPTIONAL_HEADERS],
            'team' => self::TEAM_REQUIRED_HEADERS,
            'users' => self::USER_MANAGEMENT_HEADERS,
            default => [...self::GENERAL_REQUIRED_HEADERS, ...self::GENERAL_OPTIONAL_HEADERS],
        };
    }

    /**
     * @return array<int, string>
     */
    public function requiredHeaders(?string $context = null): array
    {
        return match ($context) {
            'student' => self::STUDENT_REQUIRED_HEADERS,
            'employee' => self::EMPLOYEE_REQUIRED_HEADERS,
            'team' => self::TEAM_REQUIRED_HEADERS,
            default => self::GENERAL_REQUIRED_HEADERS,
        };
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function templateRows(?string $context = null): array
    {
        if ($context === 'student') {
            // Order matches student headers: student_number, name, year_level, course_program, scholarship_type
            return [
                ['2025-01-00001', 'DELA CRUZ, JUAN C.', '1ST', 'BS-IT', 'MLALAF'],
                ['2025-01-00002', 'SANTOS, MARIA', '2ND', 'BEED', 'MLALAF-EXTENSION'],
            ];
        }

        if ($context === 'employee') {
            // Format: GRCMMYY-XXX (e.g., GRC0726-001)
            // Order matches employee headers: employee_id, first_name, last_name, middle_name, email, department, status, password
            return [
                ['GRC0726-001', 'Juan', 'Dela Cruz', 'Dela', 'juan.delacruz@school.local', 'IT Department', 'active', ''],
                ['GRC0726-002', 'Maria', 'Santos', '', 'maria.santos@school.local', 'Registrar', 'inactive', ''],
            ];
        }

        if ($context === 'team') {
            return [];
        }

        if ($context === 'users') {
            return [
                ['Juan', 'Dela Cruz', 'GRC1226-001', 'cell_group_leader', 'Dela', 'juan.leader@grc.local', '', 'Grace Partner Church', 'active', ''],
                ['Maria', 'Santos', 'GRC1226-002', 'pastor', '', 'maria.pastor@grc.local', '', 'Hope Partner Church', 'active', ''],
                ['Pedro', 'Reyes', 'GRC1226-003', 'department_head', '', 'pedro.head@grc.local', 'IT Department', '', 'active', ''],
            ];
        }

        // General format (pastors, cell_group_leader, etc.)
        $prefix = $context !== null
            ? strtoupper(Str::substr($context, 0, 3))
            : 'USR';

        // Order matches general headers: first_name, last_name, user_code, middle_name, email, department, church, status, password
        return [
            ['Juan', 'Dela Cruz', $prefix.'-0001', 'Dela', 'sample.'.$prefix.'.1@school.local', 'IT Department', 'Grace Partner Church', 'active', ''],
            ['Maria', 'Santos', $prefix.'-0002', '', 'sample.'.$prefix.'.2@school.local', 'Registrar', 'Hope Partner Church', 'inactive', ''],
        ];
    }

    public function templateExport(?string $context = null): ImportTemplateExport
    {
        return new ImportTemplateExport(
            $this->templateHeaders($context),
            $this->requiredHeaders($context),
            $this->templateRows($context),
        );
    }

    public function downloadExcelTemplate(string $filename, ?string $context = null): BinaryFileResponse
    {
        $extension = str_ends_with(strtolower($filename), '.xlsx') ? '' : '.xlsx';

        return Excel::download(
            $this->templateExport($context),
            $filename.$extension,
        );
    }

    public function downloadCsvTemplate(string $filename, ?string $context = null): BinaryFileResponse
    {
        $extension = str_ends_with(strtolower($filename), '.csv') ? '' : '.csv';

        return Excel::download(
            $this->templateExport($context),
            $filename.$extension,
            \Maatwebsite\Excel\Excel::CSV
        );
    }
}
