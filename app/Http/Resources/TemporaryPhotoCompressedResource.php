<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemporaryPhotoCompressedResource extends JsonResource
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
            'photo_id' => $this->photo_id ?? null,
            'temporary_photo_id' => $this->temporary_photo_id ?? null,
            'status' => $this->status ?? null,
            // 'uploaded_by' => new StaffResource($this->whenLoaded('uploader')),
            // 'branch' => new BranchResource($this->whenLoaded('branch')),
            'metadata' => $this->metadata ?? null,
            'sync_status' => $this->sync_status ?? null,
            'is_edited' => (bool) ($this->is_edited ?? false),
            'created_at' => $this->created_at ?? null,
            'updated_at' => $this->updated_at ?? null,
            'photo_id' => $this->photo_id ?? null,
            'temporary_photo_id' => $this->temporary_photo_id ?? null,
            // 'photo' => new PhotoResource($this->whenLoaded('photo')),
            // // If relation was eager-loaded but the related temporary photo was deleted
            // // (e.g. approved and removed), return a human-friendly message instead
            // // of null so the client can show an explanatory note.
            // 'temporary_photo' => $this->relationLoaded('temporaryPhoto')
            //     ? ($this->temporaryPhoto
            //         ? new TemporaryPhotoResource($this->temporaryPhoto)
            //         : 'The temporary photo for this compressed file was deleted after approval.')
            //     : null,
        ];
    }
}
