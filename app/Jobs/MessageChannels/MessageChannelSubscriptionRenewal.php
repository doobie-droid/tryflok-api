<?php

namespace App\Jobs\MessageChannels;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models;
use Illuminate\Support\Facades\Log;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Models\Configuration;
use App\Constants\Constants;

class MessageChannelSubscriptionRenewal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $data; 

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Log::info("message channel auto renewal job began");
        $datas = $this->data;
            foreach($datas as $channelMemberSubscription) 
            {
                $payment_verified = false; 
                $amount_in_dollars = 0;
                $fee = 0;
                $price = Models\Price::where('priceable_id', $channelMemberSubscription->message_channel_id)->first();
                if (is_null($price)) {
                    //in case model was deleted
                    Log::error('Could not complete the transaction because price has been deleted');
                    continue;
                }
                switch ($channelMemberSubscription->provider) {                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     
                    case 'flutterwave':
                        $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();
                        $amount = bcmul($channelMemberSubscription->amount, $naira_to_dollar->value, 2);
                        $amount = bcmul($amount, 1.03, 2);
                        $tx_ref = date('Ymdhis');
                        $flutterwave = new Flutterwave;
                        $req = $flutterwave->recurrentTipCharge($channelMemberSubscription->card_token, $channelMemberSubscription->email, $tx_ref, $amount);
                        if (($req->status === 'success' && $req->data->status === 'successful')) {
                            $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                            $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                            $provider_id = $req->data->id;
                            $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                            $payment_verified = true; 
                        }
                        break;
                    case 'stripe':
                        $amount_in_cents = bcmul($channelMemberSubscription->amount, 1.03, 2);
                        $stripe = new StripePayment;
                        // Charge the Customer instead of the card:
                        $charge = $stripe->createCharge($amount_in_cents, 'usd', $channelMemberSubscription->customer_id);
                        if ($charge->status === 'succeeded')
                            {
                                $fee = bcdiv(bcadd(bcmul(0.029, $charge->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                                $amount_in_dollars = bcdiv($charge->amount, 100, 2);
                                $provider_id = $charge->id;
                                $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                                $payment_verified = true;
                            }  
                        break;
                    case 'wallet':
                        $payer_user = Models\User::where('id', $channelMemberSubscription->flok_user_id)->first();
                        $actual_price = $channelMemberSubscription->amount;
                        $amount_in_dollars = bcadd($amount_in_dollars, $actual_price, 2);
                        $amount_in_dollars = (float) $amount_in_dollars;//convert from creator dollars to flk
                        $amount_in_flk = (float) bcmul($amount_in_dollars, 100, 2);
                        $wallet_balance = (float) $payer_user->wallet->balance;
            
                        if ($amount_in_flk > $wallet_balance) {
                            Log::info('Not enough flok cowries for message channel subscription auto renewal');
                            continue 2;
                        }
            
                        $newWalletBalance = bcsub($payer_user->wallet->balance, $amount_in_flk, 2);
                        $transaction = Models\WalletTransaction::create([
                            'wallet_id' => $payer_user->wallet->id,
                            'amount' => $amount_in_flk,
                            'balance' => $newWalletBalance,
                            'transaction_type' => 'deduct',
                            'details' => 'Deduct from wallet to pay for message channel subscription',
                        ]);
                        $payer_user->wallet->balance = $newWalletBalance;
                        $payer_user->wallet->save();
                        $payment_verified = true;    
                        $provider_id = '';                   
                        break;
                    default:
                        Log::info('Invalid provider');
                        continue 2;
                }
                
                if ($payment_verified == false) {
                    Log::info('Payment was not verified');
                    continue;
                }

                $amount = $channelMemberSubscription->amount;
                if ($fee > 0) {
                    $fee = bcmul(bcdiv($amount, $amount_in_dollars, 6), $fee, 6);
                } 
                $message_channel = Models\MessageChannel::where('id', $channelMemberSubscription->message_channel_id)->first();
                $payment = Models\Payment::create([
                    'payee_id' => $message_channel->user_id,
                    'amount' => $amount_in_dollars,
                    'payment_processor_fee' => $fee,
                    'provider' => $channelMemberSubscription->provider,
                    'provider_id' => $provider_id,
                    'payer_email' => $channelMemberSubscription->email,
                    'paymentable_id' => $message_channel->id,
                    'paymentable_type' => 'message_channel'
                ]);

                $platform_charge = Constants::NORMAL_CREATOR_CHARGE;
                   if ($message_channel->owner->user_charge_type === 'non-profit') {
                       $platform_charge = Constants::NON_PROFIT_CREATOR_CHARGE;
                   }
                   $platform_share = bcmul($amount, $platform_charge, 6);
                   $creator_share = bcmul($amount, 1 - $platform_charge, 6);
                   foreach ($message_channel->benefactors as $benefactor) {
                       $benefactorUser = Models\Revenue::create([
                           'user_id' => $message_channel->user_id,
                           'revenueable_type' => 'message_channel',
                           'revenueable_id' => $message_channel->id,
                           'amount' => $amount,
                           'payment_processor_fee' => 0,
                           'platform_share' => $platform_share,
                           'benefactor_share' => bcdiv(bcmul($creator_share, $benefactor->share, 6), 100, 6),
                           'referral_bonus' => 0,
                           'revenue_from' => 'message channel subscription',
                    ]);
                   }
                //Update subscription record
                $start = now();
                $cloneOfStart = clone $start;
                $end = $cloneOfStart->add($price->interval_amount, 'month');
                $channelMemberSubscription->start = $start;
                $channelMemberSubscription->end = $end;
                $channelMemberSubscription->save();
                Log::info("message channel job completed successfully");
            }
    }

    public function failed(\Throwable $exception)
    {
        Log::error($exception);
    }
}                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               
