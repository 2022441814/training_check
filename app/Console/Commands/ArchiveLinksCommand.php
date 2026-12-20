<?php

namespace App\Console\Commands;

use App\Models\ExternalLink;
use App\Services\LinkArchiveService;
use Illuminate\Console\Command;

class ArchiveLinksCommand extends Command
{
    protected $signature = 'links:archive
                            {--id= : Archive only a specific external link}
                            {--missing : Only archive links that have no snapshot yet}';

    protected $description = 'Capture permanent snapshots of external training evidence links';

    public function handle(LinkArchiveService $archives): int
    {
        $query = ExternalLink::query();

        if ($this->option('id')) {
            $query->whereKey($this->option('id'));
        }

        if ($this->option('missing')) {
            $query->withoutArchive();
        }

        $links = $query->get();

        if ($links->isEmpty()) {
            $this->warn('No external links matched the given criteria.');

            return self::SUCCESS;
        }

        $this->info("Archiving {$links->count()} external link(s)...");

        $captured = 0;
        $failed = 0;

        foreach ($links as $link) {
            $archive = $archives->archive($link, null, 'manual');

            if ($archive->status === 'captured') {
                $captured++;
                $this->line("  [OK]   {$link->title} (v{$archive->version}, {$archive->human_size})");
            } else {
                $failed++;
                $this->line("  [FAIL] {$link->title}: {$archive->error_message}");
            }
        }

        $this->newLine();
        $this->info("Completed: {$captured} captured, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
