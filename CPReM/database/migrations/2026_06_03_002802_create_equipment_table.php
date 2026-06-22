<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_type_id')->constrained('equipment_types');
            $table->foreignId('office_id')->constrained('offices');
            $table->foreignId('accountable_officer_id')->constrained('users');
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->unique();
            $table->string('property_number')->unique();
            $table->date('date_of_acquisition')->nullable();
            $table->boolean('under_warranty')->default(false);
            $table->date('warranty_expiry')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};