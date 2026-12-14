<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add integrity metadata used by the Audit-Ready Media Vault.
     *
     * Every evidence file stores a SHA-256 checksum so that an auditor
     * can prove the stored copy is byte-for-byte identical to the file
     * that was originally uploaded.
     */
    public function up(): void
    {
        Schema::table('training_evidence', function (Blueprint $table) {
            $table->string('checksum', 64)->nullable()->after('file_size');
            $table->timestamp('verified_at')->nullable()->after('checksum');
        });
    }

    public function down(): void
    {
        Schema::table('training_evidence', function (Blueprint $table) {
            $table->dropColumn(['checksum', 'verified_at']);
        });
    }
};
