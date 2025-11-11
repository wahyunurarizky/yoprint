<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FileUploadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_name' => $this->file_name,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'time' => $this->created_at->format('Y-m-d g:ia'), // e.g., "2025-12-31 9:30am"
            'time_relative' => $this->created_at->diffForHumans(), // e.g., "12 minutes ago"
        ];
    }
}
