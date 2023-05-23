<?php

namespace App\Interactors\Reviews;

use App\Interactors\InteractorInterface;
use App\DTOs\Reviews\Requests\CreateReviewDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class CreateReviewInteractor implements InteractorInterface {
    public static function execute(DTOInterface $dto): mixed
    {
        if (! ($dto instanceof CreateReviewDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateReviewDTO::class, get_class($dto)));
        }

        //check if a review has been submitted before
        $review = Models\Review::where('user_id', Auth::user()->id)->where('reviewable_type', $dto->type)->where('reviewable_id', $dto->itemModel->id)->first();

        if (! is_null($review)) {
            //not null, update

            $data = ([
                'rating' => $dto->rating,
                'comment' => $dto->comment,
            ]);
           
            $review->fill($data);
            $review->save();

        } else {
            //it is null, create
            $rating = 0;
            if (! is_null($dto->rating)) {
                $rating = $dto->rating;
            }
            $review = $dto->itemModel->reviews()->create([
                'user_id' => Auth::user()->id,
                'comment' => $dto->comment,
                'rating' => $rating,
            ]);
        }

        return $review;
    }
}