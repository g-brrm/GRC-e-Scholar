<?php

namespace App\Console\Commands;

use App\Services\ScholarshipAiTriageService;
use Illuminate\Console\Command;

class ScholarshipAiTriageCommand extends Command
{
    protected $signature = 'scholarship:ai-triage {--limit= : Maximum pending applications to assess} {--force : Re-run the same sanitized case snapshot}';

    protected $description = 'Use Groq to triage pending scholarship exceptions without changing application status.';

    public function handle(ScholarshipAiTriageService $triage): int
    {
        $limit = $this->option('limit');
        $limit = $limit === null || $limit === ''
            ? (int) config('services.groq.batch_limit', 50)
            : filter_var($limit, FILTER_VALIDATE_INT);

        if (! is_int($limit) || $limit < 1) {
            $this->error('The --limit option must be a positive integer.');

            return self::INVALID;
        }

        $result = $triage->run($limit, (bool) $this->option('force'));

        if ($result['status'] === 'disabled') {
            $this->info('Scholarship AI triage is disabled. No records were changed.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'AI triage scanned %d, saved %d recommendation(s), skipped %d ready, skipped %d unchanged, and failed %d. No application statuses were changed.',
            $result['scanned'],
            $result['reviewed'],
            $result['skipped_ready'],
            $result['skipped_existing'],
            $result['failed'],
        ));

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
