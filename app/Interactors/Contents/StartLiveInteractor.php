<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\DTOInterface;
use App\Models;
use App\DTOs\Contents\Requests\StartLiveDTO;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use App\Services\LiveStream\Agora\RtcTokenBuilder as AgoraRtcToken;
use App\Services\LiveStream\Agora\RtmTokenBuilder as AgoraRtmToken;
use App\Jobs\Content\DispatchNotificationToFollowers as DispatchNotificationToFollowersJob;

class StartLiveInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof StartLiveDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', StartLiveDTO::class, get_class($dto)));
        }

        $channel = $dto->content->metas()->where('key', 'channel_name')->first();
            if (is_null($channel)) {
                $channel = $dto->content->metas()->create([
                    'key' => 'channel_name',
                    'value' => "{$dto->content->id}-" . date('Ymd'),
                ]);
            }
            if ($dto->content->live_provider == 'agora') {
                $rtc_token = $dto->content->metas()->where('key', 'rtc_token')->first();
                if (is_null($rtc_token)) {
                    $rtc_token = $dto->content->metas()->create([
                        'key' => 'rtc_token',
                        'value' => '',
                    ]);
                }
                $rtm_token = $dto->content->metas()->where('key', 'rtm_token')->first();
                if (is_null($rtm_token)) {
                    $rtm_token = $dto->content->metas()->create([
                        'key' => 'rtm_token',
                        'value' => '',
                    ]);
                }
                $join_count = $dto->content->metas()->where('key', 'join_count')->first();
                if (is_null($join_count)) {
                    $join_count = $dto->content->metas()->create([
                        'key' => 'join_count',
                        'value' => 0,
                    ]);
                }
            }

            //ensure that the live has not been started before
            if ($dto->content->live_status === 'active') {
                $rtc_token = '';
                $rtm_token = '';
                $channel = '';
                $asset_url = '';

                $channel_model = $dto->content->metas()->where('key', 'channel_name')->first();
                $channel = $channel_model->value;

                if ($content->live_provider == 'agora') {
                    $rtc_token_model = $dto->content->metas()->where('key', 'rtc_token')->first();
                    $rtc_token = $rtc_token_model->value;
                    $rtm_token_model = $dto->content->metas()->where('key', 'rtm_token')->first();
                    $rtm_token = $rtm_token_model->value;
                }
                if ($dto->content->live_provider == 'youtube') {
                    $asset = $dto->content->assets()->wherePivot('purpose', 'content-asset')->first();
                    $asset_url = $asset->url;
                }
                return [
                    'rtc_token' => $rtc_token,
                    'rtm_token' => $rtm_token,
                    'channel_name' => $channel,
                    'uid' => 0,
                    'asset' => $asset_url,
                ];
            }

            if ($dto->content->live_provider == 'agora') {
                $rtc_token_model = $dto->content->metas()->where('key', 'rtc_token')->first();
                $rtc_token = $rtc_token_model->value;
                $rtm_token_model = $dto->content->metas()->where('key', 'rtm_token')->first();
                $rtm_token = $rtm_token_model->value;

                $rtc_token = $rtc_token_model;
                $rtm_token = $rtm_token_model;
                $asset_url = '';

                $expires = time() + (24 * 60 * 60); // let token last for 24hrs
                $agora_rtc_token = AgoraRtcToken::buildTokenWithUid(config('services.agora.id'), config('services.agora.certificate'), $channel->value, 0, AgoraRtcToken::ROLE_PUBLISHER, $expires);

                $agora_rtm_token = AgoraRtmToken::buildToken(config('services.agora.id'), config('services.agora.certificate'), $channel->value, 0, AgoraRtmToken::ROLE_RTM_USER, $expires);

                $rtc_token->value = $agora_rtc_token;
                $rtc_token->save();

                $rtm_token->value = $agora_rtm_token;
                $rtm_token->save();

                $join_count->value = 1;
                $join_count->save();
            }

            if ($dto->content->live_provider == 'youtube') {
                $asset = $dto->content->assets()->wherePivot('purpose', 'content-asset')->first();
                $asset_url = $asset->url;
                $rtc_token = '';
                $rtm_token = '';
            }

            if ($dto->content->live_provider == 'agora') {
                $asset_url = '';
                $rtc_token = $rtc_token->value;
                $rtm_token = $rtm_token->value;
            }

            $dto->content->live_status = 'active';
            $dto->content->scheduled_date = now();
            $dto->content->save();
            
            $user = Auth::user();
            DispatchNotificationToFollowersJob::dispatch([
                'notificable_id' => $dto->content->id,
                'notificable_type' => 'content',
                'user' => $user,
                'notifier' => $dto->content->owner,
                'message' => "@{$user->username} has started a new live",
            ]);

            return [
                'rtc_token' => $rtc_token,
                'rtm_token' => $rtm_token,
                'channel_name' => $channel->value,
                'uid' => 0,
                'asset' => $asset_url,
            ];
    }
}
