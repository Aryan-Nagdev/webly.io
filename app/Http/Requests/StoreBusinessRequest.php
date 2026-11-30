<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'selected_template' => ['nullable', 'string', 'in:' . implode(',', \App\Support\WebsiteTemplates::keys())],
            'notes' => ['nullable', 'string', 'max:5000'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'instagram_url' => ['nullable', 'url', 'max:500'],
            'twitter_url' => ['nullable', 'url', 'max:500'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'google_business_url' => ['nullable', 'url', 'max:500'],
            'extra_links' => is_array($this->input('extra_links'))
                ? ['nullable', 'array', 'max:20']
                : ['nullable', 'string', 'max:4000'],
            'extra_links.*' => ['nullable', 'url', 'max:500'],
            'pdfs' => ['nullable', 'array', 'max:8'],
            'pdfs.*' => ['file', 'mimes:pdf', 'max:10240'],
            'price_lists' => ['nullable', 'array', 'max:8'],
            'price_lists.*' => ['file', 'mimes:pdf,txt,csv,jpg,jpeg,png,webp', 'max:10240'],
            'photos' => ['nullable', 'array', 'max:16'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasText = filled($this->input('name'))
                || filled($this->input('city'))
                || filled($this->input('notes'))
                || filled($this->input('facebook_url'))
                || filled($this->input('instagram_url'))
                || filled($this->input('twitter_url'))
                || filled($this->input('linkedin_url'))
                || filled($this->input('youtube_url'))
                || filled($this->input('website_url'))
                || filled($this->input('google_business_url'))
                || filled($this->input('extra_links'));

            $hasFiles = $this->hasFile('pdfs')
                || $this->hasFile('price_lists')
                || $this->hasFile('photos');

            if (! $hasText && ! $hasFiles) {
                $validator->errors()->add('name', 'Provide at least one of: business name, city, a link, notes, or an upload.');
            }
        });
    }
}
