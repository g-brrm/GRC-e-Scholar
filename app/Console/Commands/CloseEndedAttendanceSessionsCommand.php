<?php

namespace App\Console\Commands;

use App\Models\ScholarshipAttendanceSession;
use Illuminate\Console\Command;

class CloseEndedAttendanceSessionsCommand extends Command
{
    protected $signature = 'scholarship:close-ended-sessions';

    protected $description = 'Automatically close open scholarship attendance sessions whose closing time has passed.';

    public function handle(): int
    {
        $closed = ScholarshipAttendanceSession::query()
            ->where('status', 'open')
            ->whereNotNull('closes_at')
            ->where('closes_at', '<=', now())
            ->update([
                'status' => 'closed',
                'updated_at' => now(),
            ]);

        $this->info("Closed {$closed} ended attendance session(s).");

        return self::SUCCESS;
    }
}
