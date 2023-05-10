<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\CreateContentDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use App\Jobs\Users\NotifyAddedToChallenge as NotifyAddedToChallengeJob;
use App\Jobs\Users\NotifyExternalCommunity as NotifyExternalCommunityJob;
use App\Jobs\Assets\UploadResource\Html as UploadHtmlJob;

class CreateContentInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof CreateContentDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', CreateContentDTO::class, get_class($dto)));
        }
        $user = Auth::user();
        $is_available = 0;
        $is_challenge = 0;

        if (in_array($dto->type, ['live-audio', 'live-video', 'pdf', 'audio'])) {
            $is_available = 1;
        }

        if (isset($dto->is_challenge) && (int) $dto->is_challenge === 1) {
            $is_challenge = 1;
        }

            $content = Content::create([
                'title' => $dto->title,
                'description' => $dto->description,
                'user_id' => $user->id,
                'type' => $dto->type,
                'is_available' => $is_available,
                'approved_by_admin' => 1,
                'show_only_in_digiverses' => 1,
                'live_status' => 'inactive',
                'is_challenge' => $is_challenge,
            ]);

            $dto->digiverse->contents()->attach($content->id, [
                'id' => Str::uuid(),
            ]);

            if (!is_null($dto->scheduled_date)) {
                $content->scheduled_date = $dto->scheduled_date;
                $content->save();
            }

            if (!is_null($dto->live_type)) {
                $content->live_type = $dto->live_type;
                $content->save();
            }

            if (!is_null($dto->asset_id) && $dto->live_provider == 'youtube' && ($content->type == 'live-video' || $content->type == 'live-audio')) {
                $content->live_provider = 'youtube';
                $content->save();
            }

            if (!is_null($dto->newsletter_position_elements)) {
                $content->newsletter_position_elements = $dto->newsletter_position_elements;
                $content->save();
            }

        self::addPrices($content, $dto->price_amount);
        self::addTags($content, $dto->tags);
        self::addCover($content, $dto->cover_asset_id);
        self::addAsset($content, $dto->asset_id);
        self::addBenefactors($content, $user->id); 
        self::nofityExternalCommunity($content, $user);
        self::addMetas($content, $dto, $user);
        self::addNewsletter($content, $dto, $user);
        return $content;
    }

    private static function addBenefactors($content, $user_id)
    {
        $content->benefactors()->create([
            'user_id' => $user_id,
            'share' => 100,
        ]);
    }

    private static function addAsset($content, $asset_id)
    {
        if (!is_null($asset_id)) {
            $content->assets()->attach($asset_id, [
                'id' => Str::uuid(),
                'purpose' => 'content-asset',
            ]);
        }    
    }

    private static function addCover($content, $cover_asset_id)
    {
        if (!is_null($cover_asset_id) && array_key_exists('asset_id', $cover_asset_id)) {
            $content->cover()->attach($cover_asset_id, [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }
    }

    private static function addTags($content, $tags) 
    {
        if (isset($tags) && is_array($tags)) {
            foreach ($tags as $tag_id) {
                $content->tags()->attach($tag_id, [
                    'id' => Str::uuid(),
                ]);
            }
        }
    }

    private static function addPrices($content, $price_amount) 
    {
        $content->prices()->create([
            'amount' => $price_amount,
            'interval' => 'one-off',
            'interval_amount' => 1,
        ]);
    }

    private static function nofityExternalCommunity($content, $user) 
    {
        NotifyExternalCommunityJob::dispatch([
            'user' => $user,
            'content' => $content,
        ]);   
    }

    private static function addNewsletter($content, $dto, $user) 
    {
        if ($dto->type === 'newsletter') {
            $filename = date('Ymd') . Str::random(16);
            $folder = join_path('assets', Str::random(16) . date('Ymd'), 'text');
            $fullFilename = join_path($folder, $filename . '.html');
            $url = join_path(config('flok.public_media_url'), $fullFilename);
            $asset = Models\Asset::create([
                'url' => $url,
                'storage_provider' => 'public-s3',
                'storage_provider_id' => $fullFilename,
                'asset_type' => 'text',
                'mime_type' => 'text/html',
            ]);
            $content->assets()->attach($asset->id, [
                'id' => Str::uuid(),
                'purpose' => 'content-asset',
            ]);

            UploadHtmlJob::dispatch([
                'asset' => $asset,
                'article' => $dto->article,
                'full_file_name' => $fullFilename,
            ]);
        }

    }

    private static function addMetas($content, $dto, $user)
    {
        if ($content->type === 'live-audio' || $content->type === 'live-video') {
            $content->metas()->createMany([
                [
                    'key' => 'channel_name',
                    'value' => "{$content->id}-" . date('Ymd'),
                ],
                [
                    'key' => 'rtc_token',
                    'value' => '',
                ],
                [
                    'key' => 'rtm_token',
                    'value' => '',
                ],
                [
                    'key' => 'join_count',
                    'value' => 0,
                ],
            ]);

            $content->liveHosts()->create([
                'user_id' => $user->id,
                'designation' => 'host',
            ]);
            $content->liveBroadcasters()->create([
                'user_id' => $user->id,
            ]);
        }

        if ($dto->is_challenge === 1) {
            $content->metas()->createMany([
                [
                    'key' => 'pot_size',
                    'value' => $dto->pot_size,
                ],
                [
                    'key' => 'minimum_contribution',
                    'value' => $dto->minimum_contribution,
                ],
                [
                    'key' => 'moderator_share',
                    'value' => $dto->moderator_share,
                ],
                [
                    'key' => 'winner_share',
                    'value' => $dto->winner_share,
                ],
                [
                    'key' => 'loser_share',
                    'value' => $dto->loser_share,
                ],
            ]);

            foreach ($dto->contestants as $contestant_id) {
                $content->challengeContestants()->create([
                    'user_id' => $contestant_id,
                    'status' => 'pending',
                ]);
                $content->liveBroadcasters()->create([
                    'user_id' => $contestant_id,
                ]);
                NotifyAddedToChallengeJob::dispatch(Models\User::where('id', $contestant_id)->first(), $content);
            }
        }
    }
}
