<?php

namespace App\Jobs;

use App\Models\ExternalLink;
use App\Models\User;
use App\Services\LinkArchiveService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ArchiveExternalLink implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public ExternalLink $externalLink,
        public ?int $actorId = null,
        public string $trigger = 'auto'
    ) {
    }

    public function handle(LinkArchiveService $archives): void
    {
        $actor = $this->actorId ? User::find($this->actorId) : null;

        $archives->archive($this->externalLink, $actor, $this->trigger);
    }
}
