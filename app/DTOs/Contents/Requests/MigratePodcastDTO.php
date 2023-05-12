<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="PodcastMigrate",
 *      description="Migrate Podcasts",
 *      type="object",
 *      schema="MigratePodcastRequest"
 * )
 */
class MigratePodcastDTO extends DTOAbstract implements DTOInterface
{
    /**
     * id of the digiverse,
     * @var string
     * @OA\Property
     */
    public $digiverse_id;

    /**
     * podcast link
     * @var string
     * @OA\Property
     */
    public $rss_link;

    protected function configureValidatorRules(): array
    {
        return [
            'rssLink' => ['required'],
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
        $this->rss_link = $data['rss_link'] ?? null;
        return true;
    }
}
