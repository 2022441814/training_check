<?php

namespace App\Jobs;

use App\Models\ExternalLink;
use App\Services\LinkHealthService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckExternalLink implements ShouldQueue
{
    use Queueable;

    /**
     * The external link that should be checked.
     */
    public ExternalLink $externalLink;

    /**
     * Create a new job instance.
     */
    public function __construct(ExternalLink $externalLink)
    {
        $this->externalLink = $externalLink;
    }

    /**
     * Execute the job.
     */
    public function handle(LinkHealthService $linkHealthService): void
    {
        $linkHealthService->check($this->externalLink);
    }
}
