<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteSection extends Model
{
    protected $fillable = [
        'business_id',
        'key',
        'title',
        'is_enabled',
        'sort_order',
        'content_json',
        'html_cache',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'content_json' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(WebsiteRevision::class);
    }

    public function content(string $key, mixed $default = null): mixed
    {
        return data_get($this->content_json, $key, $default);
    }
}
