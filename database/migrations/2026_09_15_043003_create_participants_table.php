<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();

            $table->string('employee_id')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();

            $table->timestamps();

            $table->index('email');
            $table->index('employee_id');
            $table->index('department');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
