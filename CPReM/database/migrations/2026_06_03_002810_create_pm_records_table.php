<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment');
            $table->foreignId('performed_by_id')->constrained('users');
            $table->foreignId('technical_partner_id')->nullable()->constrained('users')->nullOnDelete();

            // Officer acknowledgement (the user of the equipment)
            $table->foreignId('acknowledged_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();

            $table->date('date_conducted');
            $table->text('diagnosis')->nullable();
            $table->text('action_taken')->nullable();
            $table->enum('equipment_status', [
                'serviceable',
                'for_repair',
                'for_parts_replacement',
                'unserviceable',
            ])->default('serviceable');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_records');
    }
};