<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;
use App\Rules\YoutubeUrl;

/**
 * @OA\Schema(
 *      title="YoutubeMigrate",
 *      description="Migrate Youtube Videos",
 *      type="object",
 *      schema="MigrateYoutubeVideosRequest"
 * )
 */
class YoutubeMigrateDTO extends DTOAbstract implements DTOInterface
{
    /**
     * urls of the youtube videos,
     * @var array
     * @OA\Property
     */
    public $urls;

    /**
     * ID of the digiverse
     * @var string
     * @OA\Property
     */
    public $digiverse_id;

    protected function configureValidatorRules(): array
    {
        return [
            'urls' => ['required'],
            'urls.*.url' => ['required', 'string', new YouTubeUrl],
            'urls.*.price_in_dollars' => ['required', 'numeric', 'min:0', 'max:10000'],
            'digiverse_id' => ['required', 'exists:collections,id,deleted_at,NULL'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->digiverse_id = $data['digiverse_id'] ?? null;
        $this->urls = $data['urls'] ?? null;
        return true;
    }
}
