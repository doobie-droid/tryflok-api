<?php

namespace App\Interactors\Payments;

use App\Interactors\InteractorInterface;
use App\DTOs\Payments\Requests\LinkAnonymousPurchaseDTO;
use App\DTOs\DTOInterface;
use App\Models;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;

class LinkAnonymousPurchaseInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof LinkAnonymousPurchaseDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', LinkAnonymousPurchaseDTO::class, get_class($dto)));
        }
        
        $user = Auth::user();

        foreach ($dto->access_tokens as $access_token) {
            $anonymous_purchase = Models\AnonymousPurchase::where('access_token', $access_token)->whereNull('link_user_id')->first();

            if (! is_null($anonymous_purchase)) {
                Models\Userable::create([
                    'user_id' => $user->id,
                    'status' => 'available',
                    'userable_type' => $anonymous_purchase->anonymous_purchaseable_type,
                    'userable_id' => $anonymous_purchase->anonymous_purchaseable_id,
                ]);

                $anonymous_purchase->link_user_id = $user->id;
                $anonymous_purchase->save();
            }
        }    

        return null;
    }
}
