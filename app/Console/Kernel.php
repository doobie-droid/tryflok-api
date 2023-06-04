<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\Subscriptions\EndSubscriptions::class,
        Commands\Payments\CheckPayoutTransferStatus::class,
        Commands\Payments\GeneratePayout::class,
        Commands\Payments\CashoutPayout::class,
        Commands\Trending\ComputeCollectionTrending::class,
        Commands\Trending\ComputeContentTrending::class,
        Commands\Contents\ComputeChallengeWinner::class,
        Commands\Assets\MigratePrivateAssets::class,
        Commands\Assets\MigratePublicAssets::class,
        Commands\Users\CreatorsWeeklyValidation::class,
        Commands\Users\MailAnonymousUsersForLiveEvents::class,
        Commands\Users\LinkAnonymousPurchasesToUsers::class,
        Commands\Contents\MigrateNewPodcastAudio::class,
        Commands\Users\TipUsersRecurrently::class,
        Commands\Users\TipUsersRecurrentlyWithWallet::class,
        // Commands\MessageChannels\AddMembersToChannel::class,
        Commands\MessageChannels\RemoveMembersFromChannel::class,
        Commands\MessageChannels\AutoRenewSubscription::class,
        Commands\MessageChannels\ClearTelegramUpdates::class,
        Commands\MessageChannels\SubscriptionReminder::class,
        // Commands\Users\CreatorsMonthlyValidation::class,
        // Commands\Users\CreatorsYearlyValidation::class,
        // Commands\Users\CreatorsQuarterlyValidation::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('flok:end-subscriptions')->hourly();
        $schedule->command('flok:generate-payouts')->weeklyOn(1, '8:00');
       // $schedule->command('flok:cashout-payouts')->everyTwoMinutes();
        $schedule->command('flok:generate-user-wallet')->everyTwoMinutes();
        $schedule->command('flok:compute-content-trending')->daily();
        $schedule->command('flok:compute-collection-trending')->daily();
        $schedule->command('flok:compute-challenge-winner')->everyFiveMinutes();
        $schedule->command('backup:clean')->daily()->at('00:00');
        $schedule->command('backup:run')->hourly();
        $schedule->command('flok:send-creator-weekly-validation-emails')->weeklyOn(6, '00:00');
        $schedule->command('flok:mail-anonymous-users-for-live-events')->hourly();
        $schedule->command('flok:link-anonymous-purchases-to-users')->twiceDaily(0, 12);
        $schedule->command('flok:migrate-new-podcast-audio')->hourly();
        $schedule->command('flok:tip-users-recurrently')->hourly();
        $schedule->command('flok:tip-users-recurrently-with-wallet')->hourly();
        $schedule->command('flok:remove-members-from-channel')->daily();
        $schedule->command('flok:auto-renew-message-channel-subscription')->twiceDaily(0, 12);
        $schedule->command('flok:clear-telegram-updates')->weekly(7, '00:00');
        $schedule->command('flok:remind-user-subscription-status')->daily();
        // $schedule->command('flok:add-members-to-channel')->everyTwoMinutes();
        // $schedule->command('flok:send-monthly-validation-emails')->lastDayOfMonth('15:00');
        // $schedule->command('flok:send-yearly-validation-emails')->yearlyOn(12, 31, '15:00');
        // $schedule->command('flok:send-quarterly-validation-emails')->cron('0 0 30 3,6,9,12 *');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
