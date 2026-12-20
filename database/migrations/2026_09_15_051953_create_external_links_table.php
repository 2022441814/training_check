<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_links', function (Blueprint $table) {
            $table->id();

            $table->foreignId('training_id')
                ->constrained('trainings')
                ->cascadeOnDelete();

            $table->string('title');

            $table->text('url');

            $table->string('link_type')
                ->default('Other');

            /*
             * Link health status:
             *
             * active
             * broken
             * expired_archived
             * unknown
             */
            $table->string('status')
                ->default('unknown');

            /*
             * Last HTTP response status.
             * Examples: 200, 301, 302, 404, 410
             */
            $table->unsignedSmallInteger('http_status')
                ->nullable();

            /*
             * HTTP response time in milliseconds.
             */
            $table->unsignedInteger('response_time')
                ->nullable();

            /*
             * When the link was first added.
             */
            $table->timestamp('first_seen_at')
                ->nullable();

            /*
             * When the link was last checked.
             */
            $table->timestamp('last_checked_at')
                ->nullable();

            /*
             * When the link was archived.
             */
            $table->timestamp('archived_at')
                ->nullable();

            /*
             * Optional expected expiry date.
             */
            $table->date('expires_at')
                ->nullable();

            /*
             * Error information from health checks.
             */
            $table->text('error_message')
                ->nullable();

            /*
             * User who created the link.
             */
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            /*
             * Indexes for Link Health filtering.
             */
            $table->index('status');
            $table->index('link_type');
            $table->index('last_checked_at');
            $table->index('expires_at');
            $table->index('training_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_links');
    }
};
