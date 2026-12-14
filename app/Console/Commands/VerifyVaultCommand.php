<?php

namespace App\Console\Commands;

use App\Services\VaultIntegrityService;
use Illuminate\Console\Command;

class VerifyVaultCommand extends Command
{
    protected $signature = 'vault:verify';

    protected $description = 'Recompute SHA-256 checksums for every stored audit artefact';

    public function handle(VaultIntegrityService $integrity): int
    {
        $this->info('Verifying the Audit-Ready Media Vault...');

        $summary = $integrity->verifyAll();

        $this->table(
            ['Result', 'Count'],
            [
                ['Checked', $summary['checked']],
                ['Verified', $summary['verified']],
                ['Tampered', $summary['tampered']],
                ['Missing', $summary['missing']],
                ['Backfilled', $summary['unverified']],
            ]
        );

        foreach ($summary['evidence']['details'] as $detail) {
            $this->line("  evidence: {$detail['state']} - {$detail['title']} ({$detail['file']})");
        }

        foreach ($summary['archives']['details'] as $detail) {
            $this->line("  archive: {$detail['state']} - {$detail['title']} ({$detail['file']})");
        }

        return ($summary['tampered'] > 0 || $summary['missing'] > 0)
            ? self::FAILURE
            : self::SUCCESS;
    }
}
