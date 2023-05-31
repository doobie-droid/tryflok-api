<?php

namespace App\Interactors\Payments;

use App\Interactors\InteractorInterface;
use App\DTOs\Payments\Queries\PayViaWalletQueryDTO;
use App\DTOs\DTOInterface;
use App\Models;
use InvalidArgumentException;
use App\Jobs\Payment\Purchase as PurchaseJob;

class PayViaWalletInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof PayViaWalletQueryDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', PayViaWalletQueryDTO::class, get_class($dto)));
        }
        $newWalletBalance = bcsub($dto->user->wallet->balance, $dto->total_amount_in_flk, 2);
        $transaction = Models\WalletTransaction::create([
            'wallet_id' => $dto->user->wallet->id,
            'amount' => $dto->total_amount_in_flk,
            'balance' => $newWalletBalance,
            'transaction_type' => 'deduct',
            'details' => 'Deduct from wallet to pay for items',
        ]);
        $dto->user->wallet->balance = $newWalletBalance;
        $dto->user->wallet->save();
        PurchaseJob::dispatch([
            'total_amount' => $dto->total_amount_in_dollars,
            'total_fees' => 0,
            'user' => $dto->user->toArray(),
            'provider' => 'wallet',
            'provider_id' => $transaction->id,
            'items' => $dto->items,
        ]);

        return null;
    }
}
