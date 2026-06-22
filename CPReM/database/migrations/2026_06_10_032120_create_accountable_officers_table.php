<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accountable_officers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('position_title')->nullable();
            $table->foreignId('office_id')->nullable()->constrained('offices')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Update equipment table to point to new table
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropForeign(['accountable_officer_id']);
            $table->dropColumn('accountable_officer_id');
            $table->foreignId('accountable_officer_id')
                  ->nullable()
                  ->constrained('accountable_officers')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropForeign(['accountable_officer_id']);
            $table->dropColumn('accountable_officer_id');
            $table->foreignId('accountable_officer_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
        });

        Schema::dropIfExists('accountable_officers');
    }
};