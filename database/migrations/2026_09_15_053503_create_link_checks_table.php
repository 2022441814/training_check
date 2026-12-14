<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('link_checks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('external_link_id')
                ->constrained('external_links')
                ->cascadeOnDelete();

            $table->string('status');

            $table->unsignedSmallInteger('http_status')
                ->nullable();

            $table->unsignedInteger('response_time')
                ->nullable();

            $table->text('error_message')
                ->nullable();

            $table->timestamp('checked_at');

            $table->timestamps();

            $table->index('status');
            $table->index('checked_at');
            $table->index('external_link_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_checks');
    }
};
