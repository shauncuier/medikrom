<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:purge-unverified-phones')]
#[Description('Delete phone accounts never verified within 24 hours that hold no workspace membership or platform role')]
class PurgeUnverifiedPhoneAccounts extends Command
{
    public function handle(): int
    {
        $count = 0;

        User::query()->staleUnverifiedPhone()->chunkById(100, function ($users) use (&$count) {
            foreach ($users as $user) {
                $user->delete();
                $count++;
            }
        });

        $this->info("Deleted {$count} unverified phone accounts.");

        return self::SUCCESS;
    }
}
