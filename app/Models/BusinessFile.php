<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BusinessFile extends Model
{
    protected $fillable = [
        'business_id',
        'category',
        'original_name',
        'disk',
        'path',
        'public_path',
        'mime',
        'size',
        'extracted_text',
        'extraction_status',
        'extraction_error',
        'is_relevant',
        'relevance_reason',
        'user_decision',
    ];

    protected function casts(): array
    {
        return [
            'is_relevant' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function visualMetadata(): array
    {
        if (! $this->isImage() || empty($this->extracted_text)) {
            return [];
        }

        $decoded = json_decode($this->extracted_text, true);
        return is_array($decoded) ? $decoded : ['description' => $this->extracted_text];
    }

    /**
     * Never expose raw filenames (e.g. TAJ.jpeg) as captions or alt text on public pages.
     */
    public function safeCaption(string $fallback = ''): string
    {
        $meta = $this->visualMetadata();
        $candidate = trim((string) ($meta['caption'] ?? $meta['description'] ?? ''));

        // Strip common filename patterns if Gemini fallback stored an image filename
        if ($candidate === '' || preg_match('/\.(jpe?g|png|webp|gif|pdf)$/i', $candidate) || $candidate === $this->original_name) {
            return $fallback;
        }

        if (str_starts_with(strtolower($candidate), 'uploaded photograph:')) {
            return $fallback;
        }

        return $candidate;
    }

    public function shouldUseInGeneration(): bool
    {
        if ($this->user_decision === 'skip') {
            return false;
        }

        if ($this->user_decision === 'use') {
            return true;
        }

        // Pending or irrelevant files are never auto-included unless explicitly approved
        return (bool) $this->is_relevant && $this->user_decision !== 'pending';
    }

    public function needsRelevanceConfirmation(): bool
    {
        return ! $this->is_relevant && $this->user_decision === 'pending';
    }

    public function absolutePath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }
}
