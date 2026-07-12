<?php

namespace App\Services;

use App\Jobs\ProcessImportChunk;
use App\Models\ImportChunk;
use App\Models\ImportSession;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ChunkedImportService
{
    private const BATCH_SIZE = 50;

    public function __construct(
        private readonly ImportTemplateService $importTemplateService,
    ) {}

    /**
     * Start a chunked import session.
     *
     * @return array{session_uuid: string, total_chunks: int, total_rows: int}
     */
    public function startChunkedImport(string $roleName, UploadedFile $file, int $userId): array
    {
        $fileHash = hash('sha256', file_get_contents($file->getRealPath()));

        // Check for duplicate in-progress import
        $recentSession = ImportSession::query()
            ->where('user_id', $userId)
            ->where('file_hash', $fileHash)
            ->whereIn('status', ['pending', 'processing'])
            ->where('created_at', '>', now()->subMinutes(10))
            ->first();

        if ($recentSession) {
            throw new \RuntimeException(
                'An import for this file is already in progress. Please wait for it to finish, or upload a modified file.',
            );
        }

        // Parse the file
        [$headers, $rows] = $this->parseSpreadsheet($file);
        $totalRows = count($rows);
        $totalChunks = (int) ceil($totalRows / self::BATCH_SIZE);

        // Create session
        $session = ImportSession::create([
            'session_uuid' => Str::uuid()->toString(),
            'user_id' => $userId,
            'role_name' => $roleName,
            'original_filename' => $file->getClientOriginalName(),
            'file_hash' => $fileHash,
            'total_rows' => $totalRows,
            'total_chunks' => $totalChunks,
            'status' => 'processing',
            'started_at' => now(),
        ]);

        // Create chunks and dispatch jobs
        $chunks = array_chunk($rows, self::BATCH_SIZE);

        foreach ($chunks as $index => $chunkRows) {
            $chunk = ImportChunk::create([
                'import_session_id' => $session->id,
                'chunk_index' => $index,
                'rows_json' => json_encode($chunkRows),
                'total_rows' => count($chunkRows),
                'status' => 'pending',
            ]);

            ProcessImportChunk::dispatch($session->session_uuid, $index);
        }

        return [
            'session_uuid' => $session->session_uuid,
            'total_chunks' => $totalChunks,
            'total_rows' => $totalRows,
        ];
    }

    /**
     * Parse a spreadsheet file.
     *
     * @return array{0: array<int, string>, 1: array<int, array{line: int, values: array<int, string>}>}
     */
    private function parseSpreadsheet(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getSheet(0);
        $rows = $worksheet->toArray(null, true, true, false);

        if ($rows === []) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            throw new \RuntimeException('The uploaded file is empty.');
        }

        $rawHeaders = array_shift($rows);

        if ($rawHeaders === null || collect($rawHeaders)->every(fn (mixed $value): bool => trim((string) $value) === '')) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            throw new \RuntimeException('The uploaded file is missing a header row.');
        }

        $headers = collect($rawHeaders)
            ->map(fn (mixed $header): string => $this->normalizeHeader((string) $header))
            ->values()
            ->all();

        // Validate required headers
        $roleName = 'student'; // This will be passed in, but we need to know format
        // Try to detect format from headers
        $isStudentFormat = in_array('student_number', $headers, true) || in_array('name', $headers, true);
        $requiredHeaders = $isStudentFormat
            ? $this->importTemplateService->requiredHeaders('student')
            : $this->importTemplateService->requiredHeaders();

        foreach ($requiredHeaders as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                throw new \RuntimeException('The uploaded file is missing required header: '.$requiredHeader);
            }
        }

        // Map column indices to header names
        $columnMap = array_flip($headers);

        /** @var array<int, array{line: int, values: array<int, string>}> $preparedRows */
        $preparedRows = [];

        foreach (array_values($rows) as $index => $row) {
            $lineNumber = $index + 2;
            $values = collect($row)
                ->map(fn (mixed $value): string => trim((string) $value))
                ->values()
                ->all();

            // Skip fully empty rows
            if (collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            // Build row data using column map
            $rowData = [];
            foreach ($columnMap as $headerName => $colIndex) {
                $rowData[$headerName] = $values[$colIndex] ?? '';
            }

            $preparedRows[] = [
                'line' => $lineNumber,
                'values' => $rowData,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($preparedRows === []) {
            throw new \RuntimeException('The uploaded file has no data rows after the header.');
        }

        return [$headers, $preparedRows];
    }

    /**
     * Normalize a header name.
     */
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
