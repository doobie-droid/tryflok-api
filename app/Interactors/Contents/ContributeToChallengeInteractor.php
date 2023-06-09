<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\ContributeToChallengeDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class ContributeToChallengeInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof ContributeToChallengeDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', ContributeToChallengeDTO::class, get_class($dto)));
        }

        $user = Auth::user();

        $new_wallet_balance = bcsub($user->wallet->balance, $dto->amount, 2);
        WalletTransaction::create([
            'wallet_id' => $user->wallet->id,
            'amount' => $dto->amount,
            'balance' => $new_wallet_balance,
            'transaction_type' => 'deduct',
            'details' => "Withdrawal from wallet to contribute to {$dto->content->title} challenge",
        ]);
        $user->wallet->balance = $new_wallet_balance;
        $user->wallet->save();

        if (!is_null($previous_contribution)) {
            $previous_contribution->amount = $total_contribution_amount;
            $previous_contribution->save();
        } else {
            $dto->content->challengeContributions()->create([
                'user_id' => $user->id,
                'amount' => $dto->amount,
            ]);
        }

        return dto->content;
    }
}
