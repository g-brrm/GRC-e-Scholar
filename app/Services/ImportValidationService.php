<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportValidationService
{
    /**
     * @var array<int, string>
     */
    public const REQUIRED_HEADERS = ['first_name', 'last_name', 'user_code'];

    /**
     * @var array<string, int>|null Department name-to-ID cache (lowered name => id)
     */
    private ?array $departmentCache = null;

    /**
     * Validate an uploaded spreadsheet file and return structured row-level errors.
     *
     * @return array{valid: bool, errors: array<int, array{row: int, column: string, message: string}>}
     */
    public function validateSpreadsheet(UploadedFile $file): array
    {
        $result = [
            'valid' => true,
            'errors' => [],
        ];

        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getSheet(0);
        $rows = $worksheet->toArray(null, true, true, false);

        if ($rows === []) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return [
                'valid' => false,
                'errors' => [
                    ['row' => 0, 'column' => 'file', 'message' => 'The uploaded file is empty.'],
                ],
            ];
        }

        $rawHeaders = array_shift($rows);

        if ($rawHeaders === null || collect($rawHeaders)->every(fn (mixed $value): bool => trim((string) $value) === '')) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return [
                'valid' => false,
                'errors' => [
                    ['row' => 0, 'column' => 'file', 'message' => 'The uploaded file is missing a header row.'],
                ],
            ];
        }

        $headers = collect($rawHeaders)
            ->map(fn (mixed $header): string => $this->normalizeHeader((string) $header))
            ->values()
            ->all();

        foreach (self::REQUIRED_HEADERS as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                return [
                    'valid' => false,
                    'errors' => [
                        ['row' => 0, 'column' => $requiredHeader, 'message' => 'Missing required header: '.$requiredHeader],
                    ],
                ];
            }
        }

        /** @var array<int, array{line: int, values: array<int, string>}> $preparedRows */
        $preparedRows = [];

        foreach (array_values($rows) as $index => $row) {
            $lineNumber = $index + 2;
            $values = collect($row)
                ->map(fn (mixed $value): string => trim((string) $value))
                ->values()
                ->all();

            if (collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $preparedRows[] = [
                'line' => $lineNumber,
                'values' => $values,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($preparedRows === []) {
            return [
                'valid' => false,
                'errors' => [
                    ['row' => 0, 'column' => 'file', 'message' => 'The uploaded file has no data rows after the header.'],
                ],
            ];
        }

        $seenUserCodes = [];
        $rowErrors = [];

        foreach ($preparedRows as $row) {
            $lineNumber = $row['line'];
            $data = $this->rowToAssociativeData($headers, $row['values']);
            $normalized = $this->normalizeRowData($data);

            $validator = Validator::make(
                $normalized,
                [
                    'first_name' => ['required', 'string', 'max:255'],
                    'middle_name' => ['nullable', 'string', 'max:255'],
                    'last_name' => ['required', 'string', 'max:255'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'user_code' => ['required', 'string', 'max:255'],
                    'department' => ['nullable', 'string', 'max:255'],
                    'status' => ['required', Rule::in(['active', 'inactive'])],
                    'password' => ['nullable', 'string', 'min:8'],
                ],
                [
                    'first_name.required' => 'The first_name column is required.',
                    'last_name.required' => 'The last_name column is required.',
                    'user_code.required' => 'The user_code column is required.',
                    'email.email' => 'The email column must contain a valid email address.',
                    'status.in' => 'The status column must be active or inactive.',
                    'password.min' => 'The password column must be at least 8 characters.',
                ]
            );

            foreach ($validator->errors()->messages() as $column => $messages) {
                foreach ($messages as $message) {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => $column,
                        'message' => $message,
                    ];
                }
            }

            $userCodeKey = Str::lower(trim((string) ($data['user_code'] ?? '')));

            if ($userCodeKey !== '' && in_array($userCodeKey, $seenUserCodes, true)) {
                $rowErrors[] = [
                    'row' => $lineNumber,
                    'column' => 'user_code',
                    'message' => 'Duplicate user_code detected in the uploaded file.',
                ];
            }

            $seenUserCodes[] = $userCodeKey;

            if (($normalized['department'] ?? null) !== null && $this->cachedDepartmentLookup($normalized['department']) === null) {
                $rowErrors[] = [
                    'row' => $lineNumber,
                    'column' => 'department',
                    'message' => 'Department not found. Match the department name exactly.',
                ];
            }
        }

        if ($rowErrors !== []) {
            $result['valid'] = false;
            $result['errors'] = $rowErrors;
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, string|null>
     */
    private function normalizeRowData(array $data): array
    {
        $nullableFields = ['middle_name', 'email', 'department', 'password', 'year_level', 'scholarship_type'];

        $normalized = [];

        foreach ($data as $key => $value) {
            $trimmed = trim((string) $value);

            $normalized[$key] = in_array($key, $nullableFields, true) && $trimmed === ''
                ? null
                : $trimmed;
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $values
     * @return array<string, string>
     */
    private function rowToAssociativeData(array $headers, array $values): array
    {
        $row = [];

        foreach ($headers as $index => $header) {
            $row[$header] = $values[$index] ?? '';
        }

        return $row;
    }

    /**
     * Look up a department ID using an in-memory cache (single DB query).
     * Eliminates N+1 queries when validating many rows.
     */
    private function cachedDepartmentLookup(string $departmentName): ?int
    {
        if ($this->departmentCache === null) {
            $this->departmentCache = Department::query()
                ->selectRaw('LOWER(name) as lowered_name, id')
                ->pluck('id', 'lowered_name')
                ->all();
        }

        return $this->departmentCache[Str::lower($departmentName)] ?? null;
    }

    /**
     * Validate pre-parsed rows (headers + rows already extracted).
     *
     * This avoids re-parsing the file a second time. Use this when the caller
     * has already called parseSpreadsheet() separately.
     *
     * Automatically detects student format (headers containing 'student_number' or 'name')
     * vs. general format (headers containing 'first_name', 'last_name', 'user_code').
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array{line: int, values: array<int, string>}>  $rows
     * @return array{valid: bool, errors: array<int, array{row: int, column: string, message: string}>}
     */
    public function validateRows(array $headers, array $rows): array
    {
        $result = [
            'valid' => true,
            'errors' => [],
        ];

        $isStudentFormat = in_array('name', $headers, true) || in_array('student_number', $headers, true);

        $seenUserCodes = [];
        $rowErrors = [];

        foreach ($rows as $row) {
            $lineNumber = $row['line'];
            $data = $this->rowToAssociativeData($headers, $row['values']);

            if ($isStudentFormat) {
                // Student format: validate raw columns before Name parsing
                $nameRaw = trim((string) ($data['name'] ?? ''));
                $studentNumber = trim((string) ($data['student_number'] ?? ''));

                if ($nameRaw === '') {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'name',
                        'message' => 'The Name column is required.',
                    ];
                }

                if ($studentNumber === '') {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'student_number',
                        'message' => 'The STUDENT NUMBER column is required.',
                    ];
                }

                // Validate year_level if provided
                $yearLevel = trim((string) ($data['year_level'] ?? ''));
                if ($yearLevel !== '' && ! in_array(Str::upper($yearLevel), ['1ST', '2ND', '3RD', '4TH', '5TH', 'EXIT'], true)) {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'year_level',
                        'message' => 'Year Level must be 1ST, 2ND, 3RD, 4TH, 5TH, or EXIT.',
                    ];
                }

                // Validate course_program maps to a department
                $courseProgram = trim((string) ($data['course_program'] ?? ''));
                if ($courseProgram !== '' && $this->cachedDepartmentLookup($courseProgram) === null) {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'course_program',
                        'message' => 'Course/Program not found. Ensure the department exists with this exact name.',
                    ];
                }

                $userCodeKey = Str::lower($studentNumber);
            } else {
                // General format validation
                $normalized = $this->normalizeRowData($data);

                $validator = Validator::make(
                    $normalized,
                    [
                        'first_name' => ['required', 'string', 'max:255'],
                        'middle_name' => ['nullable', 'string', 'max:255'],
                        'last_name' => ['required', 'string', 'max:255'],
                        'email' => ['nullable', 'email', 'max:255'],
                        'user_code' => ['required', 'string', 'max:255'],
                        'department' => ['nullable', 'string', 'max:255'],
                        'status' => ['required', Rule::in(['active', 'inactive'])],
                        'password' => ['nullable', 'string', 'min:8'],
                    ],
                    [
                        'first_name.required' => 'The first_name column is required.',
                        'last_name.required' => 'The last_name column is required.',
                        'user_code.required' => 'The user_code column is required.',
                        'email.email' => 'The email column must contain a valid email address.',
                        'status.in' => 'The status column must be active or inactive.',
                        'password.min' => 'The password column must be at least 8 characters.',
                    ]
                );

                foreach ($validator->errors()->messages() as $column => $messages) {
                    foreach ($messages as $message) {
                        $rowErrors[] = [
                            'row' => $lineNumber,
                            'column' => $column,
                            'message' => $message,
                        ];
                    }
                }

                $userCodeKey = Str::lower(trim((string) ($data['user_code'] ?? '')));

                if (($normalized['department'] ?? null) !== null && $this->cachedDepartmentLookup($normalized['department']) === null) {
                    $rowErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'department',
                        'message' => 'Department not found. Match the department name exactly.',
                    ];
                }
            }

            // Duplicate user_code / student_number within file
            if ($userCodeKey !== '' && in_array($userCodeKey, $seenUserCodes, true)) {
                $duplicateColumn = $isStudentFormat ? 'student_number' : 'user_code';
                $duplicateMessage = $isStudentFormat
                    ? 'Duplicate student number detected in the uploaded file.'
                    : 'Duplicate user_code detected in the uploaded file.';

                $rowErrors[] = [
                    'row' => $lineNumber,
                    'column' => $duplicateColumn,
                    'message' => $duplicateMessage,
                ];
            }

            $seenUserCodes[] = $userCodeKey;
        }

        if ($rowErrors !== []) {
            $result['valid'] = false;
            $result['errors'] = $rowErrors;
        }

        return $result;
    }

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->trim()
            ->lower()
            ->replace(' ', '_')
            ->replace('-', '_')
            ->toString();
    }
}
