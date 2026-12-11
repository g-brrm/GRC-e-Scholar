<?php

namespace App\Services;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class TeamRosterImportService
{
    /**
     * Import team/student assignments without creating or changing student accounts.
     *
     * @return array{teams_created: int, connected: int, skipped: int, failed: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, User $actor): array
    {
        [$headers, $rows] = $this->parseSpreadsheet($file);
        $columns = array_flip($headers);
        $studentsByCode = User::query()
            ->visibleTo($actor)
            ->role('student')
            ->get(['id', 'user_code', 'name'])
            ->groupBy(fn (User $student): string => User::normalizeUserCode($student->user_code));

        $errors = [];
        $validRows = [];
        $seenRows = [];
        $duplicateRows = 0;

        foreach ($rows as $row) {
            $line = $row['line'];
            $values = $row['values'];
            $teamName = trim((string) ($values[$columns['team_name']] ?? ''));
            $studentNumber = trim((string) ($values[$columns['student_number']] ?? ''));
            $studentName = trim((string) ($values[$columns['student_name']] ?? ''));
            $rowHasError = false;
            $ambiguousStudentNumber = false;

            if ($teamName === '') {
                $errors[] = $this->formatError($line, 'team_name', 'The team name is required.');
                $rowHasError = true;
            }

            if ($studentNumber === '') {
                $errors[] = $this->formatError($line, 'student_number', 'The student number is required.');
                $rowHasError = true;
            }

            if ($studentName === '') {
                $errors[] = $this->formatError($line, 'student_name', 'The student name is required.');
                $rowHasError = true;
            }

            $teamSlug = Str::slug($teamName);

            if ($teamName !== '' && $teamSlug === '') {
                $errors[] = $this->formatError($line, 'team_name', 'The team name must include at least one letter or number.');
                $rowHasError = true;
            }

            if ($teamSlug === Team::SUPER_ADMIN_TEAM_SLUG && ! $actor->hasRole('superadmin')) {
                $errors[] = $this->formatError($line, 'team_name', 'Only superadmins can import the Super Admin Team.');
                $rowHasError = true;
            }

            $studentCandidates = $studentNumber === ''
                ? collect()
                : $studentsByCode->get(User::normalizeUserCode($studentNumber), collect());
            $student = null;

            if ($studentCandidates->count() === 1) {
                $student = $studentCandidates->first();
            } elseif ($studentCandidates->isNotEmpty()) {
                $exactCode = $this->normalizeExactStudentNumber($studentNumber);
                $exactMatches = $studentCandidates->filter(
                    fn (User $candidate): bool => $this->normalizeExactStudentNumber((string) $candidate->user_code) === $exactCode,
                );

                if ($exactMatches->count() === 1) {
                    $student = $exactMatches->first();
                } else {
                    $errors[] = $this->formatError($line, 'student_number', 'The student number matches multiple existing student accounts. Use the exact stored student number.');
                    $ambiguousStudentNumber = true;
                    $rowHasError = true;
                }
            }

            if ($student === null && $studentNumber !== '' && ! $ambiguousStudentNumber) {
                $errors[] = $this->formatError($line, 'student_number', 'No existing student account matches this student number.');
                $rowHasError = true;
            }

            if ($student !== null && $this->normalizeName($student->name) !== $this->normalizeName($studentName)) {
                $errors[] = $this->formatError($line, 'student_name', 'The student name does not match the existing student account.');
                $rowHasError = true;
            }

            if ($rowHasError) {
                continue;
            }

            $membershipKey = $teamSlug.'|'.User::normalizeUserCode($studentNumber);

            if (isset($seenRows[$membershipKey])) {
                $duplicateRows++;

                continue;
            }

            $seenRows[$membershipKey] = true;
            $validRows[] = [
                'team_name' => $teamName,
                'team_slug' => $teamSlug,
                'student_id' => $student->id,
            ];
        }

        $summary = DB::transaction(function () use ($actor, $validRows, $duplicateRows, $errors): array {
            $teams = [];
            $teamsCreated = 0;
            $connected = 0;
            $skipped = $duplicateRows;
            $studentIds = collect($validRows)->pluck('student_id')->unique()->values();

            foreach ($validRows as $row) {
                if (! isset($teams[$row['team_slug']])) {
                    $team = Team::query()
                        ->where('slug', $row['team_slug'])
                        ->orWhere('name', $row['team_name'])
                        ->first();

                    if ($team === null) {
                        $team = Team::query()->create(['name' => $row['team_name']]);
                        TeamMembership::query()->create([
                            'team_id' => $team->id,
                            'user_id' => $actor->id,
                            'role' => TeamRole::Owner->value,
                        ]);
                        $teamsCreated++;
                    }

                    $teams[$row['team_slug']] = $team;
                }
            }

            if ($teams !== [] && $studentIds->isNotEmpty()) {
                $existingMemberships = TeamMembership::query()
                    ->whereIn('team_id', collect($teams)->map(fn (Team $team): int => $team->id))
                    ->whereIn('user_id', $studentIds)
                    ->get(['team_id', 'user_id'])
                    ->mapWithKeys(fn (TeamMembership $membership): array => [
                        $membership->team_id.'|'.$membership->user_id => true,
                    ]);

                foreach ($validRows as $row) {
                    $team = $teams[$row['team_slug']];
                    $membershipKey = $team->id.'|'.$row['student_id'];

                    if ($existingMemberships->has($membershipKey)) {
                        $skipped++;

                        continue;
                    }

                    TeamMembership::query()->create([
                        'team_id' => $team->id,
                        'user_id' => $row['student_id'],
                        'role' => TeamRole::Member->value,
                    ]);
                    DB::table('users')
                        ->where('id', $row['student_id'])
                        ->update(['current_team_id' => $team->id]);

                    $existingMemberships->put($membershipKey, true);
                    $connected++;
                }
            }

            return [
                'teams_created' => $teamsCreated,
                'connected' => $connected,
                'skipped' => $skipped,
                'failed' => collect($errors)
                    ->map(fn (string $error): string => (string) Str::of($error)->before(', column'))
                    ->unique()
                    ->count(),
                'errors' => $errors,
            ];
        });

        return $summary;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array{line: int, values: array<int, string>}>}
     */
    private function parseSpreadsheet(UploadedFile $file): array
    {
        // shortcut: this is a synchronous 20 MB import; move to chunked jobs if roster files exceed request limits.
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getSheet(0)->toArray(null, true, true, false);

        if ($rows === []) {
            throw new \RuntimeException('The uploaded file is empty.');
        }

        $rawHeaders = array_shift($rows);

        if ($rawHeaders === null || collect($rawHeaders)->every(fn (mixed $value): bool => trim((string) $value) === '')) {
            throw new \RuntimeException('The uploaded file is missing a header row.');
        }

        $headers = collect($rawHeaders)
            ->map(fn (mixed $header): string => $this->normalizeHeader((string) $header))
            ->map(fn (string $header): string => match ($header) {
                'name' => 'student_name',
                'student_id' => 'student_number',
                default => $header,
            })
            ->values()
            ->all();

        $requiredHeaders = ['team_name', 'student_number', 'student_name'];

        foreach ($requiredHeaders as $requiredHeader) {
            if (count(array_keys($headers, $requiredHeader, true)) > 1) {
                throw new \RuntimeException('The uploaded file contains a duplicate required header: '.$requiredHeader);
            }
        }

        foreach ($requiredHeaders as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                throw new \RuntimeException('The uploaded file is missing required header: '.$requiredHeader);
            }
        }

        $preparedRows = [];

        foreach (array_values($rows) as $index => $row) {
            $values = collect($row)
                ->map(fn (mixed $value): string => trim((string) $value))
                ->values()
                ->all();

            if (collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $preparedRows[] = [
                'line' => $index + 2,
                'values' => $values,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($preparedRows === []) {
            throw new \RuntimeException('The uploaded file has no data rows after the header.');
        }

        return [$headers, $preparedRows];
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

    private function normalizeName(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    private function normalizeExactStudentNumber(string $studentNumber): string
    {
        return Str::lower(Str::squish($studentNumber));
    }

    private function formatError(int $line, string $column, string $message): string
    {
        return sprintf('Row %d, column %s: %s', $line, $column, $message);
    }
}
