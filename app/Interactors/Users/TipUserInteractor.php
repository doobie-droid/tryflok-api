<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Requests\TipUserDTO;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;
use App\Jobs\Users\NotifyTipping as NotifyTippingJob;
use App\Constants\Constants;
use Illuminate\Support\Facades\DB;
use App\Models;
use Illuminate\Support\Facades\Log;

class TipUserInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof TipUserDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', TipUserDTO::class, get_class($dto)));
        }
       $user = Auth::user();

        DB::beginTransaction();
        $userToTip = Models\User::where('id', $dto->id)->first();
        $amount_in_dollars = bcdiv($dto->amount_in_flk, 100, 6);
        $newWalletBalance = bcsub($user->wallet->balance, $dto->amount_in_flk, 2);
        $transaction = Models\WalletTransaction::create([
            'wallet_id' => $user->wallet->id,
            'amount' => $dto->amount_in_flk,
            'balance' => $newWalletBalance,
            'transaction_type' => 'deduct',
            'details' => "You gifted @{$userToTip->username} {$dto->amount_in_flk} Flok Cowries",
        ]);
        $transaction->payments()->create([
            'payer_id' => $user->id,
            'payee_id' => $userToTip->id,
            'amount' => $amount_in_dollars,
            'payment_processor_fee' => 0,
            'provider' => 'wallet',
            'provider_id' => $transaction->id,
        ]);
        $user->wallet->balance = $newWalletBalance;
        $user->wallet->save();

        $platform_charge = Constants::TIPPING_CHARGE;
        if ($userToTip->user_charge_type === 'non-profit') {
            $platform_charge = Constants::TIPPING_CHARGE;
        }
        $platform_share = bcmul($amount_in_dollars, $platform_charge, 6);
        $creator_share = bcmul($amount_in_dollars, 1 - $platform_charge, 6);

        $originating_currency = '';
        $originating_content_id = '';
        $originating_client_source = '';
        $revenue = $userToTip->revenues()->create([
            'revenueable_type' => 'user',
            'revenueable_id' => $userToTip->id,
            'amount' => $amount_in_dollars,
            'payment_processor_fee' => 0,
            'platform_share' => $platform_share,
            'benefactor_share' => $creator_share,
            'referral_bonus' => 0,
            'revenue_from' => 'tip',
            'added_to_payout' => 1,
        ]);

        if ( ! is_null($dto->originating_currency)) {
            $originating_currency = $dto->originating_currency;
            $revenue->originating_currency = $originating_currency;
        }

        if ( ! is_null($dto->originating_content_id)) {
            $originating_content_id = $dto->originating_content_id;
            $revenue->originating_content_id = $originating_content_id;
        }

        if ( ! is_null($dto->originating_client_source)) {
            $originating_client_source = $dto->originating_client_source;
            $revenue->originating_client_source = $originating_client_source;
        }

        $revenue->save();

        if (! is_null($revenue->originating_content_id)) {
            $content_tip_count = $userToTip->revenues()->where('originating_content_id', $revenue->originating_content_id)->where('revenue_from', 'tip')->count();
            
            try {
                $websocket_client = new \WebSocket\Client(config('services.websocket.url'));
                $websocket_client->text(json_encode([
                    'event' => 'app-update-number-of-tips-for-content',
                    'source_type' => 'app',
                    'content_id' => $revenue->originating_content_id,
                    'tips_count' => $content_tip_count
                ]));
                $websocket_client->close();
            } catch (\Exception $exception) {
                Log::error($exception);
            }
        }

        $creator_share_in_flk = $creator_share * 100;
        $newWalletBalance = bcadd($userToTip->wallet->balance, $creator_share_in_flk, 2);
        $transaction = Models\WalletTransaction::create([
            'wallet_id' => $userToTip->wallet->id,
            'amount' => $creator_share_in_flk,
            'balance' => $newWalletBalance,
            'transaction_type' => 'fund',
            'details' => "@{$user->username} gifted you {$creator_share_in_flk} Flok Cowries",
        ]);
        $userToTip->wallet->balance = $newWalletBalance;
        $userToTip->wallet->save();
        DB::commit();

        $userTip = Models\UserTip::where('tipper_user_id', $user->id)->where('tippee_user_id', $userToTip->id)->where('is_active', 1)->first();            
        if(! is_null($dto->tip_frequency) && $dto->tip_frequency != 'one-off' && is_null($userTip))
        {
            $userTip = Models\UserTip::create([
                'tipper_user_id' => $user->id,
                'tipper_email' => $user->email,
                'tippee_user_id' => $userToTip->id,
                'amount_in_flk' => $dto->amount_in_flk,
                'tip_frequency' => $dto->tip_frequency,
                'originating_currency' => $originating_currency,
                'originating_client_source' => $originating_client_source,
                'originating_content_id' => $originating_content_id,
                'last_tip' => now(),
                'provider' => 'wallet',
            ]);
        }
        NotifyTippingJob::dispatch([
            'tipper' => $user,
            'tippee' => $userToTip,
            'amount_in_flk' => $creator_share_in_flk,
            'wallet_transaction' => $transaction,
            'tipper_email' => '',
        ]);
        return null;
    }
}
