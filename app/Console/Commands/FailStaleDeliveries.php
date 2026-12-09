<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Logs\EmailLog;
use App\Domain\Notifications\Logs\SmsLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notifications:fail-stale {--minutes=20 : Age after which a queued row counts as lost}')]
#[Description('Mark sms_logs and email_logs rows stuck in queued as failed (error code stale)')]
class FailStaleDeliveries extends Command
{
    public function handle(): int
    {
        $before = now()->subMinutes((int) $this->option('minutes'));
        $count = SmsLog::failStale($before) + EmailLog::failStale($before);

        $this->info("Marked {$count} stale delivery rows as failed.");

        return self::SUCCESS;
    }
}
