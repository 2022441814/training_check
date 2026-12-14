<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removing a login must never orphan the records that person created.
 *
 * Trainings, evidence, external links and audit-trail entries all point at
 * users.created_by / uploaded_by / user_id. Soft deleting keeps those
 * references resolvable (and the audit trail intact) while taking the
 * account out of every query, including authentication.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
