<?php

namespace App\Console\Commands;

use App\Services\DepartmentChannelService;
use Illuminate\Console\Command;

class ProvisionDepartmentChannels extends Command
{
    protected $signature = 'chat:provision-channels';
    protected $description = 'Create department and clinic chat channels and sync members';

    public function handle(): int
    {
        $this->info('Provisioning department and clinic channels...');

        $created = DepartmentChannelService::provisionAll();

        if (empty($created)) {
            $this->info('All channels already exist. Members synced.');
        } else {
            foreach ($created as $name) {
                $this->line("  ✅ Created: {$name}");
            }
        }

        $this->info('Done!');
        return 0;
    }
}
