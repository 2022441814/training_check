<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the switch that lets a training accept self-service enrolment.
 *
 * Coordinators keep full control: a training is open by default so an
 * existing catalogue keeps working, and they can close registration for a
 * specific record from the training form.
 *
 * Self-service accounts ("user" role) need an organization to see their
 * organization's catalogue. When the installation has exactly one
 * organization there is no ambiguity, so unassigned self-service accounts
 * are attached to it; otherwise an administrator assigns them explicitly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->boolean('open_for_enrolment')
                ->default(true)
                ->after('status');
        });

        $this->assignSingleOrganizationToSelfServiceAccounts();
    }

    public function down(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn('open_for_enrolment');
        });
    }

    protected function assignSingleOrganizationToSelfServiceAccounts(): void
    {
        if (DB::table('organizations')->count() !== 1) {
            return;
        }

        $organizationId = DB::table('organizations')->orderBy('id')->value('id');

        if ($organizationId === null) {
            return;
        }

        DB::table('users')
            ->where('role', 'user')
            ->whereNull('organization_id')
            ->update(['organization_id' => $organizationId]);
    }
};
