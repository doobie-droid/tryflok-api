<?php

namespace App\Console\Commands\MessageChannels;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\MessageChannelMemberSubscription;
use App\Jobs\MessageChannels\MessageChannelSubscriptionRenewal as MessageChannelSubscriptionRenewalJob;


class AutoRenewSubscription extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:auto-renew-message-channel-subscription';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'auto renew message channel subscription';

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
            Log::info("begin message channel auto renewal");
            MessageChannelMemberSubscription::
                where('status', 'active')
                ->where('auto_renew', 1)
                ->where('end', '<=', today())
                ->chunk(1000, function ($messageChannelMemberSubscriptions) {   
                Log::info("dispatching job...");   
                MessageChannelSubscriptionRenewalJob::dispatch($messageChannelMemberSubscriptions);
            });
        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
