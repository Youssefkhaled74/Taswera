<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemporaryPhotoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id ?? null,
            'file_path' => env('APP_URL') . ($this->file_path ?? ''),
            'original_filename' => $this->original_filename ?? null,
            'thumbnail_path' => $this->thumbnail_path ?? null,
            'status' => $this->status ?? null,
            'uploaded_by' => new StaffResource($this->whenLoaded('uploader')),
            'branch' => new BranchResource($this->whenLoaded('branch')),
            'metadata' => $this->metadata ?? null,
            'sync_status' => $this->sync_status ?? null,
            'is_edited' => (bool) ($this->is_edited ?? false),
            'created_at' => $this->created_at ?? null,
            'updated_at' => $this->updated_at ?? null,
        ];
    }
}
