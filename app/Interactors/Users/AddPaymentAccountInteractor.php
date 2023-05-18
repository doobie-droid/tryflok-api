<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Requests\AddPaymentAccountDTO;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;

class AddPaymentAccountInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof AddPaymentAccountDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', AddPaymentAccountDTO::class, get_class($dto)));
        }
        $user = Auth::user();
        $accountData = [
            'identifier' => $dto->identifier,
            'provider' => $dto->provider,
            'country_code' => $dto->country_code,
            'currency_code' => $dto->currency_code,
        ];

        if (! is_null($dto->bank_name)) {
            $accountData['bank_name'] = $dto->bank_name;
        }

        if (! is_null($dto->bank_code)) {
            $accountData['bank_code'] = $dto->bank_code;
        }

        if (! is_null($dto->branch_code)) {
            $accountData['branch_code'] = $dto->branch_code;
        }

        if (! is_null($dto->branch_name)) {
            $accountData['branch_name'] = $dto->branch_name;
        }

        $paymentAccount = $user->paymentAccounts()->create($accountData);
        return $paymentAccount;
    }
}
