<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('training_id')
                ->constrained('trainings')
                ->cascadeOnDelete();

            $table->foreignId('calendar_integration_id')
                ->nullable()
                ->constrained('calendar_integrations')
                ->nullOnDelete();

            $table->string('provider')->nullable();

            $table->string('external_event_id')->nullable();

            $table->string('title');

            $table->text('description')->nullable();

            $table->date('event_date');

            $table->time('start_time')->nullable();

            $table->time('end_time')->nullable();

            $table->string('location')->nullable();

            $table->string('status')->default('pending');

            $table->timestamp('synced_at')->nullable();

            $table->text('sync_error')->nullable();

            $table->timestamps();

            $table->index('provider');
            $table->index('status');
            $table->index('event_date');

            $table->index([
                'provider',
                'external_event_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
