<?php

namespace App\Console\Commands\MessageChannels;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\MessageChannelMember;
use App\Jobs\MessageChannels\AddMembersToChannel as AddMembersToChannelJob;

class AddMembersToChannel extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:add-members-to-channel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'add members to channel';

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
            MessageChannelMember::
                where('is_active', 1)
                ->where('is_added_to_channel', 0)
                ->chunk(1000, function ($messageChannelMembers) {      
                AddMembersToChannelJob::dispatch($messageChannelMembers);
            });
        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
