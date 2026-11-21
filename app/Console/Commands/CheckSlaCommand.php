<?php

namespace App\Console\Commands;

use App\Services\SlaNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSlaCommand extends Command
{
    protected $signature = 'rfc:check-sla';
    protected $description = 'Check RFC SLA and send alerts for approaching deadlines';

    public function handle()
    {
        $this->info('Checking RFC SLA...');

        $result = SlaNotificationService::checkAndNotify(force: true);

        $this->info(sprintf(
            'SLA check complete. Critical: %d, Overdue: %d, Sent: %d',
            $result['critical'],
            $result['overdue'],
            $result['sent']
        ));

        Log::channel('stack')->info('SLA check completed', $result);

        return Command::SUCCESS;
    }
}
