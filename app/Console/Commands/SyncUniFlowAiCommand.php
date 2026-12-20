<?php

namespace App\Console\Commands;

use App\Services\UniFlowAiClient;
use App\Services\UniFlowAiSync;
use Illuminate\Console\Command;

class SyncUniFlowAiCommand extends Command
{
    protected $signature = 'uniflow:ai-sync';

    protected $description = 'Sync courses, students, enrollments, and lecture files to UniFlow AI';

    public function handle(UniFlowAiClient $client, UniFlowAiSync $sync): int
    {
        if (! $client->enabled()) {
            $this->error('UniFlow AI sync is disabled.');

            return self::FAILURE;
        }

        if (! $client->health()) {
            $this->error('UniFlow AI is not reachable at '.config('services.uniflow_ai.url'));

            return self::FAILURE;
        }

        $sync->syncAll();
        $this->info('UniFlow AI sync finished.');

        return self::SUCCESS;
    }
}
