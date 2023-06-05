<?php

namespace App\Jobs\Payment;

use App\Jobs\Users\NotifyNoPaymentAccount;
use App\Jobs\Users\NotifyPayoutSuccessful;
use App\Services\Payment\Payment as PaymentProvider;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Traits\SendNoKycVerificationMail;

class CashoutPayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SendNoKycVerificationMail;
    private $payout;
    private $payment_account;
    private $kyc_verified;


    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($payout)
    {
        $this->payout = $payout;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        DB::beginTransaction();
        try {
            $user = $this->payout->user;
            $total_cashout = $user->payouts()->where('claimed', 1)->sum('amount');

            $this->payout->increasePayoutCashoutAttempts();
            $this->kyc_verified = $this->payout->user->kyc_verified;
            $this->payment_account = $this->payout->user->paymentAccounts()->first();
            if (is_null($this->payment_account)) {
                Log::error('' . $this->payout->user->id . ' has no payment account and so payment failed');
                if ($this->payout->failedNotificationNotSent(12)) {
                    $this->sendNoPaymentAccountNotification();
                }
                DB::commit();
                return;
            }
            if ($this->kyc_verified == 0) {
                Log::error('' . $this->payout->user->id . ' has not verified kyc account and so payment failed');
                    if ($this->payout->kyc_email_sent == 0) {
                        $message = "An attempt was made to cashout your payouts but it failed because you have not verified your kyc. Cashout will continue as soon as you verify your kyc";
                        $subject = "Failed Cashout Payout";
                        $this->SendNoKycVerificationMail($this->payout->user, $message, $subject);
                        $this->payout->kyc_email_sent = 1;
                        $this->payout->save();
                    }
                DB::commit();
                return;
            }

            $this->payout->setHandler($this->payment_account->provider);
            $amount = $this->payout->amount;
            $paymentProvider = $this->createPaymentProviderInstance($this->payment_account->provider);
            $resp = $paymentProvider->transferFundsToRecipient($this->payment_account, $amount);
            switch ($this->payment_account->provider) {
                case 'flutterwave':
                    if ($resp->status === 'success') {
                        $this->payout->markAsCompleted($resp->data->id);
                        Log::info('Payout completed successfully via flutterwave');
                        $this->sendPayoutSuccessfulNotification();
                    } else {
                        Log::error(' transaction was not successful with flutterwave for ' . $this->payout->user->id );
                        Log::error(json_encode($resp));
                        $this->payout->resetCashoutAttempt();
                    }
                    break;
                case 'stripe':
                    if (isset($resp->destination) &&
                        $resp->destination === $this->payment_account->identifier
                    ) {
                        Log::info('Payout completed successfully via stripe');
                        $this->payout->markAsCompleted($resp->id);
                        $this->sendPayoutSuccessfulNotification();
                    } else {
                        Log::error(' transaction was not successful with stripe for ' . $this->payout->user->id );
                        Log::error(json_encode($resp));
                        $this->payout->resetCashoutAttempt();
                    }
                    break;
            }
            Log::info(' cashout transaction ended');
            DB::commit();
        } catch (\Exception $exception) {
            Log::error('Job Error located'.$exception);
            DB::rollBack();
            throw $exception;
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }

    private function sendNoPaymentAccountNotification()
    {
        NotifyNoPaymentAccount::dispatch([
            'payout' => $this->payout,
            'user' => $this->payout->user,
        ]);
        $this->payout->failed_notification_sent = now();
        $this->payout->save();
    }

    private function sendPayoutSuccessfulNotification()
    {
        NotifyPayoutSuccessful::dispatch($this->payout->user()->first(), $this->payout);
    }

    private function createPaymentProviderInstance(string $provider)
    {
        $providerInstance = null;

        switch ($provider) {
            case 'flutterwave':
                Log::info('Creating payment provider instance for  flutterwave');
                $providerInstance = new Flutterwave;
                break;
            case 'stripe':
                Log::info('Creating payment provider instance for stripe');
                $providerInstance = new Stripe;
                break;
            default:
                Log::error('We do not support said provider ' . $provider);
                throw new InvalidArgumentException(sprintf(
                    'The provider is not supported for payouts',
                    $provider
                ));
        }

        return $providerInstance;
    }
}
