<?php

namespace App\Interactors\Contents;

use App\Interactors\InteractorInterface;
use App\DTOs\Collections\Requests\UpdateContentDTO;
use App\DTOs\DTOInterface;
use App\Models;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Illuminate\Support\Str;
use App\Jobs\Assets\UploadResource\Html as UploadHtmlJob;

class UpdateContentInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof UpdateContentDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', UpdateContentDTO::class, get_class($dto)));
        }

        $content = $dto->content;
        if (!is_null($dto->title)) {
            $content->title = $dto->title;
        }

        if (!is_null($dto->description)) {
            $content->description = $dto->description;
        }

        if (!is_null($dto->scheduled_date)) {
            $content->scheduled_date = $dto->scheduled_date;
        }

        if (!is_null($dto->newsletter_position_elements)) {
            $content->newsletter_position_elements = $dto->newsletter_position_elements;
        }

        if (!is_null($dto->asset_id) && $dto->live_provider == 'youtube' && ($content->type == 'live-video' || $content->type == 'live-audio')) {
            $content->live_provider = 'youtube';
        }

        if (!is_null($dto->live_type)) {
            $content->live_type = $dto->live_type;
        }

        $content->save();

        self::updatePrices($content, $dto->price_amount);
        self::updateTags($content, $dto->tags);
        self::updateCover($content, $dto->cover);
        self::updateAsset($content, $dto->asset_id);
        self::updateNewsletter($content, $dto->article);
        return $content;
    }

    private static function updateAsset($content, $asset_id)
    {
        $oldAsset = $content->assets()->first();
        if (!is_null($asset_id) && $asset_id != $oldAsset->id ) {
            $content->assets()->detach($oldAsset->id);
            $oldAsset->resolutions()->delete();
            $oldAsset->delete();
            $content->assets()->attach($asset_id, [
                'id' => Str::uuid(),
                'purpose' => 'content-asset',
            ]);
        }
    }

    private static function updateCover($content, $cover)
    {
        if (!is_null($cover) && array_key_exists('asset_id', $cover) && !is_null($cover['asset_id']) && $cover['asset_id'] != '') {
            $oldCover = $content->cover()->first();
            if (!is_null($oldCover)) {
                $content->cover()->detach($oldCover->id);
                $oldCover->delete();
            }

            $content->cover()->attach($cover['asset_id'], [
                'id' => Str::uuid(),
                'purpose' => 'cover',
            ]);
        }
    }

    private static function updateTags($content, $tags) 
    {
        if (!is_null($tags) && is_array($tags)) {
            foreach ($tags as $tagData) {
                if ($tagData['action'] === 'add') {
                    $content->tags()
                        ->syncWithoutDetaching([
                            $tagData['id'] => [
                                'id' => Str::uuid(),
                            ],
                        ]);
                }

                if ($tagData['action'] === 'remove') {
                    $content->tags()->detach($tagData['id']);
                }
            }
        }
    }

    private static function updatePrices($content, $price_amount) 
    {
        if (!is_null($price_amount)) {
            $price = $content->prices()->first();
            if (is_null($price)) {
                $content->prices()->create([
                    'amount' => $price_amount,
                    'interval' => 'one-off',
                    'interval_amount' => 1,
                ]);
            } else {
                $price->amount = $price_amount;
                $price->save();
            }
        }
    }

    private static function updateNewsletter($content, $article) 
    {
        if (!is_null($article) && $content->type === 'newsletter') {
            $filename = date('Ymd') . Str::random(16);
            $folder = join_path('assets', Str::random(16) . date('Ymd'), 'text');
            $fullFilename = join_path($folder, $filename . '.html');
            $url = join_path(config('flok.public_media_url'), $fullFilename);

            $oldArticle = $content->assets()->first();
            $oldArticle->url = $url;
            $oldArticle->storage_provider_id = $fullFilename;
            $oldArticle->save();
            UploadHtmlJob::dispatch([
                'asset' => $oldArticle,
                'article' => $article,
                'full_file_name' => $fullFilename,
            ]);
        }
    }
}
