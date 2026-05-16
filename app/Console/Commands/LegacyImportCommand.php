<?php

namespace App\Console\Commands;

use App\Services\Legacy\LegacyDataImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LegacyImportCommand extends Command
{
    protected $signature = 'legacy:import
        {module=all : roles_permissions|departments|academic_terms|users|system_settings|attendance_logs|all}
        {--path= : Absolute path containing legacy JSON files}';

    protected $description = 'Import legacy attendance-grc module content into attendance-grcV2 using JSON exports.';

    public function handle(LegacyDataImporter $importer): int
    {
        $module = (string) $this->argument('module');
        $availableModules = $this->availableModules();
        $modulesToRun = $module === 'all' ? $availableModules : [$module];

        if ($module !== 'all' && ! in_array($module, $availableModules, true)) {
            $this->error("Unsupported module [{$module}].");

            return self::INVALID;
        }

        $basePath = $this->option('path')
            ? (string) $this->option('path')
            : (string) config('legacy_import.base_path');

        if (! File::isDirectory($basePath)) {
            $this->error("Legacy import directory not found: {$basePath}");

            return self::FAILURE;
        }

        $totalImported = 0;

        foreach ($modulesToRun as $targetModule) {
            $fileName = (string) config("legacy_import.files.{$targetModule}");
            $filePath = rtrim($basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$fileName;

            if (! File::exists($filePath)) {
                $this->warn("[{$targetModule}] skipped. Missing file: {$filePath}");

                continue;
            }

            $payload = File::get($filePath);
            $decoded = json_decode($payload, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error("[{$targetModule}] invalid JSON in {$filePath}: ".json_last_error_msg());

                return self::FAILURE;
            }

            if (! is_array($decoded)) {
                $this->warn("[{$targetModule}] skipped. JSON root must be an array/object.");

                continue;
            }

            $records = array_is_list($decoded) ? $decoded : [$decoded];
            $importedCount = $importer->import($targetModule, $records);

            $this->info("[{$targetModule}] imported {$importedCount} record(s).");
            $totalImported += $importedCount;
        }

        $this->newLine();
        $this->info("Legacy import completed. Total imported: {$totalImported}.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function availableModules(): array
    {
        return [
            'roles_permissions',
            'departments',
            'academic_terms',
            'users',
            'system_settings',
            'attendance_logs',
        ];
    }
}
