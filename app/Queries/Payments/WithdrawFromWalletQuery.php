<?php

namespace App\Queries\Payments;

use App\Queries\QueryInterface;
use App\DTOs\DTOInterface;
use App\DTOs\Payments\Requests\WithdrawFromWalletDTO;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class WithdrawFromWalletQuery {
    public static function execute($dto): Models\User | null
    {
        if (! ($dto instanceof WithdrawFromWalletDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', WithdrawFromWalletDTO::class, get_class($dto)));
        }
        $user_id = $dto->user_id;
        $user = Models\User::
        whereHas('digiversesCreated', function (Builder $query) use ($user_id) {
            $query->where('is_available', 1)
            ->where('approved_by_admin', 1)
            ->whereNull('archived_at')
            ->whereNull('deleted_at')
            ->where('type', 'digiverse')
            ->where('user_id', $user_id)
            ->whereHas('contents', function (Builder $query) use ($user_id){
                $query->where('is_available', 1)
                ->where('approved_by_admin', 1)
                ->whereNull('archived_at')
                ->whereNull('deleted_at')
                ->where('user_id', $user_id)
            ->orWhereHas('collections', function (Builder $query) use ($user_id) {
                $query->where('is_available', 1)
                ->where('approved_by_admin', 1)
                ->whereNull('archived_at')
                ->whereNull('deleted_at')
                ->where('user_id', $user_id)
                    ->whereHas('contents', function (Builder $query) use ($user_id){
                        $query->where('is_available', 1)
                        ->where('approved_by_admin', 1)
                        ->whereNull('archived_at')
                        ->whereNull('deleted_at')
                        ->where('user_id', $user_id);
                    });  
            });   
        });                
        })
        ->first();

        return $user;
    }
}