<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('agency')->nullable()->after('position_title');
            $table->string('division')->nullable()->after('agency');
            $table->string('unit')->nullable()->after('division');
        });

        Schema::table('accountable_officers', function (Blueprint $table) {
            $table->string('agency')->nullable()->after('position_title');
            $table->string('division')->nullable()->after('agency');
            $table->string('unit')->nullable()->after('division');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['agency', 'division', 'unit']);
        });

        Schema::table('accountable_officers', function (Blueprint $table) {
            $table->dropColumn(['agency', 'division', 'unit']);
        });
    }
};