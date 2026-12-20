<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ExternalLink
 */
class ExternalLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'training_id' => $this->training_id,
            'title' => $this->title,
            'url' => $this->url,
            'link_type' => $this->link_type,
            'status' => $this->status,
            'http_status' => $this->http_status,
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'archives_count' => $this->archives_count ?? null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
