<?php

namespace App\Console\Commands;

use App\Jobs\CheckMembershipStatus;
use Illuminate\Bus\Batch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class CheckMemberships extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'membership:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'check and deactive expired memberships';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Bus::batch([new CheckMembershipStatus])
        ->then(function (Batch $batch) {
                Log::info('Membership checks completed');
            })
            ->catch(function (Batch $batch, \Throwable $e) {
                Log::error('Membership check failed: ' . $e->getMessage());
            })
        ->dispatch();
    }
}
