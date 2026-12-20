<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable version history for auditable records.
     *
     * Every create / update / restore / delete of a training record or
     * external link is stored together with the full snapshot and the
     * field level diff. Auditors can therefore answer "who changed what,
     * when, and what did the record look like before?".
     */
    public function up(): void
    {
        Schema::create('record_versions', function (Blueprint $table) {
            $table->id();

            /*
             * Morph target, e.g. App\Models\Training / App\Models\ExternalLink.
             */
            $table->string('versionable_type');
            $table->unsignedBigInteger('versionable_id');

            $table->unsignedInteger('version_number');

            /*
             * created | updated | restored | deleted | archived
             */
            $table->string('event');

            /*
             * Complete attribute snapshot after the change.
             */
            $table->json('snapshot')->nullable();

            /*
             * Field level diff: {"field": {"from": "...", "to": "..."}}
             */
            $table->json('changes')->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('user_name')->nullable();

            $table->string('note')->nullable();

            $table->timestamps();

            $table->index(['versionable_type', 'versionable_id']);
            $table->index('event');
            $table->index('created_at');
            $table->unique(
                ['versionable_type', 'versionable_id', 'version_number'],
                'record_versions_target_version_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_versions');
    }
};
