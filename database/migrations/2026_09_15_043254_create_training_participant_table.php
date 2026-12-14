<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_participant', function (Blueprint $table) {
            $table->id();

            $table->foreignId('training_id')
                ->constrained('trainings')
                ->cascadeOnDelete();

            $table->foreignId('participant_id')
                ->constrained('participants')
                ->cascadeOnDelete();

            $table->string('attendance_status')
                ->default('registered');

            $table->string('certificate_status')
                ->default('pending');

            $table->timestamps();

            $table->unique([
                'training_id',
                'participant_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_participant');
    }
};
