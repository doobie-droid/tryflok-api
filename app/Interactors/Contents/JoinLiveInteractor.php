<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Contents\Requests\JoinLiveDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;

class JoinLiveInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof JoinLiveDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', JoinLiveDTO::class, get_class($dto)));
        }

        $user = Auth::user();

        if ($user->id !== '') {
            $dto->content->subscribers()->syncWithoutDetaching([
                $user->id => [
                    'id' => Str::uuid(),
                ],
            ]);
        }

        if ($user->id == '') {
            $dto->content->anonymousSubscribers()->syncWithoutDetaching([
                $dto->access_token => [
                    'id' => Str::uuid(),
                ],
            ]);
        }

        $join_count = $dto->content->metas()->where('key', 'join_count')->first();
        $uid = $join_count->value;
        $join_count->value = (int) $join_count->value + 1;
        $join_count->save();
        $expires = time() + (24 * 60 * 60); // let token last for 24hrs
        // $token = AgoraRtcToken::buildTokenWithUid(env('AGORA_APP_ID'), env('AGORA_APP_CERTIFICATE'), $channel->value, $uid, AgoraRtcToken::ROLE_ATTENDEE, $expires);
        // $subscribers_count = $content->subscribers()->count();
        $websocket_client = new \WebSocket\Client(config('services.websocket.url'));
        $websocket_client->text(json_encode([
            'event' => 'app-update-rtm-channel-subscribers-count',
            'channel_name' => $dto->channel->value,
            'subscribers_count' => (int) $join_count->value,
            'source_type' => 'app',
        ]));
        $websocket_client->text(json_encode([
            'event' => 'app-sign-out-other-devices',
            'channel_name' => $dto->channel->value,
            'source_type' => 'app',
            'access_token' => $dto->access_token,
            'device_token' => $dto->device_token,
            'user_id' => $user->id
        ]));
        $websocket_client->close();

        $rtc_token = '';
        $rtm_token = '';
        $channel = '';
        $join_count = '';
        $asset_url = '';

        $channel_model = $dto->content->metas()->where('key', 'channel_name')->first();
        $channel = $channel_model->value;

        if ($dto->content->live_provider == 'agora') {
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
            'join_count' => $join_count,
            'channel' => $channel,
            'asset_url' => $asset_url,
        ];
    }
}
