<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'city',
        'selected_template',
        'facebook_url',
        'instagram_url',
        'twitter_url',
        'linkedin_url',
        'youtube_url',
        'website_url',
        'google_business_url',
        'extra_links',
        'notes',
        'collected_information',
        'collection_errors',
        'questions',
        'answers',
        'theme',
        'status',
        'public_slug',
        'published_url',
        'published_at',
        'last_collected_at',
        'last_generated_at',
        'generation_error',
    ];

    protected function casts(): array
    {
        return [
            'extra_links' => 'array',
            'collected_information' => 'array',
            'collection_errors' => 'array',
            'questions' => 'array',
            'answers' => 'array',
            'theme' => 'array',
            'published_at' => 'datetime',
            'last_collected_at' => 'datetime',
            'last_generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(BusinessFile::class);
    }

    public function photos(): HasMany
    {
        return $this->files()->where('category', 'photo');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(WebsiteRevision::class)->latest();
    }

    public function publishedSite(): HasOne
    {
        return $this->hasOne(PublishedSite::class);
    }

    public function socialLinks(): array
    {
        return array_filter([
            'Facebook' => $this->facebook_url,
            'Instagram' => $this->instagram_url,
            'X / Twitter' => $this->twitter_url,
            'LinkedIn' => $this->linkedin_url,
            'YouTube' => $this->youtube_url,
            'Website' => $this->website_url,
            'Google Business' => $this->google_business_url,
        ]);
    }

    public function displayName(): string
    {
        return $this->name ?: 'Untitled business';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && filled($this->public_slug);
    }

    public function selectedTemplateConfig(): ?array
    {
        return \App\Support\WebsiteTemplates::get($this->selected_template);
    }
}
