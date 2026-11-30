<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessFileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'extraction_status' => $this->extraction_status,
            'extraction_error' => $this->extraction_error,
            'extracted_text' => $this->extracted_text,
            'is_image' => $this->isImage(),
            'created_at' => $this->created_at,
        ];
    }
}
