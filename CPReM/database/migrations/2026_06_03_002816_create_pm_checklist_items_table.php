<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pm_record_id')->constrained('pm_records')->cascadeOnDelete();
            $table->foreignId('checklist_template_id')->constrained('checklist_templates');
            $table->enum('performed', ['yes', 'no', 'na'])->default('na');
            $table->enum('condition', ['good', 'with_issue', 'defective', 'na'])->default('na');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Prevent duplicate entries for the same template in the same PM session
            $table->unique(['pm_record_id', 'checklist_template_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_checklist_items');
    }
};