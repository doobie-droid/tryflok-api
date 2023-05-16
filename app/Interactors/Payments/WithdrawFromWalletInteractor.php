<?php

namespace App\Interactors\Payments;

use App\Interactors\InteractorInterface;
use App\DTOs\Payments\Queries\WithdrawFromWalletQueryDTO;
use App\DTOs\DTOInterface;
use App\Models;
use InvalidArgumentException;
use App\Constants\Constants;

class WithdrawFromWalletInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof WithdrawFromWalletQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', WithdrawFromWalletQueryDTO::class, get_class($dto)));
        }
        $newWalletBalance = bcsub($dto->user->wallet->balance, $dto->total_amount_in_flk, 2);
        $transaction = Models\WalletTransaction::create([
            'wallet_id' => $dto->user->wallet->id,
            'amount' => $dto->total_amount_in_flk,
            'balance' => $newWalletBalance,
            'transaction_type' => 'deduct',
            'details' => 'Withdrawal from wallet',
        ]);
        $dto->user->wallet->balance = $newWalletBalance;
        $dto->user->wallet->save();
        // create a payout for the user
        $amount_to_withdraw_in_dollars = bcdiv($dto->total_amount_in_flk, 100, 6);
        $dto->user->payouts()->create([
            'amount' => bcmul($amount_to_withdraw_in_dollars, 1 - Constants::WALLET_WITHDRAWAL_CHARGE, 6),
            'generated_from' => 'wallet'
        ]);

        return null;
    }
}
