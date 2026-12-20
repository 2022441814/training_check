<?php

namespace App\Console\Commands;

use App\Jobs\CheckExternalLink;
use App\Models\ExternalLink;
use Illuminate\Console\Command;

class CheckExternalLinks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'links:check
                            {--id= : Check only a specific external link}';

    /**
     * The console command description.
     */
    protected $description = 'Queue health checks for external training links';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $query = ExternalLink::query();

        /*
         * Allow checking a single link.
         *
         * Example:
         * php artisan links:check --id=1
         */
        if ($this->option('id')) {
            $query->where('id', $this->option('id'));
        }

        $links = $query->get();

        if ($links->isEmpty()) {
            $this->warn('No external links found.');
            return self::SUCCESS;
        }

        $this->info(
            "Queueing {$links->count()} external link check(s)..."
        );

        $this->newLine();

        foreach ($links as $link) {

            CheckExternalLink::dispatch($link);

            $this->line(
                "Queued: {$link->title}"
            );

            $this->line(
                "URL: {$link->url}"
            );

            $this->newLine();
        }

        $this->info(
            'Link health checks queued successfully.'
        );

        return self::SUCCESS;
    }
}
