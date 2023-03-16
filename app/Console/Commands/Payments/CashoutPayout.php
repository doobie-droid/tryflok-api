<?php

namespace App\Console\Commands\Payments;

use App\Jobs\Payment\CashoutPayout as CashoutPayoutJob;
use App\Models\Payout;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CashoutPayout extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flok:cashout-payouts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cashout payouts that have not been claimed';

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
        Log::info("CashoutPayouts command started");
        DB::beginTransaction();
        try {
            Payout::where('claimed', 0)
                ->where(function ($query) {
                    $query->whereNull('last_payment_request')
                        ->orWhere('last_payment_request', '<=', now()->subHours(3));
                })
                ->where(function ($query) {
                    $query->whereNull('payout_date')
                        ->orWhere('payout_date', '<=', now());
                })
                ->where('cancelled_by_admin', 0)
                ->where('cashout_attempts', '<=', 5)
                ->chunk(100000, function ($payouts) {
                    foreach ($payouts as $payout) {
                        Log::info("Payout under consideration");
                        $payout->last_payment_request = now();
                        $payout->save();
                        CashoutPayoutJob::dispatch($payout);
                    }
                });
            DB::commit();
            Log::info("CashoutPayouts command ended");
        } catch (\Exception $exception) {
            Log::error('Payments could not be effected: ',$exception);
            DB::rollBack();
            throw $exception;
        }
        return Command::SUCCESS;
        ;
    }
}
