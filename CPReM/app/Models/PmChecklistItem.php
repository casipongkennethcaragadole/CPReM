<?php

namespace App\Models;

use App\Enums\ConditionStatus;
use App\Enums\PerformedStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmChecklistItem extends Model
{
    protected $fillable = [
        'pm_record_id',
        'checklist_template_id',
        'performed',
        'condition',
        'notes',
    ];

    protected $casts = [
        'performed' => PerformedStatus::class,
        'condition' => ConditionStatus::class,
    ];

    public function pmRecord(): BelongsTo
    {
        return $this->belongsTo(PmRecord::class);
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }
}