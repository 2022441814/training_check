<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the optional seat limit for a training.
 *
 * A null value means "no fixed cap": the training accepts registrations
 * until the coordinator closes self-enrolment. A number sets the total
 * number of people that may hold a place at the same time; the enrolment
 * service refuses a new reservation once that many participants are
 * attached, so the catalogue can show "fully booked" instead of letting
 * people overbook the room.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->unsignedInteger('capacity')
                ->nullable()
                ->after('open_for_enrolment');
        });
    }

    public function down(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
};
