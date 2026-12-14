<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Human readable audit reference, e.g. TC-2026-00042.
         */
        Schema::table('trainings', function (Blueprint $table) {
            $table->string('reference_code')->nullable()->unique()->after('id');
        });

        /*
         * Token that protects the public ICS calendar feed so the
         * subscription URL can be revoked per user.
         */
        Schema::table('users', function (Blueprint $table) {
            $table->string('calendar_feed_token', 64)->nullable()->unique();
        });

        /*
         * Extra state required by the Google Calendar / Microsoft Graph
         * synchronisation layer.
         */
        Schema::table('calendar_integrations', function (Blueprint $table) {
            $table->text('scopes')->nullable();
            $table->string('account_email')->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->text('last_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('calendar_integrations', function (Blueprint $table) {
            $table->dropColumn(['scopes', 'account_email', 'last_error_at', 'last_error']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('calendar_feed_token');
        });

        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn('reference_code');
        });
    }
};
