<?php

namespace App\Console\Commands\MessageChannels;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\MessageChannelMemberSubscription;
use App\Jobs\MessageChannels\MessageChannelSubscriptionReminder;


class SubscriptionReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:remind-user-subscription-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'remind users of their subscription renewal status a period before renewal';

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
        try {
            Log::info("Subscription reminders are being sent out");
            $remaining_days = config('messageChannels.user.channel_removal');
            MessageChannelMemberSubscription::where('status', 'active')
                ->whereBetween('end', [now()->addDays($remaining_days - 1), now()->addDays($remaining_days)])
                ->chunk(1000, function ($messageChannelMemberSubscriptions) {
                    Log::info("dispatching job...");
                    MessageChannelSubscriptionReminder::dispatch($messageChannelMemberSubscriptions);
                });
        } catch (\Exception $exception) {
            throw $exception;
        }
    }
}
