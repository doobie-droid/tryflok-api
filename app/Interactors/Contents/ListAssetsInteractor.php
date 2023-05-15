<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use Illuminate\Support\Str;
use Aws\CloudFront\CloudFrontClient;
use Illuminate\Support\Facades\Cookie;

class ListAssetsInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        // get signed cookies
        $cloudFrontClient = new CloudFrontClient([
            'profile' => 'default',
            'version' => '2014-11-06',
            'region' => 'us-east-1',
        ]);

        $expires = time() + (2 * 60 * 60); //2 hours from now(in seconds)
        $resource = config('flok.private_media_url') . '/*';
        $policy = <<<POLICY
                    {
                        "Statement": [
                            {
                                "Resource": "{$resource}",
                                "Condition": {
                                    "DateLessThan": {"AWS:EpochTime": {$expires}}
                                }
                            }
                        ]
                    }
                    POLICY;
        $result = $cloudFrontClient->getSignedCookie([
            'policy' => $policy,
            'private_key' => base64_decode(config('services.cloudfront.private_key')),
            'key_pair_id' => config('services.cloudfront.key_id'),
        ]);
        $cookies = '';
        foreach ($result as $key => $value) {
            $cookies = $cookies . $key . '=' . $value . ';';
            $secure = true;
            $path = '/';
            $domain = '.tryflok.com';
            $time_in_minutes = 2 * 60;
            Cookie::queue($key, $value, $time_in_minutes, $path, $domain, $secure);
        }
        return ['cookies' => $cookies, 'expires' => $expires];
    }
}
