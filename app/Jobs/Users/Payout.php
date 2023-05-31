<?php

namespace App\Jobs\Users;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Traits\SendNoKycVerificationMail;

class Payout implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;
    use SendNoKycVerificationMail;

    public $user;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->user = $data['user'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $total_benefactor = 0;
        $total_referral = 0;
        Log::info("generate payout job initiated");
        if ($this->user->kyc_verified == 0)  {
            Log::error('' . $this->user->id . ' has not verified kyc account and so payout was not generated failed');
            $this->SendNoKycVerificationMail($this->user);
            return;
        }

        $this->user->revenues()->where('added_to_payout', 0)->chunk(100000, function ($revenues) use (&$total_benefactor, &$total_referral) {
            foreach ($revenues as $revenue) {
                $total_benefactor = bcadd($total_benefactor, $revenue->benefactor_share, 6);
                $total_referral = bcadd($total_referral, $revenue->referral_bonus, 6);
                $revenue->added_to_payout = 1;
                $revenue->save();
            }
        });

        $total_payout = bcadd($total_benefactor, $total_referral, 2);

        if ($total_payout > 0) {
            $this->user->payouts()->create([
                'amount' => $total_payout,
                'generated_from' => 'content'
            ]);
        }
        Log::info("generate payout job completed successfully");
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}
