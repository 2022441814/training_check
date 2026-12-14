<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the data boundary used by role-based access control.
 *
 * - users.organization_id      which organization a staff account belongs to
 * - participants.organization_id  owning organization of a participant record
 * - participants.user_id       links a login account to its own participant record
 *
 * Existing installations are backfilled so nobody loses access after the
 * upgrade: staff accounts are attached to the only organization when one
 * exists, participants inherit the organization of the training they are
 * registered for, and participant records are linked to a user account
 * when the e-mail address matches exactly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('role')
                ->constrained('organizations')
                ->nullOnDelete();
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('id')
                ->constrained('organizations')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->after('organization_id')
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
        });

        $this->backfillOrganizationScope();
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });
    }

    protected function backfillOrganizationScope(): void
    {
        $defaultOrganization = DB::table('organizations')
            ->orderBy('id')
            ->value('id');

        if ($defaultOrganization === null) {
            return;
        }

        /*
         * Staff accounts belong to an organization. With a single
         * organization in the database this is unambiguous; with several,
         * an administrator assigns the correct one afterwards.
         */
        $organizationCount = DB::table('organizations')->count();

        if ($organizationCount === 1) {
            DB::table('users')
                ->whereIn('role', ['organization_admin', 'training_coordinator'])
                ->whereNull('organization_id')
                ->update(['organization_id' => $defaultOrganization]);
        }

        /*
         * Participant records inherit the organization of a training they
         * are registered for. Correlated subquery keeps this portable
         * between SQLite and MySQL.
         */
        DB::statement(
            'UPDATE participants
                SET organization_id = (
                    SELECT trainings.organization_id
                    FROM trainings
                    INNER JOIN training_participant
                        ON training_participant.training_id = trainings.id
                    WHERE training_participant.participant_id = participants.id
                        AND trainings.organization_id IS NOT NULL
                    LIMIT 1
                )
                WHERE organization_id IS NULL'
        );

        if ($organizationCount === 1) {
            DB::table('participants')
                ->whereNull('organization_id')
                ->update(['organization_id' => $defaultOrganization]);
        }

        /*
         * Link self-service accounts to their participant profile when the
         * e-mail address matches. This keeps the demo "user" login useful
         * after the upgrade without inventing a participant record.
         */
        $participants = DB::table('participants')
            ->whereNull('user_id')
            ->whereNotNull('email')
            ->get(['id', 'email']);

        foreach ($participants as $participant) {
            $userId = DB::table('users')
                ->where('email', $participant->email)
                ->where('role', 'user')
                ->value('id');

            if ($userId !== null) {
                DB::table('participants')
                    ->where('id', $participant->id)
                    ->update(['user_id' => $userId]);
            }
        }
    }
};
