<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'city' => $this->city,
            'notes' => $this->notes,
            'facebook_url' => $this->facebook_url,
            'instagram_url' => $this->instagram_url,
            'twitter_url' => $this->twitter_url,
            'linkedin_url' => $this->linkedin_url,
            'youtube_url' => $this->youtube_url,
            'website_url' => $this->website_url,
            'google_business_url' => $this->google_business_url,
            'extra_links' => $this->extra_links ?: [],
            'social_links' => $this->socialLinks(),
            'status' => $this->status,
            'theme' => $this->theme,
            'questions' => $this->questions ?: [],
            'answers' => $this->answers ?: [],
            'collected_information' => $this->when(
                $request->boolean('include_collected', true),
                $this->collected_information
            ),
            'collection_errors' => $this->collection_errors ?: [],
            'generation_error' => $this->generation_error,
            'public_slug' => $this->public_slug,
            'published_url' => $this->published_url,
            'published_at' => $this->published_at,
            'last_collected_at' => $this->last_collected_at,
            'last_generated_at' => $this->last_generated_at,
            'files' => BusinessFileResource::collection($this->whenLoaded('files')),
            'sections' => WebsiteSectionResource::collection($this->whenLoaded('sections')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
