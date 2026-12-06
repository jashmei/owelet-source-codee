<?php

namespace App\Console\Commands;

use App\Services\Push\PushNotifier;
use Illuminate\Console\Command;

/** Phone alert for overdue utang, once per owner per day. Same thing the timer link does. */
class SendOverduePush extends Command
{
    protected $signature = 'push:overdue';
    protected $description = 'Send each owner a phone alert about overdue utang (once a day).';

    public function handle(PushNotifier $notifier): int
    {
        $tally = $notifier->overdueForAll();
        foreach ($tally as $state => $n) {
            $this->line("$state: $n");
        }

        return self::SUCCESS;
    }
}
