<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove obsolete LMS tables.
     */
    public function up(): void
    {
        Schema::dropIfExists('course_user');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('courses');
    }

    /**
     * Legacy LMS tables are intentionally not recreated.
     */
    public function down(): void
    {
        // Intentionally left empty.
    }
};
