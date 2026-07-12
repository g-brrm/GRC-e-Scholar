<?php

namespace App\Console\Commands;

use App\Jobs\ProcessImportChunk;
use App\Models\ImportChunk;
use Illuminate\Console\Command;

class RecoverStaleImportChunks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'import:recover-stale-chunks
                            {--minutes=10 : Chunks stuck processing for more than this many minutes will be recovered}';

    /**
     * The console command description.
     */
    protected $description = 'Recover chunks stuck in processing state (worker crashed mid-job)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $cutoff = now()->subMinutes($minutes);

        $staleChunks = ImportChunk::query()
            ->where('status', 'processing')
            ->where('processing_started_at', '<', $cutoff)
            ->with('importSession')
            ->get();

        if ($staleChunks->isEmpty()) {
            $this->info('No stale chunks found.');

            return Command::SUCCESS;
        }

        $this->info("Found {$staleChunks->count()} stale chunk(s).");

        foreach ($staleChunks as $chunk) {
            $this->line("  Recovering chunk #{$chunk->chunk_index} of session {$chunk->importSession->session_uuid}");

            $chunk->update([
                'status' => 'pending',
                'attempts' => $chunk->attempts + 1,
                'processing_started_at' => null,
            ]);

            // If max attempts exceeded, mark as failed
            if ($chunk->attempts >= 3) {
                $chunk->update([
                    'status' => 'failed',
                    'errors' => [['row' => 0, 'column' => '', 'message' => 'Max retry attempts exceeded']],
                    'completed_at' => now(),
                ]);

                $chunk->importSession->incrementCounters(0, 0, 0, $chunk->total_rows);
                $chunk->importSession->refresh();

                if ($chunk->importSession->processed_chunks >= $chunk->importSession->total_chunks) {
                    $chunk->importSession->finalize();
                }

                $this->warn('    Marked as permanently failed (max attempts exceeded).');

                continue;
            }

            ProcessImportChunk::dispatch($chunk->importSession->session_uuid, $chunk->chunk_index);
            $this->line('    Re-dispatched for retry.');
        }

        $this->info('Recovery complete.');

        return Command::SUCCESS;
    }
}
