<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\VoteOnChallengeDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class VoteOnChallengeInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof VoteOnChallengeDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', VoteOnChallengeDTO::class, get_class($dto)));
        }

            $user = Auth::user();
            $user_contributed = false;
            $contribution = $content->challengeContributions()->where('user_id', $user->id)->first();
            if (!is_null($contribution)) {
                $user_contributed = true;
            }

            $post_size = $content->metas()->where('key', 'pot_size')->first();

            $user_vote = $content->challengeVotes()->where('voter_id', $user->id)->first();

            if ((int) $post_size->value > 0 && $user_contributed === false) {
                return $this->respondBadRequest('You can only vote on this challenge if you contribute to the pot');
            }

            if (!is_null($user_vote)) {
                return $this->respondBadRequest('You have already cast a vote before');
            }

            $content->challengeVotes()->create([
                'voter_id' => $user->id,
                'contestant_id' => $request->contestant,
            ]);
        return null;
    }
}
