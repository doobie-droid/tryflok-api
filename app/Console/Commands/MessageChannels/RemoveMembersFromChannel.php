<?php

namespace App\Console\Commands\MessageChannels;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\MessageChannelMemberSubscription;
use App\Jobs\MessageChannels\RemoveMembersFromChannel as RemoveMembersFromChannelJob;

class RemoveMembersFromChannel extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:remove-members-from-channel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'remove members from channel';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try{
            MessageChannelMemberSubscription::
                where('is_active', 1)
                ->whereNull('deleted_at')
                ->where('end', '<=', today())
                ->chunk(1000, function ($messageChannelMemberSubscription) {      
                    RemoveMembersFromChannelJob::dispatch($messageChannelMembers);
            });
        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
