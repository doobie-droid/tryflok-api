<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\UserResource;

class MessageChannelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $parent = parent::toArray($request);
        return array_merge($parent, [
            'owner' => new UserResource($this->whenLoaded('owner')),
            'prices' => $this->whenLoaded('prices'),
            'cover' => $this->getCover()
        ]);
    }

    private function getCover()
    {
        $cover = $this->whenLoaded('cover');
        if (!is_null($cover)) {
            return $this->cover->first();
        }

        return null;
    }
}
