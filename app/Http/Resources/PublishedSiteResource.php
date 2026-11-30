<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublishedSiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'public_url' => $this->public_url,
            'published_at' => $this->published_at,
            'snapshot' => $this->snapshot,
        ];
    }
}
