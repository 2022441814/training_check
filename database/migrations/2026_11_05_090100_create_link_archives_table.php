<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Archived snapshots of externally referenced training evidence.
     *
     * This table is the core of the link-rot prevention feature: the
     * content behind an external link is copied into organisation-owned
     * storage at the moment the link is registered, so the evidence
     * survives even when the original URL expires or is deleted.
     */
    public function up(): void
    {
        Schema::create('link_archives', function (Blueprint $table) {
            $table->id();

            $table->foreignId('external_link_id')
                ->constrained('external_links')
                ->cascadeOnDelete();

            /*
             * Sequential snapshot number for the link (1, 2, 3, ...).
             */
            $table->unsignedInteger('version')->default(1);

            /*
             * captured  - snapshot downloaded and stored successfully
             * failed    - capture attempted but the source was unreachable
             */
            $table->string('status')->default('captured');

            $table->unsignedSmallInteger('http_status')->nullable();

            /*
             * URL that was actually archived, after redirects.
             */
            $table->text('final_url')->nullable();

            $table->string('content_type')->nullable();

            /*
             * Storage location on the private "local" disk.
             */
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            /*
             * SHA-256 checksum of the archived bytes. Used to prove the
             * archived copy has not been altered since capture.
             */
            $table->string('checksum', 64)->nullable();

            /*
             * Plain-text extract of the archived document, used for the
             * in-browser snapshot preview (HTML is never executed).
             */
            $table->longText('text_excerpt')->nullable();

            $table->boolean('is_truncated')->default(false);

            /*
             * Only one snapshot per link is the current audit copy.
             */
            $table->boolean('is_current')->default(true);

            $table->timestamp('captured_at')->nullable();

            $table->foreignId('captured_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
             * auto   - captured automatically when the link was created
             * manual - captured by a coordinator from the UI
             */
            $table->string('trigger')->default('auto');

            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('is_current');
            $table->index('captured_at');
            $table->index(['external_link_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_archives');
    }
};
